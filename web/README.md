# Web RAG Kurikulum OBE (Laravel)

Antarmuka web untuk `../rag_kurikulum.py`. Laravel tidak menulis ulang logika RAG; setiap tahap
dijalankan dengan memanggil skrip Python yang sama, di latar belakang lewat antrean, dan hasilnya
dibaca dari folder `../output/`.

## Fitur

- **Beranda**: status index, CPL, pemetaan, dan tahap 3–5 per mata kuliah, dengan tombol untuk menjalankan tiap tahap.
- **Dokumen & Index**: unggah/hapus dokumen **Landasan Kurikulum** (`dokumen/landasan_kurikulum/`) dan **Referensi Pendukung** (`dokumen/referensi_pendukung/`) (.md, .txt, .pdf), lalu index ulang.
- **Hasil**: tabel CPL per ranah, matriks CPL × MK, serta CPMK, Sub-CPMK, dan RPS per mata kuliah.
- **Revisi JSON**: edit hasil tiap tahap langsung di browser (dicek validitasnya). Tahap berikutnya membaca versi revisi.
- **Validasi keselarasan**: aturan yang sama dengan skrip (kata kerja tidak terukur, kode yang tidak ada,
  CPL/CPMK tanpa turunan, bobot RPS 100%, minggu 1–16, UTS/UAS) dicek ulang setiap kali hasil dibuka.
- **Log langsung**: output skrip tampil real-time saat tahap berjalan, beserta prompt lengkap yang dikirim ke Gemini.
- **Uji coba (dry-run)**: menu tersendiri untuk mencoba tahap mana pun tanpa memanggil Gemini (tanpa API key/kuota).
- **Pemecah dokumen**: mengambil profil lulusan, CPL, BK, susunan MK, dan CPMK dari dokumen kurikulum (PDF) secara otomatis.
- **Ekspor Word/PDF**: tombol *Word* dan *PDF* di setiap halaman hasil, plus *Dokumen kurikulum lengkap* di Beranda.
- **Model cadangan**: Gemini → Groq → Qwen, otomatis saat server sibuk, kuota habis, atau batas token tercapai.
- **Pemakaian token**: bar token di sidebar (per penyedia, dengan batas opsional), halaman rincian
  (per hari, per tahap, per model, panggilan terbaru), dan rincian token di setiap log proses.
- **Pengaturan**: API key Gemini/Groq/Qwen (disimpan terenkripsi), pilihan model lewat dropdown, base URL,
  batas token per penyedia, tingkat berpikir, dan identitas kop dokumen. Tombol *Uji koneksi & muat model* mengecek
  API key dan mengisi dropdown dengan daftar model teks terbaru dari penyedia (disimpan di `storage/app/model/`);
  sebelum itu dropdown berisi daftar bawaan.

## Pemecah dokumen

1. **Unggah** dokumen kurikulum utuh (.pdf/.md/.txt) ke `dokumen/arsip/`. Folder ini tidak dibaca langsung oleh RAG.
2. **Pilih halaman.** `rag_kurikulum.py pindai` menandai halaman yang memuat kode PL/CPL/BK/MK/CPMK, tanpa Gemini.
   Halaman bisa ditambah atau dibuang, dan perkiraan token tampil langsung.
3. **Ekstrak.** Hanya halaman terpilih yang dikirim ke Gemini, sekali saja, dengan tingkat berpikir *low* dan tanpa Landasan Kurikulum
   di prompt. Hasilnya disimpan ke `output/ekstraksi/<nama berkas>.json`. Tombol *Uji coba* menjalankannya tanpa Gemini.
4. **Review dan terapkan.** Hasilnya divalidasi (kode ganda, rujukan yang tidak ada, ranah, kata kerja tidak terukur),
   lalu bisa direvisi sebagai JSON dan diterapkan sebagai:
   - **Landasan Kurikulum** `dokumen/landasan_kurikulum/03_ekstraksi_<nama>.md` berisi profil lulusan, CPL, BK, dan susunan MK
     (ikut masuk ke setiap prompt, jadi hapus ringkasan manual yang digantikannya);
   - **Referensi Pendukung** `dokumen/referensi_pendukung/cpmk_<nama>.md` berisi CPMK, satu paragraf per MK, supaya hanya CPMK MK yang
     sedang diproses yang ikut ke prompt (perlu index ulang);
   - **hasil Tahap 1/Tahap 2** (opsional, menimpa `1_cpl.json`/`2_pemetaan.json` setelah dicadangkan).

