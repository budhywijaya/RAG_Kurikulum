<?php

namespace Tests\Feature;

use App\Services\Rag;
use App\Services\Sandbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentFolderNamesTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-folder-names-'.Str::uuid();
        foreach (['dokumen/landasan_kurikulum', 'dokumen/referensi_pendukung'] as $folder) {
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
        File::put($this->fixturePath.'/dokumen/landasan_kurikulum/pedoman.md', 'Pedoman OBE');
        File::put($this->fixturePath.'/dokumen/referensi_pendukung/contoh.md', 'Contoh RPS');
    }

    protected function tearDown(): void
    {
        try {
            File::deleteDirectory($this->fixturePath);
        } finally {
            parent::tearDown();
        }
    }

    public function test_document_page_uses_clear_names_and_new_folder_links(): void
    {
        $this->get('/dokumen')->assertOk()
            ->assertSee('Landasan Kurikulum')->assertSee('Referensi Pendukung')
            ->assertSee('value="landasan_kurikulum"', false)->assertSee('value="referensi_pendukung"', false)
            ->assertSee('/dokumen/landasan_kurikulum/pedoman.md', false)
            ->assertSee('/dokumen/referensi_pendukung/contoh.md', false)
            ->assertDontSee('rps_lama')->assertDontSee('acuan/');
    }

    public function test_new_and_legacy_links_read_the_same_documents(): void
    {
        foreach (['landasan_kurikulum', 'acuan'] as $folder) {
            $this->get("/dokumen/$folder/pedoman.md")->assertOk()->assertContent('Pedoman OBE');
        }
        foreach (['referensi_pendukung', 'rps_lama'] as $folder) {
            $this->get("/dokumen/$folder/contoh.md")->assertOk()->assertContent('Contoh RPS');
        }
    }

    public function test_upload_accepts_both_names_and_writes_to_the_new_folders(): void
    {
        foreach (['landasan_kurikulum' => 'landasan_kurikulum', 'acuan' => 'landasan_kurikulum',
            'referensi_pendukung' => 'referensi_pendukung', 'rps_lama' => 'referensi_pendukung'] as $alias => $folder) {
            $this->post('/dokumen', [
                'folder' => $alias,
                'file' => [UploadedFile::fake()->createWithContent("$alias.txt", 'Dokumen uji')],
            ])->assertRedirect()->assertSessionHasNoErrors()
                ->assertSessionHas('sukses', fn ($pesan) => str_contains($pesan, config("rag.folder_dokumen.$folder"))
                    && ($folder !== 'referensi_pendukung' || str_contains($pesan, 'indexing ulang')));
            $this->assertSame('Dokumen uji', File::get($this->fixturePath."/dokumen/$folder/$alias.txt"));
        }
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/acuan');
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/rps_lama');
    }

    public function test_delete_via_a_legacy_link_targets_the_new_folder(): void
    {
        $this->delete('/dokumen/acuan/pedoman.md')->assertRedirect();
        $this->assertFileDoesNotExist($this->fixturePath.'/dokumen/landasan_kurikulum/pedoman.md');
        $this->delete('/dokumen/referensi_pendukung/contoh.md')->assertRedirect();
        $this->assertFileDoesNotExist($this->fixturePath.'/dokumen/referensi_pendukung/contoh.md');
    }

    public function test_legacy_installations_remain_readable_without_creating_empty_replacements(): void
    {
        File::moveDirectory($this->fixturePath.'/dokumen/landasan_kurikulum', $this->fixturePath.'/dokumen/acuan');
        File::moveDirectory($this->fixturePath.'/dokumen/referensi_pendukung', $this->fixturePath.'/dokumen/rps_lama');
        $this->get('/dokumen')->assertOk()->assertSee('pedoman.md')->assertSee('contoh.md');
        $this->get('/dokumen/landasan_kurikulum/pedoman.md')->assertOk()->assertContent('Pedoman OBE');
        $this->get('/dokumen/referensi_pendukung/contoh.md')->assertOk()->assertContent('Contoh RPS');
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/landasan_kurikulum');
        $this->assertDirectoryDoesNotExist($this->fixturePath.'/dokumen/referensi_pendukung');
    }

    public function test_canonical_folder_takes_precedence_without_deleting_legacy_data(): void
    {
        File::ensureDirectoryExists($this->fixturePath.'/dokumen/acuan');
        File::put($this->fixturePath.'/dokumen/acuan/pedoman.md', 'Versi lama');
        $this->get('/dokumen/acuan/pedoman.md')->assertOk()->assertContent('Pedoman OBE');
        $this->assertSame('Versi lama', File::get($this->fixturePath.'/dokumen/acuan/pedoman.md'));
    }

    public function test_sandbox_copies_legacy_documents_into_the_new_folder_names(): void
    {
        File::moveDirectory($this->fixturePath.'/dokumen/landasan_kurikulum', $this->fixturePath.'/dokumen/acuan');
        File::moveDirectory($this->fixturePath.'/dokumen/referensi_pendukung', $this->fixturePath.'/dokumen/rps_lama');
        $this->app->useStoragePath($this->fixturePath.'/laravel-storage');
        $sandbox = new Sandbox(new Rag);
        $sandbox->buat();
        $this->assertSame('Pedoman OBE', File::get($sandbox->path().'/dokumen/landasan_kurikulum/pedoman.md'));
        $this->assertSame('Contoh RPS', File::get($sandbox->path().'/dokumen/referensi_pendukung/contoh.md'));
    }

    public function test_unknown_document_folder_cannot_escape_the_allowlist(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Rag)->folderDokumen('../output');
    }
}
