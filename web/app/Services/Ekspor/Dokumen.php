<?php

namespace App\Services\Ekspor;

use App\Services\Pengaturan;
use App\Services\Rag;

/**
 * Menyusun isi dokumen ekspor dari hasil tiap tahap sebagai struktur netral, yang kemudian
 * dirender ke Word (PenulisWord) maupun PDF (view ekspor.pdf). Dengan begitu kedua format selalu sama isinya.
 *
 * Bentuk struktur:
 *   ['judul', 'subjudul', 'kop', 'tanggal', 'orientasi' => portrait|landscape, 'nama_berkas', 'isi' => [blok...]]
 * Blok:
 *   ['tipe' => 'judul', 'teks', 'level' => 1|2|3]
 *   ['tipe' => 'paragraf', 'teks']
 *   ['tipe' => 'info', 'baris' => [[label, nilai], ...]]
 *   ['tipe' => 'tabel', 'kolom' => [[judul, bobot lebar, 'kiri'|'tengah'], ...], 'baris' => [[sel, ...], ...], 'sorot' => [indeks baris]]
 *        sel berupa string, atau array string (ditampilkan sebagai butir)
 *   ['tipe' => 'daftar', 'item' => [...], 'bernomor' => bool]
 *   ['tipe' => 'ttd', 'jabatan' => [...]]
 *   ['tipe' => 'halaman_baru']
 *
 * Kolom "alasan" dan "catatan_revisi" dari LLM sengaja tidak ikut diekspor karena dokumen ini untuk dokumen resmi.
 */
class Dokumen
{
    public function __construct(private Rag $rag, private Pengaturan $pengaturan)
    {
    }

    /** Struktur dokumen untuk nama hasil (1_cpl, 2_pemetaan, 3_cpmk_<mk>, ...) atau "kurikulum". */
    public function buat(string $nama): ?array
    {
        if ($nama === 'kurikulum') {
            return $this->kurikulum();
        }
        if ($nama === '1_cpl') {
            return $this->cpl();
        }
        if ($nama === '2_pemetaan') {
            return $this->pemetaan();
        }
        if (! preg_match('/^([345])_(cpmk|subcpmk|rps)_([a-z0-9_]+)$/', $nama, $m) || ! ($mk = $this->rag->cariMk($m[3]))) {
            return null;
        }

        return match ($m[2]) {
            'cpmk' => $this->cpmk($mk),
            'subcpmk' => $this->subcpmk($mk),
            'rps' => $this->rps($mk),
        };
    }

    // ------------------------------------------------------------
    // Dokumen
    // ------------------------------------------------------------
    public function cpl(): ?array
    {
        $cpl = $this->rag->muat('1_cpl');
        if (! $cpl) {
            return null;
        }

        return $this->kerangka('Capaian Pembelajaran Lulusan (CPL)', null, 'portrait', 'CPL', $this->blokCpl($cpl, 2));
    }

    public function pemetaan(): ?array
    {
        if (! $this->rag->muat('2_pemetaan')) {
            return null;
        }

        return $this->kerangka('Matriks CPL terhadap Mata Kuliah', null, 'landscape', 'Pemetaan_CPL_MK', $this->blokPemetaan(2));
    }

    public function cpmk(array $mk): ?array
    {
        $cpmk = $this->muatMk('cpmk', $mk);
        if (! $cpmk) {
            return null;
        }
        $isi = array_merge(
            [$this->blokIdentitas($mk)],
            $this->blokCplDibebankan($mk, 2),
            [$this->judul('Capaian Pembelajaran Mata Kuliah (CPMK)', 2), $this->tabelCpmk($cpmk)],
        );

        return $this->kerangka('Capaian Pembelajaran Mata Kuliah', $mk['mata_kuliah'], 'portrait', 'CPMK_'.$mk['mata_kuliah'], $isi);
    }

    public function subcpmk(array $mk): ?array
    {
        $sub = $this->muatMk('subcpmk', $mk);
        if (! $sub) {
            return null;
        }
        $cpmk = $this->muatMk('cpmk', $mk);
        $isi = [$this->blokIdentitas($mk)];
        if ($cpmk) {
            $isi[] = $this->judul('Capaian Pembelajaran Mata Kuliah (CPMK)', 2);
            $isi[] = $this->tabelCpmk($cpmk);
        }
        $isi[] = $this->judul('Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)', 2);
        $isi[] = $this->tabelSubCpmk($sub);

        return $this->kerangka('Sub-CPMK', $mk['mata_kuliah'], 'landscape', 'SubCPMK_'.$mk['mata_kuliah'], $isi);
    }

