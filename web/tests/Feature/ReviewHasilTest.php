<?php

namespace Tests\Feature;

use App\Services\Rag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewHasilTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-review-'.Str::uuid();
        File::ensureDirectoryExists($this->fixturePath.'/output');
        config([
            'rag.path' => $this->fixturePath,
            'filesystems.disks.local.root' => $this->fixturePath.'/storage',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->writeResult('1_cpl', ['cpl' => array_map(fn ($ranah, $i) => [
            'kode' => 'CPL'.($i + 1), 'ranah' => $ranah, 'rumusan' => 'Menganalisis persoalan',
        ], Rag::RANAH, array_keys(Rag::RANAH))]);
        $this->writeResult('2_pemetaan', ['pemetaan' => [[
            'mata_kuliah' => 'Basis Data', 'semester' => 3, 'sks' => 3,
            'cpl_dibebankan' => ['CPL1', 'CPL2', 'CPL3', 'CPL4'], 'bahan_kajian' => [],
        ]]]);
        $this->writeResult('3_cpmk_basis_data', ['cpmk' => [[
            'kode' => 'CPMK1', 'rumusan' => 'Menganalisis basis data', 'level_bloom' => 'C4',
            'cpl_terkait' => ['CPL1', 'CPL2', 'CPL3', 'CPL4'],
        ]]]);
    }

    protected function tearDown(): void
    {
        try {
            File::deleteDirectory($this->fixturePath);
        } finally {
            parent::tearDown();
        }
    }

    private function writeResult(string $name, array $data): void
    {
        File::put($this->fixturePath.'/output/'.$name.'.json', json_encode($data));
    }

    public function test_review_can_only_approve_the_exact_version_the_user_saw(): void
    {
        $response = $this->get('/hasil/cpl')->assertOk();
        $response->assertSee('Tandai sudah direview');
        $token = $response->viewData('review')['token'];
        $this->post('/hasil/1_cpl/review', ['status' => 'direview', 'token' => $token])
            ->assertRedirect('/hasil/cpl');
        $this->get('/hasil/cpl')->assertViewHas('review', fn ($r) => $r['status'] === 'direview');

        $this->writeResult('1_cpl', ['cpl' => []]);
        $this->post('/hasil/1_cpl/review', ['status' => 'final', 'token' => $token])
            ->assertSessionHasErrors('review');
        $this->get('/hasil/cpl')->assertViewHas('review', fn ($r) => $r['status'] === 'revisi');
    }

    public function test_an_upstream_revision_invalidates_downstream_review_and_exposes_a_comparison(): void
    {
        $page = $this->get('/hasil/mk/basis_data?tab=cpmk')->assertOk();
        $page->assertSee('Tandai sudah direview');
        $token = $page->viewData('review')['token'];
        $this->post('/hasil/3_cpmk_basis_data/review', ['status' => 'direview', 'token' => $token])->assertRedirect();

        $cpl = app(Rag::class)->muat('1_cpl');
        $cpl['cpl'][0]['rumusan'] = 'Mengevaluasi persoalan terbaru';
        $this->put('/hasil/1_cpl', ['isi' => json_encode($cpl)])->assertRedirect();
        $this->get('/hasil/mk/basis_data?tab=cpmk')
            ->assertViewHas('review', fn ($r) => $r['status'] === 'usang')
            ->assertSee('Sumber berubah');
        $this->get('/hasil/3_cpmk_basis_data/perubahan')
            ->assertOk()->assertSee('Menganalisis persoalan')->assertSee('Mengevaluasi persoalan terbaru');
        $this->post('/hasil/3_cpmk_basis_data/review', ['status' => 'final', 'token' => $token])
            ->assertSessionHasErrors('review');
    }

    public function test_final_status_requires_passing_validation(): void
    {
        $this->writeResult('1_cpl', ['cpl' => []]);
        $page = $this->get('/hasil/cpl')->assertOk();
        $this->post('/hasil/1_cpl/review', ['status' => 'final', 'token' => $page->viewData('review')['token']])
            ->assertSessionHasErrors('review');
        $this->get('/hasil/cpl')->assertViewHas('review', fn ($r) => $r['status'] !== 'final');
    }

    public function test_extraction_application_preserves_the_old_source_basis_for_legacy_downstream_results(): void
    {
        app(\App\Services\Ekstraksi::class)->keCpl([
            'sumber' => 'kurikulum.pdf', 'cpl' => [[
                'kode' => 'CPL1', 'ranah' => 'Sikap', 'rumusan' => 'Mengevaluasi sumber baru', 'halaman' => 1,
            ]],
        ]);

        $this->assertSame('usang', app(\App\Services\ReviewHasil::class)->status('3_cpmk_basis_data')['status']);
    }

    public function test_a_successful_generation_returns_the_result_to_draft_without_calling_an_external_process(): void
    {
        $review = app(\App\Services\ReviewHasil::class);
        $review->tandai('1_cpl', 'final');
        \Illuminate\Support\Facades\Process::fake();
        $run = \App\Models\Run::create(['tahap' => 'cpl', 'status' => 'antri', 'dry_run' => false]);
        (new \App\Jobs\JalankanTahap($run))->handle(app(Rag::class), app(\App\Services\Pengaturan::class), app(\App\Services\Sandbox::class));

        $this->assertSame('draf', $review->status('1_cpl')['status']);
    }

    public function test_dashboard_distinguishes_available_results_from_reviewed_results(): void
    {
        $this->get('/')->assertOk()
            ->assertViewHas('kemajuan', fn ($p) => $p && $p['cpmk'] === 1 && $p['rps'] === 0 && $p['direview'] === 0)
            ->assertSee('Kemajuan penyusunan')
            ->assertDontSee('CPL / mata kuliah terpetakan');
        app(\App\Services\ReviewHasil::class)->tandai('3_cpmk_basis_data', 'direview');
        $this->get('/?status=direview')->assertOk()
            ->assertViewHas('kemajuan', fn ($p) => $p['direview'] === 1)
            ->assertViewHas('mkTerfilter', fn ($courses) => count($courses) === 1)
            ->assertSee('Sudah direview');
    }

    public function test_dashboard_offers_the_last_opened_course_and_an_explicit_course_choice(): void
    {
        $this->get('/hasil/mk/basis_data?tab=cpmk')->assertOk();
        $this->get('/')->assertOk()
            ->assertViewHas('lanjutan', fn ($p) => $p && $p['slug'] === 'basis_data' && str_contains($p['url'], 'tab=cpmk'))
            ->assertSee('Lanjutkan pekerjaan terakhir')
            ->assertSee('Pilih mata kuliah yang ingin dikerjakan');
    }

    public function test_review_and_revision_are_blocked_while_real_generation_is_active(): void
    {
        $token = app(\App\Services\ReviewHasil::class)->token('1_cpl');
        \App\Models\Run::create(['tahap' => 'cpl', 'status' => 'berjalan', 'dry_run' => false]);
        $this->post('/hasil/1_cpl/review', ['status' => 'final', 'token' => $token])->assertSessionHasErrors('review');
        $this->put('/hasil/1_cpl', ['isi' => '{"cpl":[]}'])->assertSessionHasErrors('isi');
        $this->assertNotEmpty(app(Rag::class)->muat('1_cpl')['cpl']);
    }
}
