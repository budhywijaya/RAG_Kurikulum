<?php

namespace Tests\Feature;

use App\Services\Ekstraksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class PemecahReviewTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-pemecah-'.Str::uuid();
        foreach (['output/ekstraksi', 'dokumen/arsip', 'dokumen/landasan_kurikulum', 'dokumen/referensi_pendukung'] as $folder) {
            File::ensureDirectoryExists($this->fixturePath.'/'.$folder);
        }
        config([
            'rag.path' => $this->fixturePath,
            'filesystems.disks.local.root' => $this->fixturePath.'/storage',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        File::put($this->fixturePath.'/dokumen/arsip/kurikulum.pdf', "%PDF-1.4\n% sandbox source\n");
        $this->saveExtraction();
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

    private function saveExtraction(array $changes = []): void
    {
        $data = Ekstraksi::normal(array_replace([
            'sumber' => 'kurikulum.pdf', 'halaman_dipakai' => '2-4',
            'profil_lulusan' => [['kode' => 'PL1', 'deskripsi' => 'Analis', 'halaman' => 2]],
            'cpl' => [['kode' => 'CPL01', 'ranah' => 'Pengetahuan', 'rumusan' => 'Menganalisis data', 'halaman' => 3]],
            'bahan_kajian' => [['kode' => 'BK1', 'nama' => 'Data', 'halaman' => 3]],
            'mata_kuliah' => [['kode' => 'IF01', 'nama' => 'Basis Data', 'sks' => 3, 'semester' => 2, 'cpl' => ['CPL01'], 'halaman' => 4]],
            'cpmk' => [['mata_kuliah' => 'Basis Data', 'kode' => 'CPMK1', 'rumusan' => 'Menganalisis skema', 'halaman' => 4]],
        ], $changes));
        File::put($this->fixturePath.'/output/ekstraksi/kurikulum.json', json_encode($data));
    }

    public function test_result_shows_page_source_links_and_accessible_side_by_side_pdf_preview(): void
    {
        $this->get('/pemecah/hasil/kurikulum')->assertOk()
            ->assertSee('id="review-berdampingan"', false)
            ->assertSee('id="pratinjau-sumber"', false)
            ->assertSee('type="application/pdf"', false)
            ->assertSee('/pemecah/sumber/kurikulum.pdf/lihat#page=3', false)
            ->assertSee('Lihat sumber halaman 2')->assertSee('Lihat sumber halaman 3')->assertSee('Lihat sumber halaman 4')
            ->assertSee('Buka sumber di tab baru')->assertSee('target="_blank"', false)
            ->assertSee('Simpan sebagai Landasan Kurikulum')->assertSee('Simpan CPMK sebagai Referensi Pendukung')
            ->assertSee('pemecah-review.js', false);
    }

    public function test_missing_source_and_unknown_page_do_not_offer_broken_page_links(): void
    {
        $this->saveExtraction(['cpl' => [['kode' => 'CPL01', 'halaman' => 0]]]);
        $this->get('/pemecah/hasil/kurikulum')->assertOk()->assertDontSee('Lihat sumber halaman 0');
        File::delete($this->fixturePath.'/dokumen/arsip/kurikulum.pdf');
        $this->get('/pemecah/hasil/kurikulum')->assertOk()
            ->assertSee('Berkas sumber tidak tersedia')->assertDontSee('id="pratinjau-sumber"', false)
            ->assertDontSee('Lihat sumber halaman');
    }

    public function test_preview_summarizes_selected_destinations_and_cpl_mk_differences_without_writes(): void
    {
        File::put($this->fixturePath.'/output/1_cpl.json', json_encode(['cpl' => [
            ['kode' => 'CPL01', 'rumusan' => 'Rumusan lama', 'ranah' => 'Pengetahuan', 'profil_lulusan' => []],
            ['kode' => 'CPL99', 'rumusan' => 'Dihapus'],
        ]]));
        File::put($this->fixturePath.'/output/2_pemetaan.json', json_encode(['pemetaan' => [
            ['mata_kuliah' => 'MK Lama', 'sks' => 2, 'semester' => 1, 'cpl_dibebankan' => [], 'bahan_kajian' => []],
        ]]));
        File::put($this->fixturePath.'/output/3_cpmk_mk_lama.json', '{}');
        $before = File::get($this->fixturePath.'/output/1_cpl.json');
        $this->get('/pemecah/hasil/kurikulum/pratinjau?acuan=1&rag=1&cpl=1&pemetaan=1')
            ->assertOk()->assertSee('Pratinjau penerapan')->assertSee('Belum ada berkas yang ditulis')
            ->assertSee('dokumen/landasan_kurikulum/03_ekstraksi_kurikulum.md')->assertSee('dokumen/referensi_pendukung/cpmk_kurikulum.md')
            ->assertSee('output/1_cpl.json')->assertSee('output/2_pemetaan.json')
            ->assertSee('Ditambah')->assertSee('Ditimpa')->assertSee('1 CPL')->assertSee('1 mata kuliah')
            ->assertSee('Diubah: CPL01')->assertSee('Dihapus: CPL99')->assertSee('Rumusan lama')->assertSee('Menganalisis data')
            ->assertSee('Ditambah: Basis Data')->assertSee('Dihapus: MK Lama')->assertSee('tidak akan tampil lagi')
            ->assertSee('name="fingerprint"', false)->assertSee('name="konfirmasi"', false)
            ->assertSee('Konfirmasi dan terapkan')->assertSee('pemecah-review.js', false);
        $this->assertSame($before, File::get($this->fixturePath.'/output/1_cpl.json'));
        $this->assertFileDoesNotExist($this->fixturePath.'/dokumen/landasan_kurikulum/03_ekstraksi_kurikulum.md');
        $this->assertFileDoesNotExist($this->fixturePath.'/dokumen/referensi_pendukung/cpmk_kurikulum.md');
        $this->get('/pemecah/hasil/kurikulum')->assertOk()
            ->assertSee('method="get"', false)->assertSee('Pratinjau sebelum menerapkan');
    }

    public function test_legacy_folder_preview_and_application_resolve_the_same_destinations(): void
    {
        File::moveDirectory($this->fixturePath.'/dokumen/landasan_kurikulum', $this->fixturePath.'/dokumen/acuan');
        File::moveDirectory($this->fixturePath.'/dokumen/referensi_pendukung', $this->fixturePath.'/dokumen/rps_lama');
        $preview = $this->get('/pemecah/hasil/kurikulum/pratinjau?acuan=1&rag=1')->assertOk()
            ->assertSee('dokumen/acuan/03_ekstraksi_kurikulum.md')
            ->assertSee('dokumen/rps_lama/cpmk_kurikulum.md');
        $this->post('/pemecah/hasil/kurikulum/terapkan', [
            'acuan' => 1, 'rag' => 1, 'konfirmasi' => 1, 'fingerprint' => $preview->viewData('fingerprint'),
        ])->assertRedirect()->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', fn ($pesan) => str_contains($pesan, 'Landasan Kurikulum')
                && str_contains($pesan, 'Referensi Pendukung'));
        $this->assertFileExists($this->fixturePath.'/dokumen/acuan/03_ekstraksi_kurikulum.md');
        $this->assertFileExists($this->fixturePath.'/dokumen/rps_lama/cpmk_kurikulum.md');
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/landasan_kurikulum');
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/referensi_pendukung');
    }

    public function test_apply_requires_a_matching_preview_and_explicit_confirmation_before_any_write(): void
    {
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'konfirmasi' => 1, 'fingerprint' => str_repeat('a', 64)])
            ->assertSessionHasErrors('terapkan');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
        $preview = $this->get('/pemecah/hasil/kurikulum/pratinjau?cpl=1')->assertOk();
        $fingerprint = $preview->viewData('fingerprint');
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('konfirmasi');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'pemetaan' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('terapkan');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/2_pemetaan.json');
    }

    public function test_changed_extraction_or_destination_invalidates_the_preview_without_writes(): void
    {
        $fingerprint = $this->get('/pemecah/hasil/kurikulum/pratinjau?cpl=1')->viewData('fingerprint');
        $this->saveExtraction(['cpl' => [['kode' => 'CPL02', 'rumusan' => 'Berubah']]]);
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('terapkan');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
        $fingerprint = $this->get('/pemecah/hasil/kurikulum/pratinjau?cpl=1')->viewData('fingerprint');
        File::put($this->fixturePath.'/output/1_cpl.json', '{"cpl":[]}');
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('terapkan');
        $this->assertSame('{"cpl":[]}', File::get($this->fixturePath.'/output/1_cpl.json'));
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/output/riwayat');
    }

    public function test_confirmed_apply_writes_reviewed_data_backs_up_old_results_and_offers_next_actions(): void
    {
        File::put($this->fixturePath.'/output/1_cpl.json', '{"cpl":[]}');
        $fingerprint = $this->get('/pemecah/hasil/kurikulum/pratinjau?acuan=1&rag=1&cpl=1&pemetaan=1')->viewData('fingerprint');
        $this->post('/pemecah/hasil/kurikulum/terapkan', [
            'acuan' => 1, 'rag' => 1, 'cpl' => 1, 'pemetaan' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint,
        ])->assertRedirect(route('pemecah.hasil', 'kurikulum'))->assertSessionHasNoErrors();
        $this->assertSame('CPL01', json_decode(File::get($this->fixturePath.'/output/1_cpl.json'), true)['cpl'][0]['kode']);
        $this->assertSame('Basis Data', json_decode(File::get($this->fixturePath.'/output/2_pemetaan.json'), true)['pemetaan'][0]['mata_kuliah']);
        $this->assertStringContainsString('Menganalisis data', File::get($this->fixturePath.'/dokumen/landasan_kurikulum/03_ekstraksi_kurikulum.md'));
        $this->assertStringContainsString('Menganalisis skema', File::get($this->fixturePath.'/dokumen/referensi_pendukung/cpmk_kurikulum.md'));
        $backups = File::glob($this->fixturePath.'/output/riwayat/1_cpl_*.json');
        $this->assertCount(1, $backups);
        $this->assertSame('{"cpl":[]}', File::get($backups[0]));
        $this->get('/pemecah/hasil/kurikulum')->assertOk()
            ->assertSee('Penerapan selesai')->assertSee('Buka CPL')->assertSee('Buka pemetaan')->assertSee('Index ulang')
            ->assertSee('href="'.route('hasil.cpl').'"', false)->assertSee('href="'.route('hasil.pemetaan').'"', false)
            ->assertSee('href="'.route('dokumen.index').'"', false);
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['acuan' => 1, 'rag' => 1, 'cpl' => 1, 'pemetaan' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('terapkan');
    }

    public function test_text_sources_keep_a_new_tab_fallback_without_fake_pdf_pagination(): void
    {
        File::put($this->fixturePath.'/dokumen/arsip/kurikulum.md', '# Sandbox source');
        $this->saveExtraction(['sumber' => 'kurikulum.md']);
        $this->get('/pemecah/hasil/kurikulum')->assertOk()
            ->assertSee('penomoran halaman tidak tersedia pada MD/TXT')
            ->assertSee('/pemecah/sumber/kurikulum.md/lihat', false)
            ->assertSee('Lihat sumber halaman 3')->assertSee('Buka sumber di tab baru')
            ->assertDontSee('id="pratinjau-sumber"', false)
            ->assertDontSee('/pemecah/sumber/kurikulum.md/lihat#page=', false);
    }

    public function test_preview_validates_selection_and_missing_extraction_without_writes(): void
    {
        $this->get('/pemecah/hasil/kurikulum/pratinjau')->assertRedirect(route('pemecah.hasil', 'kurikulum'))
            ->assertSessionHasErrors('terapkan');
        $this->getJson('/pemecah/hasil/kurikulum/pratinjau?cpl[]=1')->assertUnprocessable()->assertJsonValidationErrors('cpl');
        $this->getJson('/pemecah/hasil/kurikulum/pratinjau?cpl=wrong')->assertUnprocessable()->assertJsonValidationErrors('cpl');
        $this->get('/pemecah/hasil/tidak_ada/pratinjau?cpl=1')->assertNotFound();
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
    }

    public function test_active_real_run_still_blocks_a_confirmed_apply(): void
    {
        $fingerprint = $this->get('/pemecah/hasil/kurikulum/pratinjau?cpl=1')->viewData('fingerprint');
        \App\Models\Run::create(['tahap' => 'cpl', 'status' => 'berjalan', 'dry_run' => false]);
        $this->post('/pemecah/hasil/kurikulum/terapkan', ['cpl' => 1, 'konfirmasi' => 1, 'fingerprint' => $fingerprint])
            ->assertSessionHasErrors('terapkan');
        $this->assertFileDoesNotExist($this->fixturePath.'/output/1_cpl.json');
    }

    public function test_source_endpoint_serves_only_allowlisted_source_files_inline(): void
    {
        foreach (['pdf' => 'application/pdf', 'md' => 'text/plain; charset=UTF-8', 'txt' => 'text/plain; charset=UTF-8'] as $extension => $type) {
            $name = 'kurikulum.'.$extension;
            if ($extension !== 'pdf') {
                File::put($this->fixturePath.'/dokumen/arsip/'.$name, '<script>alert(1)</script>');
            }
            $response = $this->get('/pemecah/sumber/'.$name.'/lihat');
            $response->assertOk()->assertHeader('Content-Type', $type)->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        }
        File::put($this->fixturePath.'/dokumen/arsip/rahasia.php', '<?php secret');
        foreach (['rahasia.php', 'hilang.pdf', '.tersembunyi.txt', '..%5C..%5Crahasia.txt', '..%2Frahasia.txt', 'C%3A%5Crahasia.txt'] as $name) {
            $this->get('/pemecah/sumber/'.$name.'/lihat')->assertNotFound();
        }
    }
}
