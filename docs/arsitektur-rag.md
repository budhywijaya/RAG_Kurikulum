# Peta arsitektur RAG — Kurikulum OBE

## Ruang lingkup

Pemetaan ini berasal dari kode working tree proyek, bukan asumsi dari README. Pemeriksaan indeks dilakukan read-only. Tidak ada panggilan AI, indexing ulang, atau perubahan data kurikulum. Nama model merupakan default/konfigurasi dalam kode, bukan konfirmasi ketersediaan model di layanan penyedia.

## 1. Bentuk arsitektur

**Pipeline RAG bertahap berbasis filesystem, dengan Laravel sebagai antarmuka/orchestrator dan Python sebagai mesin retrieval + generation.**

- Bukan chatbot percakapan: query retrieval dibentuk oleh fungsi tahap, bukan pesan bebas pengguna.
- Bukan GraphRAG: `graphify-out/` memetakan kode/dokumen untuk pengembangan, tetapi tidak dibaca oleh mesin retrieval Python.
- Tidak memakai LangChain, LlamaIndex, atau vector database pada jalur runtime yang diperiksa. Indeks disimpan sebagai NumPy + JSON.
- Lima tahap perancangan semuanya memanggil retrieval, sekaligus membaca hasil tahap sebelumnya sesuai kebutuhannya.

## 2. Peta tingkat sistem

```text
Dosen / tim kurikulum
  ├─ Browser → Laravel routes/controllers
  │             ├─ Rag: akses dokumen/hasil dan cek prasyarat
  │             ├─ Pengaturan: model/API key → environment subprocess
  │             ├─ Run + dispatch JalankanTahap
  │             │    └─ Queue worker atau sync sesuai konfigurasi
  │             │          └─ Process::run → rag_kurikulum.py <tahap>
  │             ├─ Log/status proses → model Run → polling browser
  │             └─ HasilController / ReviewHasil / ekspor
  └─ CLI langsung → rag_kurikulum.py <tahap>
```

Laravel tidak memanggil retrieval sebagai HTTP microservice. Integrasinya adalah subprocess CLI; hasil dibaca dari filesystem yang sama. Database Laravel menyimpan riwayat/status pekerjaan; database itu bukan penyimpanan embedding. Konfigurasi queue bisa `sync` atau driver antrean yang dipilih, sehingga deklarasi job tidak membuktikan worker sedang aktif.

**Rujukan:** `web/app/Http/Controllers/RunController.php:20`, `web/app/Jobs/JalankanTahap.php:36`, `web/app/Services/Pengaturan.php:104`, `web/config/queue.php:16`.

## 3. Tiga jalur dokumen yang berbeda

| Jalur | Fungsi | Perlakuan mesin |
|---|---|---|
| `dokumen/landasan_kurikulum/` — Landasan Kurikulum | Aturan OBE, regulasi, profil lulusan, daftar mata kuliah | Dibaca utuh dan dimasukkan ke system instruction pada setiap generasi tahap 1–5. Tidak di-chunk untuk retrieval. |
| `dokumen/referensi_pendukung/` — Referensi Pendukung | RPS/kurikulum lama dan contoh referensi | Dibaca, di-chunk, di-embedding, lalu dipilih lewat retrieval. |
| `dokumen/arsip/` | Dokumen kurikulum utuh untuk Pemecah | Dipindai per halaman lalu diekstrak secara terpisah. Tidak otomatis menjadi corpus RAG; harus diterapkan ke Landasan Kurikulum/Referensi Pendukung atau hasil tahap 1/2. |

**Kompatibilitas instalasi lama:** untuk setiap kategori, runtime memilih folder baru jika ada;
jika belum ada, runtime memakai folder lama (`dokumen/acuan/` atau `dokumen/rps_lama/`).
Jangan menaruh dokumen di kedua nama sekaligus; folder lama tidak digabung dengan folder baru.

Pembaca memakai teks UTF-8 MD/TXT dan `pypdf` untuk PDF. PDF scan membutuhkan OCR eksternal; belum ada OCR otomatis pada jalur pembacaan ini.

**Rujukan:** `rag_kurikulum.py:242`, `rag_kurikulum.py:508`, `rag_kurikulum.py:979`, `web/app/Services/Ekstraksi.php:276`.

## 4. Jalur indexing

```text
dokumen/referensi_pendukung/*.{md,txt,pdf}
  → baca_dokumen()
  → pecah_chunk() berdasarkan paragraf
  → embed() → Gemini embedding API
  → normalisasi L2
  → index/vektor.npy + index/chunks.json
```

