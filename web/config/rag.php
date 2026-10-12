<?php

// Path relatif (mis. "..", "../venv/Scripts/python.exe") dihitung dari folder aplikasi Laravel.
$absolut = function (string $path): string {
    if (preg_match('#^([a-zA-Z]:)?[\\\\/]#', $path)) {
        return $path;
    }

    return realpath(base_path($path)) ?: base_path($path);
};

$python = env('RAG_PYTHON', 'python');

return [
    // Folder tempat rag_kurikulum.py berada.
    'path' => $absolut(env('RAG_PATH', '..')),

    // Interpreter Python (sebaiknya python dari venv proyek RAG). Nama perintah tanpa garis miring
    // (mis. "python") dicari lewat PATH.
    'python' => preg_match('#[\\\\/]#', $python) ? $absolut($python) : $python,

    'script' => 'rag_kurikulum.py',

    // Batas waktu satu tahap, detik. Harus lebih kecil dari QUEUE_RETRY_AFTER.
    'timeout' => (int) env('RAG_TIMEOUT', 1800),

    'tahap' => [
        'index' => ['label' => 'Indexing dokumen', 'butuh_mk' => false],
        'cpl' => ['label' => 'Tahap 1 · CPL', 'butuh_mk' => false],
        'pemetaan' => ['label' => 'Tahap 2 · Pemetaan CPL–MK', 'butuh_mk' => false],
        'cpmk' => ['label' => 'Tahap 3 · CPMK', 'butuh_mk' => true],
        'subcpmk' => ['label' => 'Tahap 4 · Sub-CPMK', 'butuh_mk' => true],
        'rps' => ['label' => 'Tahap 5 · RPS', 'butuh_mk' => true],
        // dijalankan dari menu Pemecah dokumen, bukan bagian alur tahap 1-5
        'ekstrak' => ['label' => 'Pemecah dokumen', 'butuh_mk' => false],
    ],

    'folder_dokumen' => [
        'acuan' => 'Dokumen acuan (dimasukkan utuh ke prompt)',
        'rps_lama' => 'Dokumen RAG (dipecah & diambil lewat retrieval)',
    ],

    // dokumen kurikulum utuh (PDF) yang dipecah lewat menu Pemecah dokumen; tidak dibaca langsung oleh RAG
    'folder_sumber' => 'arsip',
];