    public function rps(array $mk): ?array
    {
        if (! $this->muatMk('rps', $mk)) {
            return null;
        }

        return $this->kerangka('Rencana Pembelajaran Semester', $mk['mata_kuliah'], 'landscape', 'RPS_'.$mk['mata_kuliah'], $this->blokRps($mk, 2));
    }

    /** Gabungan: CPL, matriks, lalu RPS (atau CPMK/Sub-CPMK jika RPS belum ada) tiap mata kuliah. */
    public function kurikulum(): ?array
    {
        $cpl = $this->rag->muat('1_cpl');
        if (! $cpl) {
            return null;
        }
        $isi = array_merge([$this->judul('1. Capaian Pembelajaran Lulusan (CPL)', 1)], $this->blokCpl($cpl, 2));

        if ($this->rag->muat('2_pemetaan')) {
            $isi[] = ['tipe' => 'halaman_baru'];
            $isi[] = $this->judul('2. Matriks CPL terhadap Mata Kuliah', 1);
            $isi = array_merge($isi, $this->blokPemetaan(2));
        }

        $mkAda = array_values(array_filter($this->rag->daftarMk(), fn ($m) => $m['ada_cpmk']));
        if ($mkAda) {
            $isi[] = ['tipe' => 'halaman_baru'];
            $isi[] = $this->judul('3. Rencana Pembelajaran Mata Kuliah', 1);
            foreach ($mkAda as $i => $mk) {
                if ($i > 0) {
                    $isi[] = ['tipe' => 'halaman_baru'];
                }
                $isi[] = $this->judul('3.'.($i + 1).' '.$mk['mata_kuliah'], 2);
                $isi = array_merge($isi, $mk['ada_rps'] ? $this->blokRps($mk, 3) : $this->blokCpmkSub($mk, 3));
            }
        }

        return $this->kerangka('Dokumen Kurikulum', 'CPL, Pemetaan, dan Rencana Pembelajaran', 'landscape', 'Dokumen_Kurikulum', $isi);
    }

    // ------------------------------------------------------------
    // Blok penyusun
    // ------------------------------------------------------------
    private function blokCpl(array $cpl, int $level): array
    {
        $isi = [];
        $semua = $cpl['cpl'] ?? [];
        $ranahLain = array_diff(array_unique(array_column($semua, 'ranah')), Rag::RANAH);
        foreach (array_merge(Rag::RANAH, $ranahLain) as $ranah) {
            $daftar = array_values(array_filter($semua, fn ($c) => ($c['ranah'] ?? '') === $ranah));
            if (! $daftar) {
                continue;
            }
            $isi[] = $this->judul('Ranah '.$ranah, $level);
            $isi[] = $this->tabel(
                [['Kode', 12, 'tengah'], ['Rumusan CPL', 70], ['Profil lulusan', 18, 'tengah']],
                array_map(fn ($c) => [$c['kode'] ?? '', $c['rumusan'] ?? '', implode(', ', $c['profil_lulusan'] ?? [])], $daftar),
            );
        }

        return $isi;
    }

    private function blokPemetaan(int $level): array
    {
        $cpl = $this->rag->muat('1_cpl')['cpl'] ?? [];
        $kode = array_column($cpl, 'kode');
        $mk = $this->rag->daftarMk();

        $kolom = array_merge(
            [['Mata kuliah', 26], ['Smt', 5, 'tengah'], ['SKS', 5, 'tengah']],
            array_map(fn ($k) => [$k, 54 / max(count($kode), 1), 'tengah'], $kode),
            [['BK', 10, 'tengah']],
        );
        $baris = array_map(fn ($m) => array_merge(
            [$m['mata_kuliah'], (string) ($m['semester'] ?? ''), (string) ($m['sks'] ?? '')],
            array_map(fn ($k) => in_array($k, $m['cpl_dibebankan'] ?? []) ? '✓' : '', $kode),
            [implode(', ', $m['bahan_kajian'] ?? [])],
        ), $mk);
        $baris[] = array_merge(
            ['Jumlah ('.count($mk).' MK)', '', (string) array_sum(array_column($mk, 'sks'))],
            array_map(fn ($k) => (string) count(array_filter($mk, fn ($m) => in_array($k, $m['cpl_dibebankan'] ?? []))), $kode),
            [''],
        );

        return [
            $this->tabel($kolom, $baris, [count($baris) - 1]),
            $this->judul('Keterangan CPL', $level),
            $this->tabel(
                [['Kode', 12, 'tengah'], ['Ranah', 18], ['Rumusan', 70]],
                array_map(fn ($c) => [$c['kode'] ?? '', $c['ranah'] ?? '', $c['rumusan'] ?? ''], $cpl),
            ),
        ];
    }

