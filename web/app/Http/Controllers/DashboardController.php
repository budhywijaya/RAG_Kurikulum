<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\Pengaturan;
use App\Services\Rag;
use App\Services\ReviewHasil;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Rag $rag, Pengaturan $pengaturan, ReviewHasil $review)
    {
        $cpl = $rag->muat('1_cpl');
        $pemetaan = $rag->muat('2_pemetaan');
        $mk = $rag->daftarMk();
        $reviewProdi = ['cpl' => $review->status('1_cpl'), 'pemetaan' => $review->status('2_pemetaan')];
        $statusSemua = array_column($reviewProdi, 'status');
        foreach ($mk as &$m) {
            foreach (['cpmk', 'subcpmk', 'rps'] as $tahap) {
                $m['review'][$tahap] = $review->status(Rag::namaHasil($tahap, $m['mata_kuliah']));
                $statusSemua[] = $m['review'][$tahap]['status'];
            }
        }
        unset($m);
        $kemajuan = [
            'cpmk' => collect($mk)->where('ada_cpmk', true)->count(),
            'subcpmk' => collect($mk)->where('ada_subcpmk', true)->count(),
            'rps' => collect($mk)->where('ada_rps', true)->count(),
            'total' => count($statusSemua),
            'tersedia' => count(array_filter($statusSemua, fn ($s) => $s !== 'belum')),
            'direview' => count(array_filter($statusSemua, fn ($s) => in_array($s, ['direview', 'final']))),
            'final' => count(array_filter($statusSemua, fn ($s) => $s === 'final')),
            'perlu_review' => count(array_filter($statusSemua, fn ($s) => in_array($s, ['draf', 'revisi', 'usang']))),
        ];
        $semesterMk = collect($mk)->pluck('semester')->unique()->sort()->values()->all();
        $statusMk = [
            '' => 'Semua status', 'belum' => 'Belum dibuat', 'sebagian' => 'Sebagian tersedia', 'rps' => 'RPS tersedia',
            'review' => 'Ada hasil perlu review', 'direview' => 'Ada hasil direview', 'final' => 'Ada hasil final', 'usang' => 'Sumber berubah',
        ];
        $request->validate([
            'q' => 'nullable|string|max:120',
            'semester' => ['nullable', 'integer', Rule::in($semesterMk)],
            'status' => ['nullable', Rule::in(array_keys($statusMk))],
            'belum_selesai' => 'sometimes|boolean',
            'ringkas' => 'sometimes|boolean',
            'lanjut_mk' => ['nullable', 'string', Rule::in(array_column($mk, 'slug'))],
        ]);
        $pencarian = trim((string) $request->query('q', ''));
        $semester = (string) $request->query('semester', '');
        $status = (string) $request->query('status', '');
        $belumSelesai = $request->boolean('belum_selesai');
        $ringkas = $request->boolean('ringkas', true);
        if ($pilihan = $request->query('lanjut_mk')) {
            $request->session()->put('kurikulum_terakhir', ['slug' => $pilihan, 'tab' => 'cpmk']);
        }
        $terakhir = $request->session()->get('kurikulum_terakhir');
        $lanjutan = null;
        if (! $terakhir) {
            $runMk = Run::where('dry_run', false)->where('status', 'selesai')->whereNotNull('mk')->latest()->first();
            if ($runMk && in_array($runMk->tahap, ['cpmk', 'subcpmk', 'rps'])) {
                $terakhir = ['slug' => Rag::slug($runMk->mk), 'tab' => $runMk->tahap];
            }
        }
        if ($terakhir && $m = collect($mk)->firstWhere('slug', $terakhir['slug'])) {
            $lanjutan = ['slug' => $m['slug'], 'nama' => $m['mata_kuliah'], 'url' => route('hasil.mk', [$m['slug'], 'tab' => $terakhir['tab']])];
        }
        $mkTerfilter = array_values(array_filter($mk, function ($m) use ($pencarian, $semester, $status, $belumSelesai) {
            $adaHasil = $m['ada_cpmk'] || $m['ada_subcpmk'] || $m['ada_rps'];
            $lengkap = $m['ada_cpmk'] && $m['ada_subcpmk'] && $m['ada_rps'];

            return ($pencarian === '' || mb_stripos($m['mata_kuliah'].' '.($m['kode'] ?? ''), $pencarian) !== false)
                && ($semester === '' || (string) $m['semester'] === $semester)
                && (! $belumSelesai || ! $lengkap)
                && match ($status) {
                    'belum' => ! $adaHasil,
                    'sebagian' => $adaHasil && ! $lengkap,
                    'rps' => $m['ada_rps'],
                    'review' => count(array_intersect(array_column($m['review'], 'status'), ['draf', 'revisi', 'usang'])) > 0,
                    'direview' => count(array_intersect(array_column($m['review'], 'status'), ['direview', 'final'])) > 0,
                    'final' => in_array('final', array_column($m['review'], 'status')),
                    'usang' => in_array('usang', array_column($m['review'], 'status')),
                    default => true,
                };
        }));

        return view('dashboard', [
            'skripAda' => $rag->skripAda(),
            'adaKey' => $pengaturan->adaKeyLlm(),
            'index' => $rag->statusIndex(),
            'jumlahAcuan' => count($rag->daftarDokumen('landasan_kurikulum')),
            'jumlahRag' => count($rag->daftarDokumen('referensi_pendukung')),
            'cpl' => $cpl,
            'pemetaan' => $pemetaan,
            'peringatanCpl' => $cpl ? $rag->validasiCpl($cpl) : [],
            'peringatanPemetaan' => $pemetaan ? $rag->validasiPemetaan($pemetaan, $cpl) : [],
            'mk' => $mk,
            'kemajuan' => $kemajuan,
            'reviewProdi' => $reviewProdi,
            'lanjutan' => $lanjutan,
            'mkTerfilter' => $mkTerfilter,
            'pencarian' => $pencarian,
            'semesterMk' => $semesterMk,
            'statusMk' => $statusMk,
            'semester' => $semester,
            'status' => $status,
            'belumSelesai' => $belumSelesai,
            'ringkas' => $ringkas,
            'runTerakhir' => Run::latest()->take(5)->get(),
        ]);
    }
}