| Parameter | Nilai dalam kode | Catatan |
|---|---|---|
| Target chunk | 1.500 karakter | Target lunak, bukan batas keras: satu paragraf panjang tidak dipotong paksa. |
| Overlap | 200 karakter | Ekor chunk sebelumnya disertakan pada chunk berikutnya. |
| Embedding | `gemini-embedding-2` | Konstanta `MODEL_EMBED`. |
| Dimensi | 768 | Dikirim melalui `output_dimensionality`. |
| Batch request embedding | Hingga 50 teks | Loop pengiriman dalam `embed()`. |
| Metadata chunk | `sumber`, `chunk_ke`, `teks` | Belum menyimpan halaman, versi model, atau hash sumber di indeks. |

Embedding dokumen diberi awalan `title: none | text: ...`; query diberi awalan `task: search result | query: ...`. Vektor dinormalisasi agar dot product setara cosine similarity.

**Rujukan:** `rag_kurikulum.py:100`, `rag_kurikulum.py:389`, `rag_kurikulum.py:412`, `rag_kurikulum.py:436`.

## 5. Jalur retrieval

```text
Query tetap/berbasis nama MK dari fungsi tahap
  → muat vektor.npy dan chunks.json
  → embed query via Gemini
  → skor = matriks_vektor @ vektor_query
  → urutkan skor → ambil TOP_K=6
  → gabungkan teks dengan penanda [nama_sumber #chunk_ke]
```

Jika embedding query gagal atau key Gemini tidak tersedia, retrieval beralih ke skor kata kunci TF-IDF sederhana. Ini **fallback**, bukan penggabungan hasil semantic + lexical secara bersamaan. Mode fallback tetap membutuhkan berkas indeks karena `cari()` memuat matriks sebelum mencoba embedding query.

Tidak ada reranker, ambang skor minimum, atau filter metadata per mata kuliah dalam `cari()`. Nama mata kuliah masuk ke teks query, bukan filter dokumen. Metadata/scores dicetak ke log; teks konteks dikembalikan sebagai satu string.

**Rujukan:** `rag_kurikulum.py:455`, `rag_kurikulum.py:466`.

## 6. Augmentasi prompt dan generation

```text
SYSTEM = aturan OBE + seluruh dokumen Landasan Kurikulum
USER   = tugas tahap + data hasil tahap sebelumnya + top-k konteks RAG
                           ↓
                    tanya_llm()
                           ↓
Gemini utama → Gemini cadangan → Groq → Qwen
                           ↓
          JSON → Pydantic → validasi aturan
                           ↓
                output/*.json + *.md
```

- Model Gemini utama/cadangan dan model Groq/Qwen dapat diatur melalui environment yang diteruskan Laravel.
- Gemini memakai `response_schema` + JSON MIME; Groq/Qwen memakai endpoint OpenAI-compatible `chat/completions`, instruksi JSON Schema, dan validasi Pydantic setelah parsing.
- Temperatur generasi dikonfigurasi `0.4`.
- Retry dipakai untuk kondisi sibuk/rate-limit; kegagalan provider atau parsing dapat memicu provider berikutnya. Penyedia tanpa key atau melewati batas token dilewati.
- Fallback generasi tidak menggantikan embedding: indexing real tetap memerlukan Gemini.
- Prompt lengkap disimpan sebagai `output/prompt_<tahap>.txt`; pemakaian token dicatat di `output/pemakaian_token.jsonl`.

**Rujukan:** `rag_kurikulum.py:314`, `rag_kurikulum.py:513`, `rag_kurikulum.py:519`, `rag_kurikulum.py:554`, `rag_kurikulum.py:584`.

## 7. Pipeline kurikulum dan dependensi

Semua tahap di tabel menggunakan Landasan Kurikulum utuh melalui system instruction dan retrieval `cari()`.

| Tahap | Hasil sebelumnya yang dibaca langsung | Fokus query retrieval | Hasil utama |
|---|---|---|---|
| 1 — CPL | Tidak ada hasil tahap sebelumnya | Profil lulusan, capaian lulusan, evaluasi kurikulum | `1_cpl.json` |
| 2 — Pemetaan | `1_cpl.json` | Mata kuliah, prasyarat, bahan kajian, deskripsi | `2_pemetaan.json` |
| 3 — CPMK per MK | Pemetaan MK + CPL yang dibebankan | `RPS {MK} CPMK deskripsi evaluasi` | `3_cpmk_<slug>.json` |
| 4 — Sub-CPMK per MK | CPMK MK | `RPS {MK} rencana mingguan topik materi` | `4_subcpmk_<slug>.json` |
| 5 — RPS per MK | Pemetaan MK + CPMK + Sub-CPMK | `RPS {MK} referensi metode penilaian rencana mingguan` | `5_rps_<slug>.json` |

Hasil JSON adalah masukan mesin untuk tahap berikutnya; Markdown merupakan representasi baca. Revisi web memperbarui JSON, tidak meregenerasi Markdown Python secara otomatis. Ekspor Word/PDF disusun dari data JSON melalui service Laravel.

