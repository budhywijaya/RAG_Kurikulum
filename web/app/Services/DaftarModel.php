<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Daftar model untuk dropdown di Pengaturan.
 * Diambil dari API penyedia lewat tombol "Uji koneksi & muat model" lalu disimpan di
 * storage/app/model/<penyedia>.json, supaya halaman Pengaturan tidak memanggil API setiap dibuka.
 * Sebelum pernah dimuat, dipakai daftar bawaan.
 */
class DaftarModel
{
    /** Daftar awal sebelum daftar dari penyedia dimuat; bisa sudah usang, jadi muat ulang dari penyedia. */
    public const BAWAAN = [
        'gemini' => ['gemini-3.8-flash', 'gemini-3.5-flash'],
        'groq' => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'openai/gpt-oss-120b', 'openai/gpt-oss-20b', 'qwen/qwen3-32b'],
        'qwen' => ['qwen-plus', 'qwen-max', 'qwen-turbo', 'qwen-flash'],
    ];

    /** Model yang tidak menghasilkan teks (embedding, suara, gambar, video, moderasi) tidak ditawarkan. */
    private const BUKAN_TEKS = ['embed', 'tts', 'whisper', 'guard', 'asr', 'audio', 'speech', 'transcribe',
        'realtime', 'image', 'imagen', 'veo', 'wanx', 'aqa', 'omni', '-live'];

    public function __construct(private Pengaturan $pengaturan)
    {
    }

    /**
     * ['model' => [...], 'sumber' => 'penyedia'|'bawaan', 'diperbarui' => ?int]
     * Model yang sedang tersimpan di pengaturan selalu ikut, agar pilihan tidak hilang.
     */
    public function untuk(string $penyedia): array
    {
        $cache = $this->bacaCache($penyedia);
        $model = $cache['model'] ?? self::BAWAAN[$penyedia];

        $s = $this->pengaturan->semua();
        $tersimpan = $penyedia === 'gemini'
            ? [$s['gemini_model'], $s['gemini_model_cadangan']]
            : [$s["{$penyedia}_model"]];
        $model = collect($model)->merge($tersimpan)->filter()->unique()->sort()->values()->all();

        return [
            'model' => $model,
            'sumber' => $cache ? 'penyedia' : 'bawaan',
            'diperbarui' => $cache['waktu'] ?? null,
        ];
    }

    /** Uji API key yang tersimpan dan perbarui daftar model dari penyedia. */
    public function perbarui(string $penyedia): array
    {
        $key = $this->pengaturan->apiKey($penyedia);
        if (! $key) {
            return ['ok' => false, 'pesan' => 'API key belum disimpan. Isi lalu klik Simpan dulu.'];
        }
        $s = $this->pengaturan->semua();

        try {
            if ($penyedia === 'gemini') {
                $r = Http::timeout(20)->withHeaders(['x-goog-api-key' => $key])
                    ->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 1000]);
                $model = collect($r->json('models', []))
                    ->filter(fn ($m) => in_array('generateContent', $m['supportedGenerationMethods'] ?? []))
                    ->map(fn ($m) => str_replace('models/', '', $m['name']));
            } else {
                $base = rtrim($s["{$penyedia}_base_url"], '/');
                $r = Http::timeout(20)->withToken($key)->get("$base/models");
                if ($r->status() === 404) {
                    return $this->ujiTanpaDaftar($penyedia, $base, $key, $s["{$penyedia}_model"]);
                }
                $model = collect($r->json('data', []))->pluck('id');
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Tidak bisa terhubung: '.$e->getMessage()];
        }
        if ($r->failed()) {
            return ['ok' => false, 'pesan' => $this->pesanGagal($r)];
        }

        $model = $model->filter(fn ($m) => is_string($m) && ! $this->bukanTeks($m))
            // Gemma di API Gemini tidak mendukung instruksi sistem dan skema JSON yang dipakai skrip
            ->reject(fn ($m) => $penyedia === 'gemini' && str_starts_with($m, 'gemma'))
            ->unique()->sort()->values()->all();
        if (! $model) {
            return ['ok' => false, 'pesan' => 'Terhubung, tetapi penyedia tidak mengembalikan model teks.'];
        }
        Storage::put("model/$penyedia.json", json_encode([
            'waktu' => time(),
            'base_url' => $penyedia === 'gemini' ? null : $s["{$penyedia}_base_url"],
            'model' => $model,
        ]));

        return ['ok' => true, 'pesan' => 'Terhubung. '.count($model).' model tersedia; daftar pilihan diperbarui.', 'model' => $this->untuk($penyedia)['model']];
    }

    /** Daftar dari cache, kecuali dibuat untuk base URL lain (setelah base URL diganti, daftarnya usang). */
    private function bacaCache(string $penyedia): ?array
    {
        $path = "model/$penyedia.json";
        $cache = Storage::exists($path) ? json_decode(Storage::get($path), true) : null;
        if (! is_array($cache) || empty($cache['model'])) {
            return null;
        }
        if ($penyedia !== 'gemini' && ($cache['base_url'] ?? null) !== $this->pengaturan->semua()["{$penyedia}_base_url"]) {
            return null;
        }

        return $cache;
    }

    private function bukanTeks(string $model): bool
    {
        $m = strtolower($model);

        return collect(self::BUKAN_TEKS)->contains(fn ($k) => str_contains($m, $k));
    }

    /** Sebagian endpoint kompatibel tidak menyediakan /models: cukup pastikan model terpilih merespons. */
    private function ujiTanpaDaftar(string $penyedia, string $base, string $key, string $model): array
    {
        try {
            $r = Http::timeout(30)->withToken($key)->post("$base/chat/completions", [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
            ]);
        } catch (Throwable $e) {
            return ['ok' => false, 'pesan' => 'Tidak bisa terhubung: '.$e->getMessage()];
        }

        return $r->successful()
            ? ['ok' => true, 'pesan' => "Terhubung; model $model merespons. Endpoint ini tidak menyediakan daftar model, jadi pilihan tetap memakai daftar bawaan.", 'model' => $this->untuk($penyedia)['model']]
            : ['ok' => false, 'pesan' => $this->pesanGagal($r)];
    }

    private function pesanGagal($r): string
    {
        $pesan = $r->json('error.message') ?? $r->json('message') ?? mb_substr($r->body(), 0, 200);

        return "Gagal (HTTP {$r->status()}): $pesan";
    }
}
