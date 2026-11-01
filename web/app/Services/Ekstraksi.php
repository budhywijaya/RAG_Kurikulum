<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Hasil Pemecah dokumen (output/ekstraksi/<slug>.json) dan cara menerapkannya:
 *   - profil lulusan, CPL, BK, susunan MK -> dokumen acuan (masuk ke setiap prompt, jadi dibuat ringkas)
 *   - CPMK per MK                        -> dokumen RAG (hanya diambil untuk MK yang sedang diproses)
 *   - CPL / susunan MK                   -> langsung dipakai sebagai hasil Tahap 1 / Tahap 2 (opsional)
 */
class Ekstraksi
{
    public const BAGIAN = ['profil_lulusan', 'cpl', 'bahan_kajian', 'mata_kuliah', 'cpmk'];

    public function __construct(private Rag $rag, private Pengaturan $pengaturan)
    {
    }

    // ------------------------------------------------------------
    // Berkas hasil
    // ------------------------------------------------------------
    public function path(string $slug): string
    {
        abort_unless(preg_match('/^[a-z0-9_]+$/', $slug), 404);

        return $this->rag->base("output/ekstraksi/$slug.json");
    }

    public function muat(string $slug): ?array
    {
        $path = $this->path($slug);
        $data = File::exists($path) ? json_decode(File::get($path), true) : null;

        return is_array($data) ? self::normal($data) : null;
    }

    /** Lengkapi kolom yang hilang (mis. setelah revisi manual) agar tampilan dan penerapan tidak gagal. */
    public static function normal(array $h): array
    {
        $bawaan = [
            'profil_lulusan' => ['kode' => '', 'deskripsi' => '', 'halaman' => 0],
            'cpl' => ['kode' => '', 'ranah' => '', 'rumusan' => '', 'profil_lulusan' => [], 'halaman' => 0],
            'bahan_kajian' => ['kode' => '', 'nama' => '', 'cakupan' => '', 'halaman' => 0],
            'mata_kuliah' => ['kode' => '', 'nama' => '', 'sks' => 0, 'semester' => 0, 'cpl' => [], 'bahan_kajian' => [], 'halaman' => 0],
            'cpmk' => ['mata_kuliah' => '', 'kode' => '', 'rumusan' => '', 'cpl_terkait' => [], 'halaman' => 0],
        ];
        foreach ($bawaan as $bagian => $isi) {
            $h[$bagian] = array_map(fn ($x) => (is_array($x) ? $x : []) + $isi, is_array($h[$bagian] ?? null) ? $h[$bagian] : []);
        }

        return $h + ['catatan' => [], 'sumber' => '', 'halaman_dipakai' => ''];
    }

    public function teks(string $slug): ?string
    {
        $path = $this->path($slug);

        return File::exists($path) ? File::get($path) : null;
    }

    public function daftar(): array
    {
        return collect(File::glob($this->rag->base('output/ekstraksi').DIRECTORY_SEPARATOR.'*.json'))
            ->map(function ($f) {
                $data = json_decode(File::get($f), true) ?: [];

                return [
                    'slug' => pathinfo($f, PATHINFO_FILENAME),
                    'sumber' => $data['sumber'] ?? pathinfo($f, PATHINFO_FILENAME),
                    'halaman' => $data['halaman_dipakai'] ?? '',
                    'diubah' => File::lastModified($f),
                    'jumlah' => collect(self::BAGIAN)->mapWithKeys(fn ($b) => [$b => count($data[$b] ?? [])])->all(),
                ];
            })
            ->sortByDesc('diubah')->values()->all();
    }

    /** Simpan revisi JSON. Mengembalikan pesan error, atau null jika berhasil. */
    public function simpanTeks(string $slug, string $teks): ?string
    {
        $data = json_decode($teks, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return 'JSON tidak valid: '.json_last_error_msg();
        }
        foreach (self::BAGIAN as $b) {
            if (! isset($data[$b]) || ! is_array($data[$b])) {
                return "Struktur tidak sesuai: kunci \"$b\" (berupa daftar) wajib ada.";
            }
        }
        $path = $this->path($slug);
        if (File::exists($path)) {
            File::copy($path, "$path.bak");
        }
        File::put($path, str_replace("\r\n", "\n", $teks));

        return null;
    }

    // ------------------------------------------------------------
    // Pindai halaman (tanpa Gemini)
    // ------------------------------------------------------------
    /** Peta halaman dari `rag_kurikulum.py pindai`, disimpan sementara per versi berkas. */
    public function pindai(string $nama): array
    {
        $path = $this->rag->pathSumber($nama);
        abort_unless($path, 404);

        $kunci = 'pindai/'.sha1($nama.'|'.filesize($path).'|'.filemtime($path)).'.json';
        if (Storage::exists($kunci)) {
            return json_decode(Storage::get($kunci), true);
        }

        $hasil = Process::path($this->rag->base())
            ->env($this->pengaturan->envProses())
            ->timeout(180)
            ->run([config('rag.python'), $this->rag->base(config('rag.script')), 'pindai', '--berkas', Rag::berkasRelatif($nama)]);
        $data = json_decode($hasil->output(), true);
        if (! $hasil->successful() || ! is_array($data)) {
            return ['error' => trim($hasil->errorOutput() ?: $hasil->output()) ?: 'Pindai gagal.'];
        }
        Storage::put($kunci, json_encode($data));

        return $data;
    }