Untuk draf kurikulum 97 halaman, ekstraksi mengirim 48–49 halaman (~22.000 token input), dan cukup sekali per versi dokumen.

**Kompatibilitas instalasi lama:** untuk setiap kategori, runtime memilih folder baru jika ada;
jika belum ada, runtime memakai folder lama (`dokumen/acuan/` atau `dokumen/rps_lama/`).
Jangan menaruh dokumen di kedua nama sekaligus; folder lama tidak digabung dengan folder baru.

## Ekspor dokumen

| Dokumen | Isi | Kertas |
|---|---|---|
| CPL | CPL per ranah (kode, rumusan, profil lulusan) | A4 tegak |
| Pemetaan | Matriks CPL × MK, jumlah MK per CPL, keterangan CPL | A4 mendatar |
| CPMK | Identitas MK, CPL dibebankan, CPMK | A4 tegak |
| Sub-CPMK | Identitas MK, CPMK, Sub-CPMK + indikator | A4 mendatar |
| RPS | Identitas, kolom tanda tangan, CPL, CPMK, Sub-CPMK, deskripsi, rencana 16 minggu, rekap bobot per CPMK, referensi | A4 mendatar |
| Dokumen kurikulum | CPL + matriks + RPS tiap MK (atau CPMK/Sub-CPMK jika RPS belum ada) | A4 mendatar |

Isi Word dan PDF disusun dari satu sumber (`app/Services/Ekspor/Dokumen.php`), jadi selalu sama.
Kolom `alasan` dan `catatan_revisi` dari LLM sengaja tidak ikut diekspor karena dokumen ini untuk dokumen resmi.
Isi *Program studi* dan *Fakultas/institusi* di Pengaturan agar muncul sebagai kop dokumen.

## Pengaman data

- **Uji coba** dijalankan di salinan uji coba (`storage/app/dry-run/`), jadi `output/` dan `index/` asli tidak tertimpa jawaban contoh.
  Salinan dibuat dari data asli saat uji coba pertama dan bertahan antar uji coba, sehingga alur bisa dicoba berurutan.
  Tombol *Salin ulang dari data asli* di menu Uji coba membuatnya ulang.
- Tombol *Jalankan* di Beranda/Hasil selalu memanggil Gemini dan nonaktif selama API key belum diisi.
- Sebelum tahap sungguhan menimpa hasil lama, berkas lama disalin ke `output/riwayat/<nama>_<waktu>.json`.
- Menyimpan revisi dari web menyalin versi sebelumnya ke `output/<nama>.json.bak`.
- Hanya satu tahap boleh berjalan dalam satu waktu.

## Kebutuhan

PHP 8.1+ (ekstensi pdo_sqlite), Composer, dan venv Python proyek RAG yang sudah terpasang
(`pip install -r ../requirements.txt`).

## Instalasi (sekali)

```bash
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate
```

Periksa bagian `RAG kurikulum` di `.env`:

```
RAG_PATH=..                              # folder rag_kurikulum.py
RAG_PYTHON=../venv/Scripts/python.exe    # python venv
RAG_TIMEOUT=1800                         # batas waktu satu tahap (detik)
```

## Menjalankan

Klik dua kali `mulai.bat`, atau jalankan dua perintah ini di dua terminal:

```bash
php artisan queue:work --timeout=1860 --tries=1
php artisan serve
```

Buka http://127.0.0.1:8000, isi API key di **Pengaturan**, lalu ikuti alur di Beranda.

Setelah mengubah kode PHP, jalankan `php artisan queue:restart` agar worker memuat kode baru.

## Catatan

- Aplikasi ini belum memiliki login. Jalankan hanya di komputer lokal/jaringan internal; jangan
  dibuka ke internet tanpa menambahkan autentikasi, karena halaman Pengaturan menyimpan API key.
- Berkas `.md` buatan skrip tidak ikut diperbarui saat revisi dari web; tampilan web selalu dibuat dari `.json`.
