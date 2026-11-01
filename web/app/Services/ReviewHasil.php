<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/** Persetujuan melekat pada isi dokumen, bukan hanya keberadaan berkas. */
class ReviewHasil
{
    public const LABEL = [
        'belum' => 'Belum dibuat', 'draf' => 'Draf / belum direview',
        'revisi' => 'Perlu revisi', 'direview' => 'Sudah direview', 'final' => 'Final',
        'usang' => 'Sumber berubah — perlu review ulang',
    ];

    public function __construct(private Rag $rag) {}

    private function path(string $nama): string
    {
        $this->rag->pathHasil($nama);

        return $this->rag->base("output/review/$nama.json");
    }

    private function catatan(string $nama): ?array
    {
        $path = $this->path($nama);

        return File::exists($path) ? json_decode(File::get($path), true) : null;
    }

    public function token(string $nama): string
    {
        return hash('sha256', json_encode($this->potret($nama), JSON_UNESCAPED_UNICODE));
    }

    private function potret(string $nama): array
    {
        $this->rag->pathHasil($nama);
        $bagian = explode('_', $nama, 3);
        $tahap = (int) $bagian[0];
        $sumber = [];
        if ($tahap > 1) {
            $sumber['1_cpl'] = $this->rag->muat('1_cpl');
        }
        if ($tahap > 2) {
            $sumber['2_pemetaan'] = $this->rag->muat('2_pemetaan');
        }
        if ($tahap > 3 && isset($bagian[2])) {
            $sumber['3_cpmk_'.$bagian[2]] = $this->rag->muat('3_cpmk_'.$bagian[2]);
        }
        if ($tahap > 4 && isset($bagian[2])) {
            $sumber['4_subcpmk_'.$bagian[2]] = $this->rag->muat('4_subcpmk_'.$bagian[2]);
        }

        return ['hasil' => $this->rag->muat($nama), 'sumber' => $sumber];
    }

    public function status(string $nama): array
    {
        $catatan = $this->catatan($nama);
        $token = $this->token($nama);
        $potret = $this->potret($nama);
        $status = ! $this->rag->adaHasil($nama) ? 'belum' : ($catatan['status'] ?? 'draf');
        if ($status !== 'belum' && $catatan) {
            if (($catatan['sumber'] ?? []) !== $potret['sumber']) {
                $status = 'usang';
            } elseif ($catatan['hasil'] !== $potret['hasil']) {
                $status = 'revisi';
            }
        }

        return ['status' => $status, 'label' => self::LABEL[$status], 'token' => $token, 'waktu' => $catatan['waktu'] ?? null];
    }

    public function tandai(string $nama, string $status): void
    {
        if (! in_array($status, ['revisi', 'direview', 'final'])) {
            throw new InvalidArgumentException('Status review tidak valid.');
        }
        $this->simpan($nama, $status);
    }

    private function simpan(string $nama, string $status): void
    {
        $path = $this->path($nama);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, json_encode([
            'status' => $status, 'token' => $this->token($nama),
            'waktu' => in_array($status, ['direview', 'final', 'revisi']) ? now()->toIso8601String() : null,
        ] + $this->potret($nama), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /** Catat basis hasil lama sebelum jalur web/job menimpa salah satu sumbernya. */
    public function sebelumPerubahan(): void
    {
        foreach (File::glob($this->rag->base('output/[1-5]_*.json')) as $path) {
            $nama = pathinfo($path, PATHINFO_FILENAME);
            if (! $this->catatan($nama)) {
                $this->simpan($nama, 'draf');
            }
        }
    }

    public function catatDraf(string $nama): void
    {
        $this->simpan($nama, 'draf');
    }

    public function perubahan(string $nama): array
    {
        $catatan = $this->catatan($nama);
        if (! $catatan) {
            return [];
        }
        $sekarang = $this->potret($nama);
        $dulu = [$nama => $catatan['hasil']] + ($catatan['sumber'] ?? []);
        $baru = [$nama => $sekarang['hasil']] + $sekarang['sumber'];
        $perubahan = [];
        foreach ($baru as $berkas => $data) {
            if (($dulu[$berkas] ?? null) !== $data) {
                $perubahan[] = ['nama' => $berkas, 'sebelum' => $dulu[$berkas] ?? null, 'sesudah' => $data];
            }
        }

        return $perubahan;
    }

    public function peringatan(string $nama): array
    {
        $hasil = $this->rag->muat($nama);
        $bagian = explode('_', $nama, 3);
        $kunci = [1 => 'cpl', 2 => 'pemetaan', 3 => 'cpmk', 4 => 'sub_cpmk', 5 => 'pertemuan'][(int) $bagian[0]];
        if (empty($hasil[$kunci]) || ! is_array($hasil[$kunci])) {
            return ['Hasil belum berisi data yang dapat direview.'];
        }
        if (in_array(null, $this->potret($nama)['sumber'], true)) {
            return ['Selesaikan hasil tahap sumber sebelum menetapkan final.'];
        }
        try {
            return match ((int) $bagian[0]) {
                1 => $this->rag->validasiCpl($hasil),
                2 => $this->rag->validasiPemetaan($hasil, $this->rag->muat('1_cpl')),
                3 => $this->rag->validasiCpmk($hasil, $this->rag->cariMk($bagian[2])),
                4 => $this->rag->validasiSubCpmk($hasil, $this->rag->muat('3_cpmk_'.$bagian[2])),
                5 => $this->rag->validasiRps($hasil, $this->rag->muat('4_subcpmk_'.$bagian[2])),
            };
        } catch (\Throwable) {
            return ['Struktur hasil perlu diperbaiki sebelum ditetapkan final.'];
        }
    }
}
