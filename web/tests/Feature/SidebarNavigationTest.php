<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-sidebar-'.Str::uuid();
        File::ensureDirectoryExists($this->fixturePath.'/output');
        config([
            'rag.path' => $this->fixturePath,
            'filesystems.disks.local.root' => $this->fixturePath.'/storage',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        File::put($this->fixturePath.'/output/1_cpl.json', '{"cpl":[]}');
        File::put($this->fixturePath.'/output/2_pemetaan.json', json_encode(['pemetaan' => [
            ['mata_kuliah' => 'Basis Data', 'sks' => 3, 'semester' => 2, 'cpl_dibebankan' => [], 'bahan_kajian' => []],
            ['mata_kuliah' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'cpl_dibebankan' => [], 'bahan_kajian' => []],
        ]]));
        File::put($this->fixturePath.'/output/3_cpmk_basis_data.json', '{"mata_kuliah":"Basis Data","cpmk":[]}');
    }

    protected function tearDown(): void
    {
        try {
            File::deleteDirectory($this->fixturePath);
        } finally {
            parent::tearDown();
        }
    }

    private function navigation(string $url): DOMXPath
    {
        $response = $this->get($url)->assertOk();
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    public function test_navigation_groups_existing_destinations_under_native_dropdown_menus(): void
    {
        $nav = $this->navigation('/dokumen');
        $this->assertSame(1, $nav->query('//nav[@aria-label="Navigasi utama"]')->length);
        foreach (['dokumen' => '/dokumen', 'hasil' => '/hasil/cpl', 'proses' => '/proses', 'sistem' => '/pengaturan'] as $group => $url) {
            $this->assertSame(1, $nav->query('//details[@data-nav-group="'.$group.'"]/summary')->length);
            $this->assertSame(1, $nav->query('//details[@data-nav-group="'.$group.'"]//a[@href="'.url($url).'"]')->length);
        }
        $this->assertSame(1, $nav->query('//nav/a[@href="'.url('/').'"]')->length);
    }

    public function test_result_editors_keep_the_matching_menu_open_and_mark_one_current_destination(): void
    {
        foreach (['1_cpl' => '/hasil/cpl', '2_pemetaan' => '/hasil/pemetaan', '3_cpmk_basis_data' => '/hasil/mk/basis_data'] as $result => $destination) {
            $nav = $this->navigation("/hasil/$result/edit");
            $this->assertSame(1, $nav->query('//details[@data-nav-group="hasil"][@open]')->length);
            $this->assertSame(1, $nav->query('//nav//a[@aria-current="page"]')->length);
            $this->assertSame(1, $nav->query('//nav//a[@aria-current="page"][@href="'.url($destination).'"]')->length);
            if ($result === '3_cpmk_basis_data') {
                $this->assertSame(1, $nav->query('//details[@data-nav-group="mata-kuliah"][@open]')->length);
            }
        }
    }

    public function test_course_menu_includes_later_stage_results_without_a_cpmk_file(): void
    {
        File::put($this->fixturePath.'/output/5_rps_algoritma.json', '{}');
        $nav = $this->navigation('/dokumen');
        $this->assertSame(1, $nav->query('//details[@data-nav-group="mata-kuliah"]//a[@href="'.url('/hasil/mk/algoritma').'"]')->length);
        $this->assertSame('2', trim($nav->query('//span[@class="nav-count"]')->item(0)->textContent));
    }

    public function test_layout_exposes_accessible_menu_controls(): void
    {
        $response = $this->get('/hasil/3_cpmk_basis_data/edit')->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('aria-controls="sidebar-content"', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('id="sidebar-content"', false)
            ->assertSee('href="#konten-utama"', false)
            ->assertSee('id="konten-utama"', false)
            ->assertSee('css/sidebar.css', false);
        if ($path = getenv('SIDEBAR_FIXTURE_PATH')) {
            File::put($path, $response->getContent());
        }
    }
}
