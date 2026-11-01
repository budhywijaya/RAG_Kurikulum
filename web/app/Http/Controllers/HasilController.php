<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\Rag;
use App\Services\ReviewHasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class HasilController extends Controller
{
    public function cpl(Rag $rag)
    {
        $cpl = $rag->muat('1_cpl');

        return view('hasil.cpl', [
            'cpl' => $cpl,
            'review' => app(ReviewHasil::class)->status('1_cpl'),
            'peringatan' => $cpl ? $rag->validasiCpl($cpl) : [],
        ]);
    }

    public function pemetaan(Rag $rag)
    {
        $cpl = $rag->muat('1_cpl');
        $pemetaan = $rag->muat('2_pemetaan');

        return view('hasil.pemetaan', [
            'kodeCpl' => array_column($cpl['cpl'] ?? [], 'kode'),
            'cpl' => collect($cpl['cpl'] ?? [])->keyBy('kode'),
            'mk' => $rag->daftarMk(),
            'ada' => (bool) $pemetaan,
            'review' => app(ReviewHasil::class)->status('2_pemetaan'),
            'peringatan' => $pemetaan ? $rag->validasiPemetaan($pemetaan, $cpl) : [],
        ]);
    }

    public function mk(Request $request, Rag $rag, string $slug)
    {
        $mk = $rag->cariMk($slug);
        abort_unless($mk, 404, 'Mata kuliah tidak ada di hasil pemetaan.');

        $nama = $mk['mata_kuliah'];
        $cpmk = $rag->muat(Rag::namaHasil('cpmk', $nama));
        $sub = $rag->muat(Rag::namaHasil('subcpmk', $nama));
        $rps = $rag->muat(Rag::namaHasil('rps', $nama));

        $tab = $request->query('tab');
        if (! in_array($tab, ['cpmk', 'subcpmk', 'rps'])) {
            $tab = $rps ? 'rps' : ($sub ? 'subcpmk' : 'cpmk');
        }
        $request->session()->put('kurikulum_terakhir', ['slug' => $slug, 'tab' => $tab]);

        return view('hasil.mk', [
            'mk' => $mk,
            'tab' => $tab,
            'cpl' => collect($rag->muat('1_cpl')['cpl'] ?? [])->keyBy('kode'),
            'cpmk' => $cpmk,
            'sub' => $sub,
            'rps' => $rps,
            'review' => app(ReviewHasil::class)->status(Rag::namaHasil($tab, $nama)),
            'reviewTab' => collect(['cpmk', 'subcpmk', 'rps'])->mapWithKeys(fn ($t) => [$t => app(ReviewHasil::class)->status(Rag::namaHasil($t, $nama))])->all(),
            'peringatan' => [
                'cpmk' => $cpmk ? $rag->validasiCpmk($cpmk, $mk) : [],
                'subcpmk' => $sub ? $rag->validasiSubCpmk($sub, $cpmk) : [],
                'rps' => $rps ? $rag->validasiRps($rps, $sub) : [],
            ],
        ]);
    }

    public function edit(Rag $rag, string $nama)
    {
        $teks = $rag->teksHasil($nama);
        abort_if($teks === null, 404);

        return view('hasil.edit', [
            'nama' => $nama,
            'teks' => $teks,
            'kembali' => $this->urlKembali($rag, $nama),
        ]);
    }

    public function update(Request $request, Rag $rag, string $nama)
    {
        abort_unless($rag->adaHasil($nama), 404);
        $request->validate(['isi' => 'required|string']);
        if (Run::aktif()->where('dry_run', false)->exists()) {
            return back()->withInput()->withErrors(['isi' => 'Tunggu proses aktif selesai sebelum menyimpan revisi.']);
        }

        if ($error = $rag->simpanTeks($nama, $request->isi)) {
            return back()->withInput()->withErrors(['isi' => $error]);
        }

        return redirect($this->urlKembali($rag, $nama))
            ->with('sukses', "Revisi $nama.json tersimpan (versi lama disalin ke $nama.json.bak). Tahap berikutnya akan membaca versi ini.");
    }

    public function unduh(Rag $rag, string $nama)
    {
        $path = $rag->pathHasil($nama);
        abort_unless(File::exists($path), 404);

        return response()->download($path);
    }

    public function review(Request $request, Rag $rag, ReviewHasil $review, string $nama)
    {
        abort_unless($rag->adaHasil($nama), 404);
        $request->validate(['status' => 'required|in:revisi,direview,final', 'token' => 'required|string|size:64']);
        if (Run::aktif()->where('dry_run', false)->exists()) {
            return back()->withErrors(['review' => 'Tunggu proses aktif selesai sebelum menyetujui hasil.']);
        }
        if (! hash_equals($review->token($nama), $request->token)) {
            return back()->withErrors(['review' => 'Isi atau sumber berubah sejak halaman dibuka. Muat ulang dan periksa versi terbaru.']);
        }
        if ($request->status === 'final' && ($peringatan = $review->peringatan($nama))) {
            return back()->withErrors(['review' => 'Belum bisa final: '.implode(' ', $peringatan)]);
        }
        $review->tandai($nama, $request->status);

        return redirect($this->urlKembali($rag, $nama))->with('sukses', 'Status review disimpan.');
    }

    public function perubahan(Rag $rag, ReviewHasil $review, string $nama)
    {
        abort_unless($rag->adaHasil($nama), 404);

        return view('hasil.perubahan', [
            'nama' => $nama, 'perubahan' => $review->perubahan($nama),
            'kembali' => $this->urlKembali($rag, $nama),
        ]);
    }

    private function urlKembali(Rag $rag, string $nama): string
    {
        if ($nama === '1_cpl') {
            return route('hasil.cpl');
        }
        if ($nama === '2_pemetaan') {
            return route('hasil.pemetaan');
        }
        // 3_cpmk_<slug>, 4_subcpmk_<slug>, 5_rps_<slug>
        $bagian = explode('_', $nama, 3);
        if (count($bagian) === 3 && $rag->cariMk($bagian[2])) {
            return route('hasil.mk', ['slug' => $bagian[2], 'tab' => $bagian[1]]);
        }

        return route('dashboard');
    }
}