    // ------------------------------------------------------------
    // Validasi (sama dengan validasi_ekstraksi di rag_kurikulum.py)
    // ------------------------------------------------------------
    public function validasi(array $h): array
    {
        $p = [];
        $kode = fn ($b) => array_values(array_filter(array_column($h[$b] ?? [], 'kode')));
        foreach (['profil lulusan' => 'profil_lulusan', 'CPL' => 'cpl', 'BK' => 'bahan_kajian', 'MK' => 'mata_kuliah'] as $label => $b) {
            foreach (array_keys(array_filter(array_count_values($kode($b)), fn ($n) => $n > 1)) as $k) {
                $p[] = "Kode $label ganda: $k";
            }
        }
        $pl = $kode('profil_lulusan');
        $cpl = $kode('cpl');
        $bk = $kode('bahan_kajian');
        $namaMk = array_column($h['mata_kuliah'] ?? [], 'nama');

        foreach ($h['cpl'] ?? [] as $c) {
            $p = array_merge($p, Rag::cekKataKerja($c['kode'] ?? '?', $c['rumusan'] ?? ''));
            if (! in_array($c['ranah'] ?? '', Rag::RANAH)) {
                $p[] = ($c['kode'] ?? '?').": ranah '".($c['ranah'] ?? '')."' tidak dikenal";
            }
            foreach ($c['profil_lulusan'] ?? [] as $k) {
                if ($pl && ! in_array($k, $pl)) {
                    $p[] = "{$c['kode']} merujuk $k yang tidak ada di profil lulusan";
                }
            }
        }
        foreach ($h['mata_kuliah'] ?? [] as $m) {
            foreach ($m['cpl'] ?? [] as $k) {
                if (! in_array($k, $cpl)) {
                    $p[] = "{$m['nama']} merujuk $k yang tidak ada di daftar CPL";
                }
            }
            foreach ($m['bahan_kajian'] ?? [] as $k) {
                if ($bk && ! in_array($k, $bk)) {
                    $p[] = "{$m['nama']} merujuk $k yang tidak ada di daftar BK";
                }
            }
        }
        foreach ($h['cpmk'] ?? [] as $c) {
            if ($namaMk && ! in_array($c['mata_kuliah'] ?? '', $namaMk)) {
                $p[] = "{$c['kode']} ({$c['mata_kuliah']}): mata kuliah tidak ada di susunan MK";
            }
            foreach ($c['cpl_terkait'] ?? [] as $k) {
                if (! in_array($k, $cpl)) {
                    $p[] = "{$c['kode']} ({$c['mata_kuliah']}) merujuk $k yang tidak ada di daftar CPL";
                }
            }
        }
        if (! empty($h['mata_kuliah'])) {
            $dipakai = array_merge(...array_map(fn ($m) => $m['cpl'] ?? [], $h['mata_kuliah']));
            foreach (array_diff($cpl, $dipakai) as $k) {
                $p[] = "$k belum dibebankan ke mata kuliah mana pun";
            }
        }

        return $p;
    }

    // ------------------------------------------------------------
    // Terapkan
    // ------------------------------------------------------------
    public static function namaAcuan(string $slug): string
    {
        return "03_ekstraksi_$slug.md";
    }

    public static function namaRag(string $slug): string
    {
        return "cpmk_$slug.md";
    }

    /** Profil lulusan, CPL, BK, dan susunan MK sebagai dokumen acuan ringkas. */
    public function keAcuan(array $h, string $slug): string
    {
        $path = $this->rag->folderDokumen('landasan_kurikulum').DIRECTORY_SEPARATOR.self::namaAcuan($slug);
        File::put($path, $this->markdownAcuan($h));

        return $path;
    }

