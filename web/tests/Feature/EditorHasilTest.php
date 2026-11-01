<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditorHasilTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = rtrim(getenv('TMPDIR'), '\\/').'/rag-editor-'.Str::uuid();
        File::ensureDirectoryExists($this->fixturePath.'/output');
        config([
            'rag.path' => $this->fixturePath,
            'filesystems.disks.local.root' => $this->fixturePath.'/storage',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        File::put($this->fixturePath.'/output/1_cpl.json', '{"cpl":[],"catatan":"<script>alert(1)</script>"}');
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

    public function test_editor_renders_schema_script_before_ui_and_scoped_stylesheet_in_head(): void
    {
        $response = $this->get(route('hasil.edit', '1_cpl'))->assertOk()
            ->assertSeeInOrder(['css/editor-hasil.css', '</head>', 'id="form-edit"', 'js/editor-hasil-model.js', 'js/editor-hasil.js'], false)
            ->assertSee('aria-controls="form-fields raw-editor"', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->assertStringContainsString('"cpl":[]', html_entity_decode($response->getContent()));
    }

    public function test_action_label_says_revisi_hasil_without_changing_destination(): void
    {
        $html = view('hasil._aksi', ['nama' => '1_cpl'])->render();
        $this->assertStringContainsString('href="'.route('hasil.edit', '1_cpl').'">Revisi hasil</a>', $html);
        $this->assertStringNotContainsString('Revisi JSON', $html);
    }
}