**Rujukan:** `rag_kurikulum.py:650`, `:677`, `:725`, `:764`, `:795`; `web/app/Services/Rag.php:228`; `web/app/Services/Ekspor/Dokumen.php:120`.

## 8. Jalur Pemecah bukan retrieval RAG

```text
dokumen/arsip/ → baca halaman → deteksi kode PL/CPL/BK/MK/CPMK
  → pilih halaman → kirim teks halaman langsung ke LLM ekstraksi
  → output/ekstraksi/<slug>.json
  → review + pratinjau penerapan
      ├─ dokumen/landasan_kurikulum/ → dipakai utuh pada generasi
      ├─ dokumen/referensi_pendukung/ → harus index ulang
      ├─ hasil CPL tahap 1
      └─ hasil pemetaan tahap 2
```

Ekstraksi memakai instruksi sistem khusus dan tidak memanggil `cari()`. Permintaan ekstraksi memakai lapisan fallback provider yang sama; instruksi mengharuskan menyalin isi sumber, bukan merancang rumusan baru. Nomor halaman disimpan pada item hasil ekstraksi.

**Rujukan:** `rag_kurikulum.py:907`, `rag_kurikulum.py:979`, `web/app/Http/Controllers/PemecahController.php:191`, `web/app/Services/Ekstraksi.php:276`.

## 9. Validasi, review, observabilitas, dan sandbox

- **Pydantic:** memvalidasi struktur output LLM dan input JSON tahap sebelumnya.
- **Aturan deterministik:** kata kerja tidak terukur, cakupan/rujukan kode, total bobot RPS, kelengkapan minggu dan penanda ujian. Peringatan Python tidak otomatis membatalkan penyimpanan hasil.
- **Human review:** `ReviewHasil` menyimpan status serta snapshot/fingerprint hasil dan sumber di `output/review/`. Ini lapisan Laravel, bukan bagian dari pemeringkatan retrieval.
- **Prasyarat generasi:** web memeriksa keberadaan hasil sebelumnya, bukan mewajibkan status final; teks prompt “sudah direview” bukan bukti persetujuan teknis.
- **Log:** model `Run` menyimpan status/log/prompt; browser melakukan polling. `PemakaianToken` membaca JSONL dan menghubungkan `run_id`.
- **Dry-run web:** salinan di `web/storage/app/dry-run/`, embedding hashing lokal dan jawaban contoh tetap; bukan pengukuran kualitas model. CLI `--dry-run` langsung tidak memperoleh isolasi otomatis dari Laravel.

**Rujukan:** `rag_kurikulum.py:633`, `web/app/Services/ReviewHasil.php:33`, `web/app/Services/Rag.php:274`, `web/app/Services/Sandbox.php:22`, `web/app/Jobs/JalankanTahap.php:43`.

## 10. Temuan indeks aktual — perlu perhatian

Pemeriksaan offline membaca:

- `index/chunks.json`: **16 chunk**, dari `kurikulum_ilkom_2022_ringkas.md`.
- `index/vektor.npy`: bentuk **(1, 768)**.
- Jadi relasi satu chunk : satu vektor **tidak terpenuhi**.

Pemeringkatan semantic `vektor @ query` menghasilkan satu skor karena hanya ada satu baris. Uji lokal menggunakan vektor yang sudah tersimpan mengembalikan hanya indeks `[0]`, meskipun TOP_K dikonfigurasi 6. Fallback kata kunci menghitung skor atas seluruh daftar chunk, sehingga cakupannya berbeda.

Ini temuan pada artefak indeks saat diperiksa, bukan bukti penyebabnya atau konfirmasi hasil panggilan API saat ini. Penyebab perlu ditelusuri di jalur batch embedding/penulisan indeks. Sebelum mengandalkan kualitas semantic retrieval, pastikan jumlah vektor sama dengan jumlah chunk, lalu validasi hasil pembangunan ulang. **Tidak dilakukan perbaikan atau panggilan API dalam pemetaan ini.**

## 11. Batas arsitektur yang terlihat

1. Landasan Kurikulum utuh dapat membesarkan konteks; belum ada penganggaran konteks per model sebelum request.
2. Retrieval belum mencatat halaman dan versi embedding; butuh manifest indeks untuk reproduktibilitas.
3. Pencarian semantic dan lexical adalah mode alternatif, bukan hybrid fusion + reranking.
4. Semua corpus indeks dimuat untuk pencarian; belum ada ANN/vector database untuk skala besar.
5. Atribusi sumber ada pada konteks/log, tetapi belum menjadi sitasi terstruktur per rumusan hasil generasi.
6. Keterkaitan CPL–CPMK–Sub-CPMK adalah dependensi isi kurikulum, bukan knowledge-graph retrieval.

## Artefak visual

Buka `arsitektur-rag.html` pada folder yang sama. Diagram merupakan dokumentasi arsitektur, bukan fitur aplikasi baru.