    public function markdownAcuan(array $h): string
    {
        $sel = fn ($t) => str_replace(['|', "\r", "\n"], ['/', ' ', ' '], (string) $t);
        $daftar = fn ($a) => implode(', ', $a ?? []);

        $md = '# Data kurikulum: '.$h['sumber']."\n\n"
            .'Diekstrak otomatis dari '.$h['sumber'].' (halaman '.$h['halaman_dipakai'].') lalu direview pada '
            .now()->locale('id')->translatedFormat('j F Y').".\n";

        if ($h['profil_lulusan']) {
            $md .= "\n## Profil lulusan\n\n";
            foreach ($h['profil_lulusan'] as $x) {
                $md .= "- {$x['kode']}: ".$sel($x['deskripsi'])."\n";
            }
        }
        if ($h['cpl']) {
            $md .= "\n## Capaian Pembelajaran Lulusan (CPL)\n\n| Kode | Ranah | Rumusan | Profil lulusan |\n|---|---|---|---|\n";
            foreach ($h['cpl'] as $x) {
                $md .= "| {$x['kode']} | {$x['ranah']} | ".$sel($x['rumusan']).' | '.$daftar($x['profil_lulusan'])." |\n";
            }
        }
        if ($h['bahan_kajian']) {
            $md .= "\n## Bahan kajian (BK)\n\n| Kode | Bahan kajian | Cakupan |\n|---|---|---|\n";
            foreach ($h['bahan_kajian'] as $x) {
                $md .= "| {$x['kode']} | ".$sel($x['nama']).' | '.$sel($x['cakupan'])." |\n";
            }
        }
        if ($h['mata_kuliah']) {
            $md .= "\n## Susunan mata kuliah\n\n| Kode | Mata kuliah | SKS | Semester | CPL | BK |\n|---|---|---|---|---|---|\n";
            foreach (collect($h['mata_kuliah'])->sortBy([['semester', 'asc'], ['nama', 'asc']]) as $x) {
                $md .= "| {$x['kode']} | ".$sel($x['nama'])." | {$x['sks']} | {$x['semester']} | "
                    .$daftar($x['cpl']).' | '.$daftar($x['bahan_kajian'])." |\n";
            }
        }

        return $md;
    }

    /**
     * CPMK sebagai dokumen RAG. Satu paragraf per mata kuliah, sehingga chunk yang diambil
     * untuk sebuah MK memuat seluruh CPMK-nya.
     */
    public function keRag(array $h, string $slug): string
    {
        $path = $this->rag->folderDokumen('referensi_pendukung').DIRECTORY_SEPARATOR.self::namaRag($slug);
        File::put($path, $this->markdownRag($h));

        return $path;
    }

    public function markdownRag(array $h): string
    {
        $md = '# CPMK per mata kuliah dari '.$h['sumber']."\n";
        foreach (collect($h['cpmk'])->groupBy('mata_kuliah') as $mk => $daftar) {
            $md .= "\nCPMK mata kuliah $mk (sumber: {$h['sumber']}, hal. ".$daftar->pluck('halaman')->unique()->implode(', ')."):\n";
            foreach ($daftar as $c) {
                $md .= "- {$c['kode']}: ".str_replace(["\r", "\n"], ' ', $c['rumusan'])
                    .($c['cpl_terkait'] ? ' (CPL: '.implode(', ', $c['cpl_terkait']).')' : '')."\n";
            }
        }

        return $md;
    }

    /** CPL sebagai hasil Tahap 1. Mengembalikan nama cadangan hasil lama (jika ada). */
    public function keCpl(array $h): ?string
    {
        $cpl = array_map(fn ($c) => [
            'kode' => $c['kode'],
            'ranah' => $c['ranah'],
            'rumusan' => $c['rumusan'],
            'profil_lulusan' => $c['profil_lulusan'] ?? [],
            'alasan' => "Diambil dari {$h['sumber']} hal. {$c['halaman']}",
        ], $h['cpl']);

        return $this->tulisHasil('1_cpl', ['cpl' => $cpl]);
    }

    /** Susunan MK sebagai hasil Tahap 2. Mengembalikan nama cadangan hasil lama (jika ada). */
    public function kePemetaan(array $h): ?string
    {
        $pemetaan = array_map(fn ($m) => [
            'mata_kuliah' => $m['nama'],
            'sks' => (int) $m['sks'],
            'semester' => (int) $m['semester'],
            'cpl_dibebankan' => $m['cpl'] ?? [],
            'bahan_kajian' => $m['bahan_kajian'] ?? [],
            'alasan' => "Diambil dari {$h['sumber']} hal. {$m['halaman']}",
        ], $h['mata_kuliah']);

        return $this->tulisHasil('2_pemetaan', ['pemetaan' => $pemetaan]);
    }

    /**
     * Mata kuliah yang sudah punya CPMK/Sub-CPMK/RPS tetapi namanya tidak ada di susunan MK hasil
     * ekstraksi. Jika pemetaan diganti, hasil tahap 3-5 MK ini tidak akan tampil lagi.
     */
    public function mkTerlepas(array $h): array
    {
        $baru = array_map(fn ($m) => Rag::slug($m['nama']), $h['mata_kuliah'] ?? []);

        return collect($this->rag->daftarMk())
            ->filter(fn ($m) => $m['ada_cpmk'] && ! in_array($m['slug'], $baru))
            ->pluck('mata_kuliah')->all();
    }

    private function tulisHasil(string $nama, array $data): ?string
    {
        $path = $this->rag->pathHasil($nama);
        $review = new ReviewHasil($this->rag);
        $review->sebelumPerubahan();
        $cadangan = $this->rag->cadangkan($path, $nama);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $review->catatDraf($nama);

        return $cadangan;
    }
}