    private function blokCplDibebankan(array $mk, int $level): array
    {
        $cpl = collect($this->rag->muat('1_cpl')['cpl'] ?? [])->keyBy('kode');

        return [
            $this->judul('CPL yang Dibebankan pada Mata Kuliah', $level),
            $this->tabel(
                [['Kode', 12, 'tengah'], ['Rumusan CPL', 88]],
                array_map(fn ($k) => [$k, $cpl[$k]['rumusan'] ?? '(tidak ditemukan di daftar CPL)'], $mk['cpl_dibebankan'] ?? []),
            ),
        ];
    }

    /** Untuk dokumen gabungan: MK yang belum punya RPS. */
    private function blokCpmkSub(array $mk, int $level): array
    {
        $isi = array_merge([$this->blokIdentitas($mk)], $this->blokCplDibebankan($mk, $level));
        if ($cpmk = $this->muatMk('cpmk', $mk)) {
            $isi[] = $this->judul('CPMK', $level);
            $isi[] = $this->tabelCpmk($cpmk);
        }
        if ($sub = $this->muatMk('subcpmk', $mk)) {
            $isi[] = $this->judul('Sub-CPMK', $level);
            $isi[] = $this->tabelSubCpmk($sub);
        }
        $isi[] = ['tipe' => 'paragraf', 'teks' => 'RPS mata kuliah ini belum disusun.'];

        return $isi;
    }

    private function blokRps(array $mk, int $level): array
    {
        $rps = $this->muatMk('rps', $mk);
        $cpmk = $this->muatMk('cpmk', $mk);
        $sub = $this->muatMk('subcpmk', $mk);
        $pertemuan = collect($rps['pertemuan'] ?? [])->sortBy('minggu')->values()->all();

        $isi = [
            $this->blokIdentitas($mk, $rps),
            ['tipe' => 'ttd', 'jabatan' => ['Dosen Pengembang RPS', 'Koordinator Rumpun Mata Kuliah', 'Ketua Program Studi']],
        ];
        $isi = array_merge($isi, $this->blokCplDibebankan($mk, $level));
        if ($cpmk) {
            $isi[] = $this->judul('Capaian Pembelajaran Mata Kuliah (CPMK)', $level);
            $isi[] = $this->tabelCpmk($cpmk);
        }
        if ($sub) {
            $isi[] = $this->judul('Kemampuan Akhir Tiap Tahapan Belajar (Sub-CPMK)', $level);
            $isi[] = $this->tabelSubCpmk($sub);
        }
        $isi[] = $this->judul('Deskripsi Singkat Mata Kuliah', $level);
        $isi[] = ['tipe' => 'paragraf', 'teks' => $rps['deskripsi'] ?? '-'];

        $isi[] = $this->judul('Rencana Pembelajaran Mingguan', $level);
        $isi[] = $this->tabel(
            [['Mg', 4, 'tengah'], ['Sub-CPMK', 9, 'tengah'], ['Materi', 23], ['Metode pembelajaran', 16],
                ['Pengalaman belajar', 22], ['Bentuk penilaian', 18], ['Bobot (%)', 8, 'tengah']],
            array_map(fn ($p) => [
                (string) ($p['minggu'] ?? ''), $p['sub_cpmk'] ?? '', $p['materi'] ?? '', $p['metode_pembelajaran'] ?? '',
                $p['pengalaman_belajar'] ?? '', $p['bentuk_penilaian'] ?? '', self::angka($p['bobot_persen'] ?? 0),
            ], $pertemuan),
            array_keys(array_filter($pertemuan, fn ($p) => in_array($p['sub_cpmk'] ?? '', ['UTS', 'UAS']))),
        );

        if ($rekap = $this->rekapBobot($pertemuan, $sub, $cpmk)) {
            $isi[] = $this->judul('Rekapitulasi Bobot Penilaian per CPMK', $level);
            $isi[] = $rekap;
        }

        $isi[] = $this->judul('Referensi', $level);
        $isi[] = ['tipe' => 'daftar', 'item' => $rps['referensi'] ?? [], 'bernomor' => true];

        return $isi;
    }

