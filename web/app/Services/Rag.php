<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Jembatan ke folder proyek rag_kurikulum.py: dokumen, index, dan hasil tiap tahap di output/.
 * Aturan nama file dan validasi di sini disamakan dengan skrip Python.
 */
class Rag
{
    public const KATA_TERLARANG = ['memahami', 'mengetahui', 'menyadari', 'mengerti'];

    public const RANAH = ['Sikap', 'Pengetahuan', 'Keterampilan Umum', 'Keterampilan Khusus'];

    public const EKSTENSI_DOKUMEN = ['md', 'txt', 'pdf'];

    /** Nama lama tetap diterima untuk tautan dan instalasi yang belum dipindahkan. */
    public const ALIAS_FOLDER_DOKUMEN = ['acuan' => 'landasan_kurikulum', 'rps_lama' => 'referensi_pendukung'];

    /** Hasil tahap sebelumnya yang wajib ada sebelum sebuah tahap dijalankan. */
    public const PRASYARAT = ['cpl' => null, 'pemetaan' => 'cpl', 'cpmk' => 'pemetaan', 'subcpmk' => 'cpmk', 'rps' => 'subcpmk'];

    /** @param string|null $basis folder proyek RAG; null = RAG_PATH (data asli) */
    public function __construct(private ?string $basis = null)
    {
    }

