# RAG Perancangan Kurikulum OBE (CPL, CPMK, Sub-CPMK, RPS)

Contoh sistem RAG dengan **Gemini 3.8 Flash** dan **Gemini Embedding 2** (gratis di Google AI Studio).

## Struktur folder

```
rag_kurikulum/
├── rag_kurikulum.py        skrip utama
├── requirements.txt
├── dokumen/
│   ├── landasan_kurikulum/  Landasan Kurikulum, dimasukkan UTUH ke prompt
│   │                       (SN-Dikti, KKNI, panduan OBE, profil lulusan, daftar MK)
│   └── referensi_pendukung/ Referensi Pendukung, diambil lewat RAG
│                           (RPS lama, kurikulum lama, contoh prodi lain)
├── index/                  (dibuat otomatis) vektor embedding
└── output/                 (dibuat otomatis) hasil tiap tahap .json + .md + prompt
```

Dokumen di folder `dokumen/` saat ini adalah **contoh fiktif**. Ganti dengan dokumen asli
prodi Anda. Format yang didukung: `.md`, `.txt`, `.pdf`.

**Kompatibilitas instalasi lama:** untuk setiap kategori, runtime memilih folder baru jika ada;
jika belum ada, runtime memakai folder lama (`dokumen/acuan/` atau `dokumen/rps_lama/`).
Jangan menaruh dokumen di kedua nama sekaligus; folder lama tidak digabung dengan folder baru.

## Persiapan

```bash
pip install -r requirements.txt
```

Ambil API key gratis di https://aistudio.google.com lalu:

```bash
export GEMINI_API_KEY=isi_key_anda        # Mac/Linux
set GEMINI_API_KEY=isi_key_anda           # Windows CMD
```

## Menjalankan (bertahap)

```bash
python rag_kurikulum.py index                          # sekali, atau setiap Referensi Pendukung berubah
python rag_kurikulum.py cpl                            # tahap 1: CPL dari profil lulusan
python rag_kurikulum.py pemetaan                       # tahap 2: matriks CPL x mata kuliah
python rag_kurikulum.py cpmk    --mk "Basis Data"      # tahap 3
python rag_kurikulum.py subcpmk --mk "Basis Data"      # tahap 4
python rag_kurikulum.py rps     --mk "Basis Data"      # tahap 5
```

### Model cadangan (Groq, Qwen) dan pemakaian token

Jika Gemini sibuk, kuota hariannya habis, atau jawabannya gagal, tahap otomatis mencoba penyedia berikutnya:
Gemini (`GEMINI_MODEL`) → Gemini (`GEMINI_MODEL_CADANGAN`) → Groq → Qwen. Penyedia tanpa API key dilewati.

```bash
set GROQ_API_KEY=isi_key_groq            # https://console.groq.com/keys
set QWEN_API_KEY=isi_key_dashscope       # Alibaba Cloud Model Studio
```

Opsional: `GROQ_MODEL` (bawaan `llama-3.3-70b-versatile`), `QWEN_MODEL` (bawaan `qwen-plus`),
`GROQ_BASE_URL`/`QWEN_BASE_URL` (endpoint kompatibel OpenAI lain), serta batas token
`BATAS_TOKEN_GEMINI=1000000` + `PERIODE_TOKEN_GEMINI=harian|bulanan|total` (juga `_GROQ`, `_QWEN`).
Penyedia yang mencapai batasnya dilewati.

Embedding (indexing dan retrieval) hanya tersedia di Gemini. Jika Gemini tidak tersedia, retrieval memakai
pencarian kata kunci agar tahap tetap bisa lanjut ke cadangan; indexing tetap membutuhkan Gemini.

Setiap panggilan API dicatat ke `output/pemakaian_token.jsonl` (waktu, tahap, penyedia, model, token
masuk/keluar/berpikir). Token embedding diperkirakan dari panjang teks karena API-nya tidak melaporkannya.

### Pemecah dokumen kurikulum

Untuk mengambil profil lulusan, CPL, BK, susunan MK, dan CPMK dari dokumen kurikulum utuh (mis. PDF di `dokumen/arsip/`):

```bash
python rag_kurikulum.py pindai  --berkas "dokumen/arsip/kurikulum.pdf"                       # peta halaman berkode, tanpa Gemini
python rag_kurikulum.py ekstrak --berkas "dokumen/arsip/kurikulum.pdf" --halaman "20-35,39-71"  # hanya halaman ini yang dikirim
```

`--halaman` boleh dihilangkan; bawaannya adalah halaman yang memuat kode PL/CPL/BK/MK/CPMK. Hasilnya ada di
`output/ekstraksi/`. Menu *Pemecah dokumen* di aplikasi web menyediakan alur yang sama, ditambah review dan penerapan hasil.

**Review di setiap tahap.** Buka file `.md` di `output/`. Jika ada yang perlu diperbaiki,
edit file `.json` dengan nama yang sama, lalu lanjutkan ke tahap berikutnya.
Tahap berikutnya selalu membaca file `.json` yang sudah Anda revisi.

Coba tanpa API key dengan menambahkan `--dry-run`. Prompt lengkap yang akan dikirim
ke Gemini tersimpan di `output/prompt_*.txt`.

## Validasi otomatis

Setelah setiap tahap, skrip mengecek dengan kode (bukan dengan LLM):
- kata kerja tidak terukur seperti "memahami" atau "mengetahui",
- kode CPL/CPMK yang dirujuk tetapi tidak ada,
- CPL/CPMK yang belum didukung turunan mana pun,
- total bobot penilaian RPS harus 100% dan minggu 1 sampai 16 lengkap, dengan UTS di minggu 8 dan UAS di minggu 16.

## Catatan privasi

Pada tier gratis Google AI Studio, prompt dapat dipakai Google untuk meningkatkan model
(di luar UE/Inggris). Dokumen publik seperti regulasi aman, tetapi untuk draf internal
yang sensitif pertimbangkan tier berbayar.
