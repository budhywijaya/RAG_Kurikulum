<?php

namespace App\Http\Controllers;

use App\Services\DaftarModel;
use App\Services\Pengaturan;
use App\Services\Rag;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Process;

class PengaturanController extends Controller
{
    public function edit(Pengaturan $pengaturan, Rag $rag, DaftarModel $daftarModel)
    {
        $python = config('rag.python');
        $cek = rescue(fn () => Process::path($rag->base())->timeout(15)->run([$python, '--version']), null, false);
        $penyedia = array_keys(Pengaturan::PENYEDIA);

        return view('pengaturan', [
            'nilai' => $pengaturan->semua(),
            'keyTersamar' => collect($penyedia)->mapWithKeys(fn ($p) => [$p => $pengaturan->apiKeyTersamar($p)])->all(),
            'daftarModel' => collect($penyedia)->mapWithKeys(fn ($p) => [$p => $daftarModel->untuk($p)])->all(),
            'ragPath' => $rag->base(),
            'skripAda' => $rag->skripAda(),
            'python' => $python,
            'versiPython' => $cek?->successful() ? trim($cek->output().$cek->errorOutput()) : null,
            'antrean' => config('queue.default'),
        ]);
    }

    public function update(Request $request, Pengaturan $pengaturan, DaftarModel $daftarModel)
    {
        // model hanya boleh dipilih dari daftar yang ditampilkan di dropdown
        $pilihan = fn ($p) => ['required', 'string', Rule::in($daftarModel->untuk($p)['model'])];
        $aturan = [
            'gemini_model' => $pilihan('gemini'),
            'gemini_model_cadangan' => $pilihan('gemini'),
            'gemini_thinking' => 'required|in:low,medium,high',
            'groq_model' => $pilihan('groq'),
            'groq_base_url' => 'required|url:http,https|max:200',
            'qwen_model' => $pilihan('qwen'),
            'qwen_base_url' => 'required|url:http,https|max:200',
            'nama_prodi' => 'nullable|string|max:150',
            'nama_institusi' => 'nullable|string|max:200',
        ];
        foreach (array_keys(Pengaturan::PENYEDIA) as $p) {
            $aturan["{$p}_api_key"] = 'nullable|string|max:300';
            $aturan["hapus_key_$p"] = 'nullable|boolean';
            $aturan["batas_$p"] = 'nullable|integer|min:0|max:1000000000000';
            $aturan["periode_$p"] = 'required|in:'.implode(',', array_keys(Pengaturan::PERIODE));
        }
        // batas boleh diketik dengan pemisah ribuan, mis. "1.000.000"
        foreach (array_keys(Pengaturan::PENYEDIA) as $p) {
            $angka = preg_replace('/\D/', '', (string) $request->input("batas_$p"));
            $request->merge(["batas_$p" => $angka === '' ? null : $angka]);
        }
        $data = $request->validate($aturan, ['in' => 'Pilih :attribute dari daftar yang tersedia.'], [
            'gemini_model' => 'model utama Gemini', 'gemini_model_cadangan' => 'model cadangan Gemini',
            'groq_model' => 'model Groq', 'qwen_model' => 'model Qwen',
        ]);

        $penyedia = array_keys(Pengaturan::PENYEDIA);
        $pengaturan->simpan(
            $data,
            collect($penyedia)->mapWithKeys(fn ($p) => [$p => $data["{$p}_api_key"] ?? null])->all(),
            array_values(array_filter($penyedia, fn ($p) => ! empty($data["hapus_key_$p"]))),
        );

        return back()->with('sukses', 'Pengaturan tersimpan.');
    }

    /** Uji API key yang tersimpan dan muat daftar model terbaru dari penyedia untuk dropdown. */
    public function uji(DaftarModel $daftarModel, string $penyedia)
    {
        abort_unless(array_key_exists($penyedia, Pengaturan::PENYEDIA), 404);

        return response()->json($daftarModel->perbarui($penyedia));
    }
}
