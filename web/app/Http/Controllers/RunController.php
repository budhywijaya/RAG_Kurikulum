<?php

namespace App\Http\Controllers;

use App\Jobs\JalankanTahap;
use App\Models\Run;
use App\Services\PemakaianToken;
use App\Services\Pengaturan;
use App\Services\Rag;
use App\Services\Sandbox;
use Illuminate\Http\Request;

class RunController extends Controller
{
    public function index()
    {
        return view('runs.index', ['runs' => Run::latest()->paginate(20)]);
    }

    public function store(Request $request, Rag $rag, Pengaturan $pengaturan, Sandbox $sandbox)
    {
        $data = $request->validate([
            'tahap' => 'required|in:'.implode(',', array_keys(config('rag.tahap'))),
            'mk' => 'nullable|string|max:200',
            'berkas' => 'nullable|string|max:255',
            'halaman' => ['nullable', 'string', 'max:500', 'regex:/^[\d\s,\-]*$/'],
            'dry_run' => 'nullable|boolean',
        ], ['halaman.regex' => 'Format halaman hanya boleh angka, koma, dan tanda hubung, contoh: 20-35, 39.']);
        $tahap = $data['tahap'];
        $butuhMk = config("rag.tahap.$tahap.butuh_mk");
        $mk = $butuhMk ? ($data['mk'] ?? null) : null;
        $dryRun = (bool) ($data['dry_run'] ?? false);

        // Pemecah dokumen: berkas wajib ada di dokumen/arsip/ dan minimal satu halaman dipilih
        $berkas = $halaman = null;
        if ($tahap === 'ekstrak') {
            $berkas = $data['berkas'] ?? '';
            $halaman = trim(preg_replace('/\s+/', ' ', $data['halaman'] ?? ''), ' ,');
            if (! $rag->pathSumber($berkas)) {
                return back()->withErrors(['berkas' => 'Berkas sumber tidak ditemukan di dokumen/'.config('rag.folder_sumber').'/.']);
            }
            if (! preg_match('/\d/', $halaman)) {
                return back()->withInput()->withErrors(['halaman' => 'Pilih minimal satu halaman untuk diekstrak.']);
            }
        }

        if (! $rag->skripAda()) {
            return back()->withErrors(['tahap' => 'rag_kurikulum.py tidak ditemukan di '.$rag->base().'. Periksa RAG_PATH di .env.']);
        }
        if (Run::aktif()->exists()) {
            return back()->withErrors(['tahap' => 'Masih ada tahap yang berjalan atau antri. Tunggu sampai selesai.']);
        }
        if (! $dryRun && ! $pengaturan->adaKeyLlm()) {
            return back()->withErrors(['tahap' => 'Belum ada API key (Gemini, Groq, atau Qwen). Isi di halaman Pengaturan, atau coba alurnya lewat menu Uji coba (dry-run).']);
        }
        // embedding hanya tersedia di Gemini dan tidak punya cadangan
        if (! $dryRun && $tahap === 'index' && ! $pengaturan->apiKey('gemini')) {
            return back()->withErrors(['tahap' => 'Indexing membutuhkan API key Gemini untuk membuat embedding.']);
        }

        // uji coba diperiksa terhadap isi salinan uji coba, bukan data asli
        if ($dryRun && ! $sandbox->ada()) {
            $sandbox->buat();
        }
        $target = $dryRun ? $sandbox->rag() : $rag;
        if ($pesan = $target->cekPrasyarat($tahap, $mk)) {
            return back()->withInput()->withErrors(['tahap' => ($dryRun ? 'Salinan uji coba: ' : '').$pesan]);
        }

        $run = Run::create(['tahap' => $tahap, 'mk' => $mk, 'berkas' => $berkas, 'halaman' => $halaman, 'dry_run' => $dryRun]);
        JalankanTahap::dispatch($run);

        return redirect()->route('runs.show', $run);
    }

    public function show(Run $run, PemakaianToken $token)
    {
        return view('runs.show', [
            'run' => $run,
            'tautanHasil' => $this->tautanHasil($run),
            'token' => $token->untukRun($run->id),
        ]);
    }

    /** Dipanggil berkala oleh halaman log (polling). */
    public function status(Run $run)
    {
        return response()->json([
            'status' => $run->status,
            'selesai' => $run->selesai,
            'durasi' => $run->durasi,
            'log' => $run->log,
        ]);
    }

    public function cancel(Run $run)
    {
        // Hanya membatalkan yang belum diambil worker; proses yang sudah berjalan dibiarkan selesai.
        if ($run->status === 'antri') {
            $run->update(['status' => 'gagal', 'selesai_at' => now(), 'log' => 'Dibatalkan sebelum dijalankan.']);
        }

        return back();
    }

    private function tautanHasil(Run $run): ?string
    {
        return match ($run->tahap) {
            'index' => route('dokumen.index'),
            'cpl' => route('hasil.cpl'),
            'pemetaan' => route('hasil.pemetaan'),
            'ekstrak' => route('pemecah.hasil', Rag::slug(pathinfo((string) $run->berkas, PATHINFO_FILENAME))),
            default => route('hasil.mk', ['slug' => Rag::slug((string) $run->mk), 'tab' => $run->tahap]),
        };
    }
}