    /** Bobot tiap CPMK = jumlah bobot pertemuan yang Sub-CPMK-nya menginduk ke CPMK tersebut. */
    private function rekapBobot(array $pertemuan, ?array $sub, ?array $cpmk): ?array
    {
        if (! $sub || ! $cpmk) {
            return null;
        }
        $induk = array_column($sub['sub_cpmk'] ?? [], 'cpmk_terkait', 'kode');
        $bobot = [];
        $ujian = 0;
        $takDikenal = [];
        foreach ($pertemuan as $p) {
            $kode = $p['sub_cpmk'] ?? '';
            $nilai = $p['bobot_persen'] ?? 0;
            if (in_array($kode, ['UTS', 'UAS'])) {
                $ujian += $nilai;
            } elseif ($k = $induk[$kode] ?? null) {
                $bobot[$k] = ($bobot[$k] ?? 0) + $nilai;
            } else {
                $takDikenal[$kode] = ($takDikenal[$kode] ?? 0) + $nilai;
            }
        }
        $baris = array_map(fn ($c) => [$c['kode'], $c['rumusan'] ?? '', self::angka($bobot[$c['kode']] ?? 0)], $cpmk['cpmk'] ?? []);
        if ($ujian > 0) {
            $baris[] = ['UTS/UAS', 'Ujian tengah dan akhir semester (lintas CPMK)', self::angka($ujian)];
        }
        if ($takDikenal) {
            $baris[] = ['–', 'Tidak terpetakan ke CPMK (kode Sub-CPMK tidak ada di daftar: '.implode(', ', array_keys($takDikenal)).')',
                self::angka(array_sum($takDikenal))];
        }
        $baris[] = ['Total', '', self::angka(array_sum(array_column($pertemuan, 'bobot_persen')))];

        return $this->tabel([['CPMK', 12, 'tengah'], ['Rumusan', 76], ['Bobot (%)', 12, 'tengah']], $baris, [count($baris) - 1]);
    }

    private function blokIdentitas(array $mk, ?array $rps = null): array
    {
        $baris = [
            ['Mata kuliah', $mk['mata_kuliah']],
            ['Bobot', ($rps['sks'] ?? $mk['sks'] ?? '-').' SKS'],
            ['Semester', (string) ($rps['semester'] ?? $mk['semester'] ?? '-')],
            ['Bahan kajian', implode(', ', $mk['bahan_kajian'] ?? []) ?: '-'],
            ['CPL dibebankan', implode(', ', $mk['cpl_dibebankan'] ?? []) ?: '-'],
        ];
        if ($prodi = $this->pengaturan->semua()['nama_prodi'] ?? '') {
            array_unshift($baris, ['Program studi', $prodi]);
        }

        return ['tipe' => 'info', 'baris' => $baris];
    }

    private function tabelCpmk(array $cpmk): array
    {
        return $this->tabel(
            [['Kode', 11, 'tengah'], ['Rumusan CPMK', 63], ['CPL', 14, 'tengah'], ['Level Bloom', 12, 'tengah']],
            array_map(fn ($c) => [
                $c['kode'] ?? '', $c['rumusan'] ?? '', implode(', ', $c['cpl_terkait'] ?? []), $c['level_bloom'] ?? '',
            ], $cpmk['cpmk'] ?? []),
        );
    }

    private function tabelSubCpmk(array $sub): array
    {
        return $this->tabel(
            [['Kode', 11, 'tengah'], ['Rumusan Sub-CPMK', 41], ['CPMK', 9, 'tengah'], ['Bloom', 7, 'tengah'], ['Indikator penilaian', 32]],
            array_map(fn ($s) => [
                $s['kode'] ?? '', $s['rumusan'] ?? '', $s['cpmk_terkait'] ?? '', $s['level_bloom'] ?? '', array_values($s['indikator'] ?? []),
            ], $sub['sub_cpmk'] ?? []),
        );
    }

    // ------------------------------------------------------------
    // Utilitas
    // ------------------------------------------------------------
    private function kerangka(string $judul, ?string $subjudul, string $orientasi, string $namaBerkas, array $isi): array
    {
        $s = $this->pengaturan->semua();
        $kop = implode(' — ', array_filter([$s['nama_prodi'] ?? '', $s['nama_institusi'] ?? '']));

        return [
            'judul' => $judul,
            'subjudul' => $subjudul,
            'kop' => $kop !== '' ? mb_strtoupper($kop) : null,
            'tanggal' => now()->locale('id')->translatedFormat('j F Y'),
            'orientasi' => $orientasi,
            'nama_berkas' => trim(preg_replace('/[^A-Za-z0-9]+/', '_', $namaBerkas), '_'),
            'isi' => $isi,
        ];
    }

    private function muatMk(string $tahap, array $mk): ?array
    {
        return $this->rag->muat(Rag::namaHasil($tahap, $mk['mata_kuliah']));
    }

    private function judul(string $teks, int $level): array
    {
        return ['tipe' => 'judul', 'teks' => $teks, 'level' => min($level, 3)];
    }

    private function tabel(array $kolom, array $baris, array $sorot = []): array
    {
        return ['tipe' => 'tabel', 'kolom' => $kolom, 'baris' => $baris, 'sorot' => $sorot];
    }

    public static function angka(float|int|string $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }
}
