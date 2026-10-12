<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\Pengaturan;
use App\Services\Rag;

class DashboardController extends Controller
{
    public function __invoke(Rag $rag, Pengaturan $pengaturan)
    {
        $cpl = $rag->muat('1_cpl');
        $pemetaan = $rag->muat('2_pemetaan');

        return view('dashboard', [
            'skripAda' => $rag->skripAda(),
            'adaKey' => $pengaturan->adaKeyLlm(),
            'index' => $rag->statusIndex(),
            'jumlahAcuan' => count($rag->daftarDokumen('acuan')),
            'jumlahRag' => count($rag->daftarDokumen('rps_lama')),
            'cpl' => $cpl,
            'pemetaan' => $pemetaan,
            'peringatanCpl' => $cpl ? $rag->validasiCpl($cpl) : [],
            'peringatanPemetaan' => $pemetaan ? $rag->validasiPemetaan($pemetaan, $cpl) : [],
            'mk' => $rag->daftarMk(),
            'runTerakhir' => Run::latest()->take(5)->get(),
        ]);
    }
}
