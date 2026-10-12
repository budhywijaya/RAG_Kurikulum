<?php

namespace App\Http\Controllers;

use App\Services\PemakaianToken;
use App\Services\Pengaturan;

class TokenController extends Controller
{
    public function __invoke(PemakaianToken $token, Pengaturan $pengaturan)
    {
        $perHari = $token->perHari(14);
        $puncak = max(array_column($perHari, 'total') ?: [0]);
        $minggu = $token->semua()->filter(fn ($r) => $r['waktu_c']->gte(now()->startOfDay()->subDays(6)));

        return view('token', [
            'ada' => $token->semua()->isNotEmpty(),
            'tile' => [
                ['label' => 'Hari ini', 'rekam' => $token->dalamPeriode('harian')],
                ['label' => '7 hari terakhir', 'rekam' => $minggu],
                ['label' => 'Bulan ini', 'rekam' => $token->dalamPeriode('bulanan')],
                ['label' => 'Total tercatat', 'rekam' => $token->semua()],
            ],
            'bar' => $token->bar(),
            'perHari' => $perHari,
            'skalaMaks' => self::skalaBulat($puncak),
            'perTahap' => $token->perTahap(),
            'perModel' => $token->perModel(),
            'terbaru' => $token->terbaru(40),
            'penyedia' => Pengaturan::PENYEDIA,
            'path' => $token->path(),
        ]);
    }

    /** Batas atas sumbu yang bulat (1, 2, 2,5, atau 5 × 10^n) agar garis bantu jatuh di angka rapi. */
    private static function skalaBulat(int $nilai): int
    {
        if ($nilai <= 0) {
            return 1000;
        }
        $pangkat = 10 ** floor(log10($nilai));
        foreach ([1, 2, 2.5, 5, 10] as $k) {
            if ($nilai <= $k * $pangkat) {
                return (int) ($k * $pangkat);
            }
        }

        return (int) (10 * $pangkat);
    }
}
