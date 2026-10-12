<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Salinan proyek RAG untuk uji coba (dry-run) di storage/app/dry-run.
 *
 * Mode --dry-run pada skrip menulis jawaban contoh ke output/ dan index tiruan ke index/, jadi selalu
 * dijalankan di sini. Salinan ini bertahan antar uji coba sehingga alur bisa dicoba berurutan
 * (index -> cpl -> pemetaan -> ...), dan bisa disalin ulang dari data asli kapan saja.
 */
class Sandbox
{
    private const PENANDA = '.dibuat';

    public function __construct(private Rag $asli)
    {
    }

    public function path(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'dry-run');
    }

    public function ada(): bool
    {
        return File::exists($this->path().DIRECTORY_SEPARATOR.self::PENANDA);
    }

    /** Waktu salinan dibuat (unix time), atau null. */
    public function dibuat(): ?int
    {
        return $this->ada() ? File::lastModified($this->path().DIRECTORY_SEPARATOR.self::PENANDA) : null;
    }

    /** Akses ke dokumen/index/hasil di dalam salinan. */
    public function rag(): Rag
    {
        return new Rag($this->path());
    }

    /** Hapus salinan lama lalu salin dokumen, index, dan hasil dari data asli. */
    public function buat(): void
    {
        $tujuan = $this->path();
        File::deleteDirectory($tujuan);
        File::ensureDirectoryExists("$tujuan/output");

        foreach (array_keys(config('rag.folder_dokumen')) as $folder) {
            if (File::isDirectory($this->asli->base("dokumen/$folder"))) {
                File::copyDirectory($this->asli->base("dokumen/$folder"), "$tujuan/dokumen/$folder");
            }
        }
        if (File::isDirectory($this->asli->base('index'))) {
            File::copyDirectory($this->asli->base('index'), "$tujuan/index");
        }
        foreach (File::glob($this->asli->base('output').DIRECTORY_SEPARATOR.'*.json') as $f) {
            File::copy($f, "$tujuan/output/".basename($f));
        }
        File::put($tujuan.DIRECTORY_SEPARATOR.self::PENANDA, now()->toIso8601String());
    }

    /** Salin satu dokumen sumber (dokumen/arsip/) untuk uji coba Pemecah dokumen. */
    public function salinSumber(string $nama): void
    {
        $asal = $this->asli->pathSumber($nama);
        if ($asal) {
            $tujuan = $this->path().DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, Rag::berkasRelatif($nama));
            File::ensureDirectoryExists(dirname($tujuan));
            File::copy($asal, $tujuan);
        }
    }

    /** Pastikan salinan ada dan skripnya versi terbaru; kembalikan folder kerja. */
    public function siapkan(): string
    {
        if (! $this->ada()) {
            $this->buat();
        }
        // skrip memakai Path(__file__).parent sebagai basis, jadi salinannya harus berada di dalam sandbox
        File::copy($this->asli->base(config('rag.script')), $this->path().DIRECTORY_SEPARATOR.config('rag.script'));

        return $this->path();
    }
}
