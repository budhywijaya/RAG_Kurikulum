<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardCourseFilterTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-dashboard-'.Str::uuid();
        File::ensureDirectoryExists($this->fixturePath.'/output');
        config([
            'rag.path' => $this->fixturePath,
            'filesystems.disks.local.root' => $this->fixturePath.'/storage',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $courses = [
            ['mata_kuliah' => 'Algoritma', 'kode' => 'IF101', 'semester' => 1],
            ['mata_kuliah' => 'Basis Data', 'kode' => 'IF202', 'semester' => 3],
            ['mata_kuliah' => 'Data Mining', 'kode' => 'IF303', 'semester' => 5],
            ['mata_kuliah' => 'Data Science', 'semester' => 5],
        ];
        $courses = array_map(fn ($course) => $course + [
            'sks' => 3, 'cpl_dibebankan' => ['CPL01'], 'bahan_kajian' => [],
        ], $courses);
        File::put($this->fixturePath.'/output/2_pemetaan.json', json_encode(['pemetaan' => $courses]));
        foreach (['3_cpmk_basis_data', '3_cpmk_data_mining', '4_subcpmk_data_mining', '5_rps_data_mining'] as $name) {
            File::put($this->fixturePath.'/output/'.$name.'.json', '{}');
        }
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->fixturePath)) {
                File::deleteDirectory($this->fixturePath);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_search_is_case_insensitive_and_keeps_the_full_course_list_for_dashboard_context(): void
    {
        $this->get('/?q=%20bAsIs%20')
            ->assertOk()
            ->assertViewHas('mkTerfilter', fn ($courses) => is_array($courses) && array_column($courses, 'mata_kuliah') === ['Basis Data'])
            ->assertViewHas('mk', fn ($courses) => count($courses) === 4);
    }

    public function test_semester_and_status_filters_combine_with_search_and_render_the_filtered_table(): void
    {
        $this->get('/?q=data&semester=5&status=rps')
            ->assertOk()
            ->assertViewHas('mkTerfilter', fn ($courses) => array_column($courses, 'mata_kuliah') === ['Data Mining'])
            ->assertViewHas('semesterMk', [1, 3, 5])
            ->assertSee('id="filter-mk"', false)
            ->assertSee('Menampilkan 1 dari 4 mata kuliah')
            ->assertSee('id="daftar-mk"', false)
            ->assertSee('data-mk="data_mining"', false)
            ->assertDontSee('data-mk="basis_data"', false);
    }

    public function test_unfinished_only_excludes_complete_courses_and_preserves_display_preferences(): void
    {
        $this->get('/?belum_selesai=1&ringkas=0')
            ->assertOk()
            ->assertViewHas('mkTerfilter', fn ($courses) => array_column($courses, 'mata_kuliah') === ['Algoritma', 'Basis Data', 'Data Science'])
            ->assertViewHas('belumSelesai', true)
            ->assertViewHas('ringkas', false)
            ->assertSee('Hanya yang belum lengkap')
            ->assertSee('Tampilan ringkas')
            ->assertDontSee('class="tabel-wrap mk-table ringkas"', false);
    }

    /** @dataProvider courseFilterCases */
    public function test_filters_select_the_expected_courses(string $query, array $expected): void
    {
        $this->get('/?'.$query)
            ->assertOk()
            ->assertViewHas('mkTerfilter', fn ($courses) => array_column($courses, 'mata_kuliah') === $expected);
    }

    public static function courseFilterCases(): array
    {
        return [
            'kode mata kuliah' => ['q=if202', ['Basis Data']],
            'belum ada hasil' => ['status=belum', ['Algoritma', 'Data Science']],
            'sebagian tersedia' => ['status=sebagian', ['Basis Data']],
            'RPS tersedia' => ['status=rps', ['Data Mining']],
            'semester' => ['semester=5', ['Data Mining', 'Data Science']],
            'kombinasi tidak cocok' => ['status=rps&belum_selesai=1', []],
            'kata kunci tidak cocok' => ['q=tidak-ditemukan', []],
        ];
    }

    public function test_default_view_uses_compact_rows_and_reset_removes_filters(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewHas('ringkas', true)
            ->assertViewHas('mkTerfilter', fn ($courses) => count($courses) === 4)
            ->assertSee('class="tabel-wrap mk-table ringkas"', false)
            ->assertSee('href="'.route('dashboard').'#tahap-mk">Reset', false);
    }

    public function test_no_matches_offers_a_reset_without_hiding_the_filters(): void
    {
        $this->get('/?q=tidak-ditemukan')
            ->assertOk()
            ->assertSee('Menampilkan 0 dari 4 mata kuliah')
            ->assertSee('Tidak ada mata kuliah yang cocok.')
            ->assertSee('id="filter-mk"', false)
            ->assertDontSee('data-mk=', false);
    }

    public function test_an_empty_curriculum_shows_the_original_getting_started_message(): void
    {
        File::delete($this->fixturePath.'/output/2_pemetaan.json');

        $this->get('/')
            ->assertOk()
            ->assertSee('Daftar mata kuliah muncul setelah tahap 2 (pemetaan) selesai.')
            ->assertDontSee('id="filter-mk"', false);
    }

    /** @dataProvider invalidFilterCases */
    public function test_invalid_filter_input_is_rejected(string $query, string $field): void
    {
        $this->getJson('/?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidFilterCases(): array
    {
        return [
            'search array' => ['q[]=data', 'q'],
            'search too long' => ['q='.str_repeat('a', 121), 'q'],
            'invalid semester' => ['semester=99', 'semester'],
            'invalid status' => ['status=reviewed', 'status'],
            'invalid unfinished preference' => ['belum_selesai=anything', 'belum_selesai'],
            'invalid display preference' => ['ringkas=anything', 'ringkas'],
        ];
    }
}
