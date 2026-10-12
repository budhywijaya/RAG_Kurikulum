<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Pengaturan yang diisi lewat halaman web, disimpan di storage/app/pengaturan.json.
 * API key disimpan terenkripsi dengan APP_KEY.
 */
class Pengaturan
{
    private const FILE = 'pengaturan.json';

    /**
     * Penyedia LLM, berurutan sesuai urutan cadangan di rag_kurikulum.py.
     * env: variabel lingkungan sistem yang dipakai jika API key tidak diisi di web.
     */
    public const PENYEDIA = [
        'gemini' => ['label' => 'Gemini', 'env' => ['GEMINI_API_KEY', 'GOOGLE_API_KEY'], 'daftar_key' => 'https://aistudio.google.com/apikey'],
        'groq' => ['label' => 'Groq', 'env' => ['GROQ_API_KEY'], 'daftar_key' => 'https://console.groq.com/keys'],
        'qwen' => ['label' => 'Qwen', 'env' => ['QWEN_API_KEY', 'DASHSCOPE_API_KEY'], 'daftar_key' => 'https://modelstudio.console.alibabacloud.com/'],
    ];

    public const PERIODE = ['harian' => 'hari ini', 'bulanan' => 'bulan ini', 'total' => 'total'];

    public const BAWAAN = [
        'gemini_model' => 'gemini-3.8-flash',
        'gemini_model_cadangan' => 'gemini-3.5-flash',
        'gemini_thinking' => 'low',
        'groq_model' => 'llama-3.3-70b-versatile',
        'groq_base_url' => 'https://api.groq.com/openai/v1',
        'qwen_model' => 'qwen-plus',
        'qwen_base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1',
        // batas token opsional per penyedia (kosong = tanpa batas); penyedia yang mencapai batas dilewati
        'batas_gemini' => null, 'periode_gemini' => 'harian',
        'batas_groq' => null, 'periode_groq' => 'harian',
        'batas_qwen' => null, 'periode_qwen' => 'harian',
        // identitas pada kop dokumen ekspor
        'nama_prodi' => '',
        'nama_institusi' => '',
    ];

    public function semua(): array
    {
        $data = Storage::exists(self::FILE) ? (json_decode(Storage::get(self::FILE), true) ?: []) : [];

        return array_merge(self::BAWAAN, $data);
    }

    public function apiKey(string $penyedia = 'gemini'): ?string
    {
        $enkripsi = $this->semua()["{$penyedia}_api_key"] ?? null;
        if ($enkripsi) {
            try {
                return Crypt::decryptString($enkripsi);
            } catch (DecryptException) {
                return null;
            }
        }
        // jika tidak diisi di web, pakai variabel lingkungan sistem
        foreach (self::PENYEDIA[$penyedia]['env'] ?? [] as $nama) {
            if ($nilai = env($nama)) {
                return $nilai;
            }
        }

        return null;
    }

    public function apiKeyTersamar(string $penyedia = 'gemini'): ?string
    {
        $key = $this->apiKey($penyedia);

        return $key ? str_repeat('•', 8).substr($key, -4) : null;
    }

    /** Minimal satu penyedia LLM punya API key. */
    public function adaKeyLlm(): bool
    {
        return collect(array_keys(self::PENYEDIA))->contains(fn ($p) => (bool) $this->apiKey($p));
    }

    /**
     * @param  array  $keyBaru  [penyedia => key] yang diisi; kosong = tidak berubah
     * @param  array  $hapusKey  daftar penyedia yang key-nya dihapus
     */
    public function simpan(array $nilai, array $keyBaru = [], array $hapusKey = []): void
    {
        $data = array_merge($this->semua(), array_intersect_key($nilai, self::BAWAAN));
        foreach (array_keys(self::PENYEDIA) as $p) {
            if (in_array($p, $hapusKey)) {
                unset($data["{$p}_api_key"]);
            } elseif (! empty($keyBaru[$p])) {
                $data["{$p}_api_key"] = Crypt::encryptString(trim($keyBaru[$p]));
            }
        }
        Storage::put(self::FILE, json_encode($data, JSON_PRETTY_PRINT));
    }

    /** Variabel lingkungan yang diteruskan ke proses Python. */
    public function envProses(): array
    {
        $s = $this->semua();
        $env = [
            'GEMINI_API_KEY' => $this->apiKey('gemini'),
            'GEMINI_MODEL' => $s['gemini_model'],
            'GEMINI_MODEL_CADANGAN' => $s['gemini_model_cadangan'],
            'GEMINI_THINKING' => $s['gemini_thinking'],
            'GROQ_API_KEY' => $this->apiKey('groq'),
            'GROQ_MODEL' => $s['groq_model'],
            'GROQ_BASE_URL' => $s['groq_base_url'],
            'QWEN_API_KEY' => $this->apiKey('qwen'),
            'QWEN_MODEL' => $s['qwen_model'],
            'QWEN_BASE_URL' => $s['qwen_base_url'],
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUTF8' => '1',
            'PYTHONUNBUFFERED' => '1',
        ];
        foreach (array_keys(self::PENYEDIA) as $p) {
            $env['BATAS_TOKEN_'.strtoupper($p)] = $s["batas_$p"] ? (string) $s["batas_$p"] : null;
            $env['PERIODE_TOKEN_'.strtoupper($p)] = $s["periode_$p"];
        }

        return array_filter($env);
    }
}
