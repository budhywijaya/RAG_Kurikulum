<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\Rag;
use App\Services\Sandbox;

class UjiCobaController extends Controller
{
    public function index(Rag $asli, Sandbox $sandbox)
    {
        // Sebelum uji coba pertama, salinan belum ada; ia akan dibuat dari data asli,
        // jadi ketersediaan tahap dihitung dari data asli.
        $rag = $sandbox->ada() ? $sandbox->rag() : $asli;
        $index = $rag->statusIndex();
        $mk = $rag->daftarMk();
        $adaCpl = $rag->adaHasil('1_cpl');

        // alasan sebuah tahap belum bisa diuji (null = bisa); tahap 3-5 cukup satu MK yang siap
        $label = fn ($t) => '"'.config("rag.tahap.$t.label").'"';
        $alasan = [
            'index' => null,
            'cpl' => null,
            'pemetaan' => $adaCpl ? null : 'butuh hasil '.$label('cpl'),
            'cpmk' => $mk ? null : 'butuh hasil '.$label('pemetaan'),
            'subcpmk' => collect($mk)->contains('ada_cpmk', true) ? null : 'butuh CPMK minimal satu mata kuliah',
            'rps' => collect($mk)->contains('ada_subcpmk', true) ? null : 'butuh Sub-CPMK minimal satu mata kuliah',
        ];
        if (! $index['ada']) {
            foreach (['cpl', 'pemetaan', 'cpmk', 'subcpmk', 'rps'] as $t) {
                $alasan[$t] ??= 'butuh index';
            }
        }

        return view('uji-coba', [
            'sandboxAda' => $sandbox->ada(),
            'dibuat' => $sandbox->dibuat(),
            'index' => $index,
            'adaCpl' => $adaCpl,
            'mk' => $mk,
            'alasan' => $alasan,
            'runs' => Run::where('dry_run', true)->latest()->take(10)->get(),
        ]);
    }

    public function reset(Sandbox $sandbox)
    {
        if (Run::aktif()->where('dry_run', true)->exists()) {
            return back()->withErrors(['reset' => 'Masih ada uji coba yang berjalan. Tunggu sampai selesai.']);
        }
        $sandbox->buat();

        return back()->with('sukses', 'Salinan uji coba dibuat ulang dari data asli.');
    }
}