    public function base(string $sub = ''): string
    {
        $base = rtrim($this->basis ?? config('rag.path'), '\\/');

        return $sub === '' ? $base : $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub);
    }

    public function skripAda(): bool
    {
        return File::exists($this->base(config('rag.script')));
    }

    // ------------------------------------------------------------
    // Dokumen
    // ------------------------------------------------------------
    public function folderDokumen(string $folder): string
    {
        return $this->base($this->folderDokumenRelatif($folder));
    }

    public function folderDokumenRelatif(string $folder): string
    {
        $folder = self::ALIAS_FOLDER_DOKUMEN[$folder] ?? $folder;
        if (! array_key_exists($folder, config('rag.folder_dokumen'))) {
            throw new InvalidArgumentException("Folder tidak dikenal: $folder");
        }

        $lama = array_search($folder, self::ALIAS_FOLDER_DOKUMEN, true);
        if (! File::isDirectory($this->base("dokumen/$folder")) && $lama !== false
            && File::isDirectory($this->base("dokumen/$lama"))) {
            return "dokumen/$lama";
        }

        return "dokumen/$folder";
    }

    public function daftarDokumen(string $folder): array
    {
        $dir = $this->folderDokumen($folder);
        if (! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), self::EKSTENSI_DOKUMEN))
            ->map(fn ($f) => [
                'nama' => $f->getFilename(),
                'ukuran' => $f->getSize(),
                'diubah' => $f->getMTime(),
                'ekstensi' => strtolower($f->getExtension()),
            ])
            ->sortBy('nama')->values()->all();
    }

    /** Path aman ke sebuah dokumen; menolak nama yang mengandung path. */
    public function pathDokumen(string $folder, string $nama): string
    {
        abort_if($nama !== basename($nama) || str_starts_with($nama, '.'), 404);

        return $this->folderDokumen($folder).DIRECTORY_SEPARATOR.$nama;
    }

    // ------------------------------------------------------------
    // Dokumen sumber (dokumen/arsip/) untuk Pemecah dokumen
    // ------------------------------------------------------------
    public function folderSumber(): string
    {
        return $this->base('dokumen/'.config('rag.folder_sumber'));
    }

    public function daftarSumber(): array
    {
        $dir = $this->folderSumber();
        if (! File::isDirectory($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), self::EKSTENSI_DOKUMEN))
            ->map(fn ($f) => [
                'nama' => $f->getFilename(),
                'ukuran' => $f->getSize(),
                'diubah' => $f->getMTime(),
                'slug' => self::slug(pathinfo($f->getFilename(), PATHINFO_FILENAME)),
            ])
            ->sortBy('nama')->values()->all();
    }

    /** Path aman ke dokumen sumber; null jika nama tidak valid atau berkas tidak ada. */
    public function pathSumber(string $nama): ?string
    {
        if ($nama !== basename($nama) || str_starts_with($nama, '.')
            || ! in_array(strtolower(pathinfo($nama, PATHINFO_EXTENSION)), self::EKSTENSI_DOKUMEN)) {
            return null;
        }
        $path = $this->folderSumber().DIRECTORY_SEPARATOR.$nama;

        return File::isFile($path) ? $path : null;
    }

    /** Path relatif (dari folder RAG) yang diteruskan ke --berkas. */
    public static function berkasRelatif(string $nama): string
    {
        return 'dokumen/'.config('rag.folder_sumber').'/'.$nama;
    }

    /**
     * Salin berkas hasil yang akan ditimpa ke output/riwayat/<label>_<waktu>.json.
     * Mengembalikan nama berkas cadangan, atau null jika tidak ada yang perlu dicadangkan.
     */
    public function cadangkan(string $path, string $label): ?string
    {
        if (! File::exists($path)) {
            return null;
        }
        $tujuan = $this->base('output/riwayat/'.$label.'_'.now()->format('Ymd_His').'.json');
        File::ensureDirectoryExists(dirname($tujuan));
        File::copy($path, $tujuan);

        return basename($tujuan);
    }

    // ------------------------------------------------------------
    // Index
    // ------------------------------------------------------------
    public function statusIndex(): array
    {
        $chunks = $this->base('index/chunks.json');
        if (! File::exists($chunks)) {
            return ['ada' => false];
        }
        $data = json_decode(File::get($chunks), true) ?: [];
        $terbaruDok = collect($this->daftarDokumen('referensi_pendukung'))->max('diubah') ?? 0;

        return [
            'ada' => true,
            'chunk' => count($data),
            'dokumen' => collect($data)->pluck('sumber')->unique()->count(),
            'diubah' => File::lastModified($chunks),
            // referensi pendukung lebih baru dari index -> perlu index ulang
            'usang' => $terbaruDok > File::lastModified($chunks),
        ];
    }

    // ------------------------------------------------------------
    // Hasil (output/*.json)
    // ------------------------------------------------------------
    public static function slug(string $teks): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($teks)), '_');
    }

    /** Nama berkas hasil sebuah tahap, sama seperti di rag_kurikulum.py. */
    public static function namaHasil(string $tahap, ?string $mk = null): string
    {
        return match ($tahap) {
            'cpl' => '1_cpl',
            'pemetaan' => '2_pemetaan',
            'cpmk' => '3_cpmk_'.self::slug($mk),
            'subcpmk' => '4_subcpmk_'.self::slug($mk),
            'rps' => '5_rps_'.self::slug($mk),
            default => throw new InvalidArgumentException("Tahap tanpa hasil: $tahap"),
        };
    }

    public function pathHasil(string $nama, string $ekstensi = 'json'): string
    {
        if (! preg_match('/^[1-5]_[a-z0-9_]+$/', $nama) || ! in_array($ekstensi, ['json', 'md'])) {
            throw new InvalidArgumentException('Nama hasil tidak valid.');
        }

        return $this->base("output/$nama.$ekstensi");
    }

    public function adaHasil(string $nama): bool
    {
        return File::exists($this->pathHasil($nama));
    }

    public function muat(string $nama): ?array
    {
        $path = $this->pathHasil($nama);
        if (! File::exists($path)) {
            return null;
        }
        $data = json_decode(File::get($path), true);

        return is_array($data) ? $data : null;
    }

    public function teksHasil(string $nama): ?string
    {
        $path = $this->pathHasil($nama);

        return File::exists($path) ? File::get($path) : null;
    }

    /**
     * Simpan JSON hasil revisi. Mengembalikan pesan error, atau null jika berhasil.
     * Catatan: berkas .md buatan skrip tidak ikut diperbarui; tampilan web selalu dibuat dari JSON.
     */
    public function simpanTeks(string $nama, string $teks): ?string
    {
        $data = json_decode($teks, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return 'JSON tidak valid: '.json_last_error_msg();
        }
        $kunci = match ((int) $nama[0]) {
            1 => 'cpl', 2 => 'pemetaan', 3 => 'cpmk', 4 => 'sub_cpmk', 5 => 'pertemuan',
        };
        if (! is_array($data) || ! isset($data[$kunci]) || ! is_array($data[$kunci])) {
            return "Struktur tidak sesuai: kunci \"$kunci\" (berupa daftar) wajib ada.";
        }

        $path = $this->pathHasil($nama);
        (new ReviewHasil($this))->sebelumPerubahan();
        if (File::exists($path)) {
            File::copy($path, $this->base("output/$nama.json.bak"));
        }
        File::put($path, str_replace("\r\n", "\n", $teks));

        return null;
    }

    /** Daftar mata kuliah dari hasil pemetaan, beserta status tahap 3-5. */
    public function daftarMk(): array
    {
        $pemetaan = $this->muat('2_pemetaan')['pemetaan'] ?? [];

        return collect($pemetaan)->map(fn ($m) => $m + [
            'slug' => self::slug($m['mata_kuliah']),
            'ada_cpmk' => $this->adaHasil(self::namaHasil('cpmk', $m['mata_kuliah'])),
            'ada_subcpmk' => $this->adaHasil(self::namaHasil('subcpmk', $m['mata_kuliah'])),
            'ada_rps' => $this->adaHasil(self::namaHasil('rps', $m['mata_kuliah'])),
        ])->sortBy([['semester', 'asc'], ['mata_kuliah', 'asc']])->values()->all();
    }

    public function cariMk(string $slug): ?array
    {
        return collect($this->daftarMk())->firstWhere('slug', $slug);
    }

    /** Alasan sebuah tahap belum bisa dijalankan, atau null jika semua prasyarat terpenuhi. */
    public function cekPrasyarat(string $tahap, ?string $mk = null): ?string
    {
        if (in_array($tahap, ['index', 'ekstrak'])) {
            return null;
        }
        if (! $this->statusIndex()['ada']) {
            return 'Index belum ada. Jalankan indexing dulu.';
        }
        if (config("rag.tahap.$tahap.butuh_mk")) {
            if (! $this->adaHasil('2_pemetaan')) {
                return 'Hasil "'.config('rag.tahap.pemetaan.label').'" belum ada.';
            }
            if (! $mk || ! collect($this->daftarMk())->contains('mata_kuliah', $mk)) {
                return 'Pilih mata kuliah yang ada di hasil pemetaan.';
            }
        }
        $pra = self::PRASYARAT[$tahap];
        if ($pra && ! $this->adaHasil(self::namaHasil($pra, $mk))) {
            return 'Hasil "'.config("rag.tahap.$pra.label").'" belum ada'.($mk ? " untuk $mk" : '').'.';
        }

        return null;
    }

    // ------------------------------------------------------------
    // Validasi keselarasan (sama dengan pengecekan di rag_kurikulum.py)
    // ------------------------------------------------------------
    public static function cekKataKerja(string $kode, string $rumusan): array
    {
        return collect(self::KATA_TERLARANG)
            ->filter(fn ($k) => str_contains(mb_strtolower($rumusan), $k))
            ->map(fn ($k) => "$kode: memakai kata tidak terukur '$k'")
            ->values()->all();
    }

    public function validasiCpl(array $hasil): array
    {
        $cpl = $hasil['cpl'] ?? [];
        $p = collect($cpl)->flatMap(fn ($c) => self::cekKataKerja($c['kode'] ?? '?', $c['rumusan'] ?? ''))->all();
        $ranah = array_column($cpl, 'ranah');
        foreach (self::RANAH as $r) {
            if (! in_array($r, $ranah)) {
                $p[] = "Belum ada CPL ranah $r";
            }
        }

        return $p;
    }

    public function validasiPemetaan(array $hasil, ?array $cpl): array
    {
        $kodeCpl = array_column($cpl['cpl'] ?? [], 'kode');
        $p = [];
        $terpakai = [];
        foreach ($hasil['pemetaan'] ?? [] as $m) {
            foreach ($m['cpl_dibebankan'] ?? [] as $k) {
                $terpakai[$k] = true;
                if (! in_array($k, $kodeCpl)) {
                    $p[] = "{$m['mata_kuliah']}: kode $k tidak ada di daftar CPL";
                }
            }
        }
        foreach ($kodeCpl as $k) {
            if (! isset($terpakai[$k])) {
                $p[] = "$k belum dibebankan ke mata kuliah mana pun";
            }
        }

        return $p;
    }

    public function validasiCpmk(array $hasil, ?array $mk): array
    {
        $p = collect($hasil['cpmk'] ?? [])->flatMap(fn ($c) => self::cekKataKerja($c['kode'], $c['rumusan'] ?? ''))->all();
        if (! $mk) {
            return $p;
        }
        $dibebankan = $mk['cpl_dibebankan'] ?? [];
        $didukung = [];
        foreach ($hasil['cpmk'] ?? [] as $c) {
            foreach ($c['cpl_terkait'] ?? [] as $k) {
                $didukung[$k] = true;
                if (! in_array($k, $dibebankan)) {
                    $p[] = "{$c['kode']} merujuk $k yang tidak dibebankan ke MK ini";
                }
            }
        }
        foreach ($dibebankan as $k) {
            if (! isset($didukung[$k])) {
                $p[] = "$k dibebankan tapi tidak didukung CPMK mana pun";
            }
        }

        return $p;
    }

    public function validasiSubCpmk(array $hasil, ?array $cpmk): array
    {
        $sub = $hasil['sub_cpmk'] ?? [];
        $p = collect($sub)->flatMap(fn ($s) => self::cekKataKerja($s['kode'], $s['rumusan'] ?? ''))->all();
        if (! $cpmk) {
            return $p;
        }
        $kodeCpmk = array_column($cpmk['cpmk'] ?? [], 'kode');
        foreach ($sub as $s) {
            if (! in_array($s['cpmk_terkait'] ?? '', $kodeCpmk)) {
                $p[] = "{$s['kode']} merujuk {$s['cpmk_terkait']} yang tidak ada";
            }
        }
        $tercakup = array_column($sub, 'cpmk_terkait');
        foreach (array_diff($kodeCpmk, $tercakup) as $k) {
            $p[] = "$k belum dijabarkan ke Sub-CPMK";
        }

        return $p;
    }

    public function validasiRps(array $hasil, ?array $sub): array
    {
        $pertemuan = $hasil['pertemuan'] ?? [];
        $p = [];
        $total = array_sum(array_column($pertemuan, 'bobot_persen'));
        if (abs($total - 100) > 0.01) {
            $p[] = 'Total bobot '.round($total, 2).'%, seharusnya 100%';
        }
        $minggu = array_column($pertemuan, 'minggu');
        sort($minggu);
        if ($minggu !== range(1, 16)) {
            $p[] = 'Minggu tidak lengkap/berulang: '.implode(', ', $minggu);
        }
        if ($sub) {
            $dipakai = array_column($pertemuan, 'sub_cpmk');
            foreach (array_diff(array_column($sub['sub_cpmk'] ?? [], 'kode'), $dipakai) as $k) {
                $p[] = "$k tidak muncul di rencana mingguan";
            }
        }
        foreach ($pertemuan as $x) {
            if (in_array($x['minggu'], [8, 16]) && ! in_array($x['sub_cpmk'], ['UTS', 'UAS'])) {
                $p[] = "Minggu {$x['minggu']} seharusnya UTS/UAS";
            }
        }

        return $p;
    }
}
