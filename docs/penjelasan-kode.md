# Penjelasan Kode RAG Kurikulum, dengan Bahasa Bayi 🍼

Dokumen ini menjelaskan **setiap berkas kode buatan proyek ini**, dikelompokkan per baris
(misalnya "Baris 57–62"). Kode buatan proyek ini kira-kira 6.200 baris, jadi kalau dijelaskan
satu per satu tidak akan muat. Karena itu, baris yang bekerja bersama dijelaskan bersama,
tetapi tidak ada bagian yang dilewati.

Nomor baris berlaku untuk versi saat dokumen ini ditulis (commit `da32f3a`). Kalau kodenya
nanti berubah, nomornya bisa bergeser sedikit.

---

## 0. Cerita besarnya dulu

Bayangkan sebuah **dapur**:

- **Resep dari Ibu** = Landasan Kurikulum (`dokumen/landasan_kurikulum/`): aturan masak yang *selalu* dibaca.
- **Buku resep lama** = Referensi Pendukung (`dokumen/referensi_pendukung/`): banyak sekali, jadi dicari halaman yang
  penting saja (itulah **RAG**: *cari dulu, baru masak*).
- **Koki pintar** = Gemini (atau Groq / Qwen kalau Gemini sedang sibuk).
- **Masakan** = CPL → pemetaan → CPMK → Sub-CPMK → RPS, dimasak **berurutan** seperti tumpukan
  balok: balok atas berdiri di atas balok bawah.
- **Ibu pengecek** = kode validasi: mengecek masakan dengan aturan pasti, bukan dengan menebak.
- **Restoran** = aplikasi web Laravel (`web/`): tempat orang memesan, melihat, dan membawa pulang
  masakan (Word/PDF).

Ada dua bagian besar:

1. `rag_kurikulum.py`: **dapurnya** (Python). Semua masak-memasak terjadi di sini.
2. `web/`: **restorannya** (PHP/Laravel). Ia tidak memasak sendiri; ia menyuruh dapur memasak.

**Kompatibilitas instalasi lama:** untuk setiap kategori, runtime memilih folder baru jika ada;
jika belum ada, runtime memakai folder lama (`dokumen/acuan/` atau `dokumen/rps_lama/`).
Jangan menaruh dokumen di kedua nama sekaligus; folder lama tidak digabung dengan folder baru.

---

## 1. `rag_kurikulum.py`: dapur utama (1.092 baris)

### Bagian atas: keterangan dan alat

- **Baris 1–37**: Surat pengantar (*docstring*). Isinya cerita singkat: apa gunanya skrip ini,
  urutan tahapnya, dan cara menjalankannya dari terminal. Komputer tidak menjalankan bagian ini;
  ini untuk dibaca manusia.
- **Baris 39–49**: Mengambil **alat dapur** bawaan Python: `argparse` (membaca perintah dari
  terminal), `hashlib` (mengubah kata jadi angka acak), `json` (membaca/menulis data berbentuk
  kotak-kotak), `os` (melihat pengaturan komputer), `re` (mencari pola huruf), `sys` (berhenti
  dengan pesan), `time` (jam dan menunggu), `Counter` (menghitung), `datetime` (tanggal),
  `Path` (alamat berkas), `List` (tanda "ini daftar").
- **Baris 51–52**: Alat dari luar: `numpy` (kalkulator untuk deretan angka besar) dan `pydantic`
  (cetakan kue: memastikan jawaban koki punya bentuk yang benar).

### Konfigurasi: menaruh barang di rak

- **Baris 57**: `BASE`: "rumah kita adalah folder tempat skrip ini tinggal."
- **Baris 58–62**: Alamat rak-rak: `landasan_kurikulum` (Landasan Kurikulum), `referensi_pendukung`
  (Referensi Pendukung), `output` (hasil), `index` (catatan
  pencarian), `output/ekstraksi` (hasil pemecah dokumen).
- **Baris 64–68**: Nama koki utama (`gemini-3.8-flash`), koki cadangan (`gemini-3.5-flash`), dan
  seberapa lama koki boleh berpikir (`low`). Semuanya bisa diganti dari pengaturan komputer
  (variabel lingkungan).
- **Baris 72–86**: `CADANGAN`: daftar koki tetangga, **Groq** dan **Qwen**. Masing-masing punya
  kunci pintu (API key), nama, dan alamat rumah (base URL). Kalau kuncinya tidak ada, koki itu
  tidak dipanggil.
- **Baris 88–89**: `FILE_TOKEN`: buku catatan jajan (berapa token dipakai). `KONTEKS`: kertas
  kecil "sekarang sedang masak tahap apa, untuk mata kuliah apa", supaya ikut dicatat.
- **Baris 91–95**: Pengaturan pencarian: model penghafal (`gemini-embedding-2`), panjang setiap
  potongan teks (1.500 huruf), tumpang tindih antar potongan (200 huruf), dan jumlah potongan yang
  diambil (6).
- **Baris 97**: `DRY_RUN = False`: tombol "pura-pura masak". Kalau nyala, koki tidak dipanggil.

### Cetakan kue (skema jawaban)

Setiap tahap punya **cetakan**. Koki wajib menjawab sesuai bentuk cetakan, kalau tidak, ditolak.

- **Baris 103–113**: `CPL` dan `HasilCPL`: satu CPL punya kode, ranah, rumusan, profil lulusan
  terkait, dan alasan. `HasilCPL` = sekeranjang CPL.
- **Baris 115–126**: `PemetaanMK`: satu mata kuliah punya nama, SKS, semester, CPL yang
  dibebankan, bahan kajian, dan alasan.
- **Baris 128–140**: `CPMK`: kode, rumusan, CPL terkait, level Bloom (C1–C6), kata kerja.
  `HasilCPMK` juga punya catatan revisi.
- **Baris 142–153**: `SubCPMK`: anak dari CPMK, lengkap dengan indikator penilaian.
- **Baris 155–172**: `Pertemuan` (satu minggu kuliah) dan `RPS` (16 minggu + deskripsi + referensi).
- **Baris 174–229**: Cetakan untuk **pemecah dokumen**: `PLEkstrak`, `CPLEkstrak`, `BKEkstrak`,
  `MKEkstrak`, `CPMKEkstrak`. Setiap barang dicatat **halaman asalnya**. `HasilEkstraksi` =
  semuanya + catatan. `BerkasEkstraksi` = sama, ditambah nama berkas sumber dan halaman yang dipakai.

### Alat bantu berkas

- **Baris 233–250**: `baca_dokumen()`: membuka setiap berkas di sebuah folder. Berkas `.md`/`.txt`
  dibaca langsung; `.pdf` dibaca dengan `pypdf`. Hasilnya: daftar `{nama, isi}`.
- **Baris 252–254**: `slug()`: mengubah "Kecerdasan Buatan" jadi `kecerdasan_buatan`, supaya
  aman dipakai sebagai nama berkas.
- **Baris 256–263**: `simpan()`: menaruh masakan di dua piring: `.json` (untuk tahap berikutnya)
  dan `.md` (untuk dibaca manusia).
- **Baris 265–272**: `muat()`: mengambil piring `.json` tahap sebelumnya. Kalau belum ada, berhenti
  dan bilang "jalankan tahap sebelumnya dulu".

### Menelepon koki, dan kalau koki sibuk

- **Baris 278–280**: `ada_kunci_gemini()`: "punya kunci rumah Gemini atau tidak?"
- **Baris 282–291**: `client()`: membuka sambungan telepon ke Gemini, sekali saja lalu dipakai
  ulang. Kalau tidak ada kunci, berhenti dengan pesan.
- **Baris 293–300**: Dua jenis "aduh": `ServerSibuk` (koki sedang ramai) dan `KuotaHabis` (jatah
  hari ini habis, percuma ditelepon lagi).
- **Baris 302**: Kata-kata yang menandakan jatah **harian** habis, misalnya "PerDay" dan "(TPD)".
- **Baris 305–325**: `dengan_retry()`: "coba lagi". Kalau koki sibuk, tunggu 10 detik lalu coba
  lagi, lalu 20 detik, maksimal 3 kali. Kalau ternyata jatah harian habis, langsung menyerah
  supaya bisa pindah ke koki lain.

### Buku catatan jajan (token)

- **Baris 327–343**: `catat_token()`: setiap kali koki menjawab, tulis satu baris di buku jajan:
  jam, tahap, koki, model, token masuk/keluar/berpikir. Lalu cetak ringkasannya ke layar.
- **Baris 345–360**: `terpakai()`: menjumlah token seorang koki untuk hari ini / bulan ini /
  sepanjang masa, dengan membaca buku jajan.
- **Baris 362–377**: `cek_batas()`: kalau ada batas (misalnya 100.000 token per hari) dan sudah
  tercapai, bilang "jangan panggil koki ini lagi".

### Tahap index: memotong buku resep lama

- **Baris 380–393**: `pecah_chunk()`: memotong teks panjang per paragraf menjadi potongan
  ±1.500 huruf. Setiap potongan menyimpan 200 huruf ekor potongan sebelumnya, supaya ceritanya
  tidak terputus.
- **Baris 395–401**: `embed_tiruan()`: "sidik jari" palsu untuk mode pura-pura. Setiap kata
  diubah jadi angka lalu dijumlah ke sebuah vektor.
- **Baris 403–425**: `embed()`: sidik jari asli dari Gemini (deretan 768 angka per potongan),
  dikirim 50 potongan sekali jalan. Token-nya dicatat sebagai **perkiraan**, karena Gemini tidak
  memberi tahu jumlahnya. Di akhir, setiap vektor dinormalkan supaya bisa dibandingkan.
- **Baris 427–444**: `tahap_index()`: baca semua resep lama → potong → buat sidik jari → simpan
  ke `index/vektor.npy` (angka-angka) dan `index/chunks.json` (teksnya).

### Mencari halaman yang relevan (retrieval)

- **Baris 446–455**: `skor_kata_kunci()`: **cara cadangan** tanpa internet. Hitung seberapa sering
  kata pertanyaan muncul di setiap potongan. Kata yang langka dinilai lebih penting (TF-IDF).
- **Baris 457–480**: `cari()`: buka catatan index, lalu:
  - coba cari pakai sidik jari Gemini;
  - kalau Gemini tidak ada atau sedang rusak, pakai `skor_kata_kunci()`;
  - ambil 6 potongan terbaik, cetak nilainya, lalu gabungkan jadi satu teks konteks.

### Bicara dengan koki

- **Baris 483–497**: `INSTRUKSI_SISTEM`: surat aturan untuk koki: "kamu konsultan kurikulum OBE;
  patuhi Landasan Kurikulum; satu kata kerja terukur; jangan pakai *memahami*; jangan mengarang."
  Ada lubang `{acuan}` untuk diisi.
- **Baris 499–502**: `instruksi_sistem()`: mengisi lubang itu dengan **seluruh** Landasan Kurikulum.
- **Baris 504–508**: `daftar_penyedia()`: daftar antre koki: Gemini utama, Gemini cadangan, Groq,
  Qwen. Yang tidak punya kunci tidak masuk antrean.
- **Baris 510–534**: `panggil_gemini()`: menelepon Gemini dengan cetakan kue (`response_schema`),
  batas jawaban 65.536 token, dan tingkat berpikir. Catat token-nya, lalu kembalikan jawaban
  yang sudah dicetak.
- **Baris 536–543**: `ambil_json()`: membersihkan jawaban koki lain. Buang `<think>…</think>`
  dan bungkus ```` ``` ````, lalu ambil isi dari `{` sampai `}`.
- **Baris 545–573**: `panggil_openai()`: menelepon Groq/Qwen dengan bahasa "gaya OpenAI".
  Cetakan kue ditulis di dalam surat aturan (karena mereka tidak punya cetakan bawaan), kirim,
  catat token. Kalau jawabannya terpotong (`length`), tolak.
- **Baris 575–617**: `tanya_llm()`: **jantung dapur**:
  1. Siapkan surat aturan, simpan salinan prompt ke `output/prompt_<tahap>.txt`, cetak
     perkiraan panjangnya.
  2. Kalau mode pura-pura, kembalikan jawaban contoh.
  3. Kalau tidak ada koki sama sekali, berhenti.
  4. Coba koki satu per satu. Lewati yang sudah kena batas. Kalau sibuk, jatah habis, atau error,
     pindah ke koki berikutnya.
  5. Kalau semua gagal, lempar `ServerSibuk`.

### Ibu pengecek

- **Baris 620–621**: Daftar kata terlarang ("memahami", "mengetahui", …) dan empat ranah CPL.
- **Baris 624–631**: `periksa()`: mencetak daftar peringatan, atau "tidak ada masalah".
- **Baris 633–638**: `cek_kata_kerja()`: "apakah rumusan ini memakai kata terlarang?"

### Lima tahap masak

Polanya selalu sama: **ambil bahan → cari konteks → tanya koki → cek → simpan**.

- **Baris 641–666**: `tahap_cpl()`: cari catatan evaluasi kurikulum lama, minta 8–12 CPL untuk
  empat ranah, cek kata kerja dan ranah yang kosong, lalu simpan `1_cpl`.
- **Baris 668–705**: `tahap_pemetaan()`: muat CPL, minta setiap MK dibebani 2–4 CPL, buat tabel
  centang (matriks). Cek kode CPL yang salah dan CPL yang tidak dipakai. Simpan `2_pemetaan`.
- **Baris 707–714**: `ambil_pemetaan_mk()`: cari satu MK di pemetaan berdasarkan namanya.
- **Baris 716–753**: `tahap_cpmk()`: ambil CPL milik MK itu, minta 3–5 CPMK, lalu cek: kata
  kerja, CPL yang tidak dibebankan, CPL yang belum didukung. Simpan `3_cpmk_<mk>`.
- **Baris 755–784**: `tahap_subcpmk()`: pecah CPMK menjadi 10–14 Sub-CPMK beserta indikatornya.
  Cek induk yang salah dan CPMK yang belum dijabarkan. Simpan `4_subcpmk_<mk>`.
- **Baris 786–838**: `tahap_rps()`: susun 16 minggu (minggu 8 UTS, 16 UAS, total bobot 100%).
  Cek bobot, minggu yang hilang, dan Sub-CPMK yang tidak terpakai. Simpan `5_rps_<mk>`.

### Pemecah dokumen

- **Baris 844**: `POLA_KODE`: pola huruf untuk menemukan kode seperti `CPL01`, `BK 12`, `CPMK-3`.
- **Baris 846–848**: Surat aturan khusus: "salin apa adanya, jangan merancang."
- **Baris 850–860**: `berkas_sumber()`: mencari berkasnya dan memastikan formatnya PDF/MD/TXT.
- **Baris 862–868**: `baca_halaman()`: membaca teks setiap halaman PDF. Berkas MD/TXT dianggap
  satu halaman.
- **Baris 870–879**: `ringkas_rentang()`: `[1,2,3,5]` → `"1-3, 5"`.
- **Baris 881–896**: `urai_rentang()`: kebalikannya, `"1-3, 5"` → `[1,2,3,5]`, sambil memastikan
  angkanya masuk akal.
- **Baris 898–912**: `pindai()`: menghitung kode di setiap halaman, memilih halaman yang punya kode
  secara otomatis, dan menghitung halaman kosong.
- **Baris 914–917**: `tahap_pindai()`: mencetak hasil pindai sebagai JSON (dibaca oleh web).
- **Baris 919–949**: `validasi_ekstraksi()`: cek kode ganda, rujukan yang tidak ada (CPL ke PL,
  MK ke CPL/BK, CPMK ke MK/CPL), ranah aneh, kata terlarang, dan CPL yang tidak dipakai.
- **Baris 951–968**: `markdown_ekstraksi()`: menuliskan hasilnya sebagai tabel yang enak dibaca.
- **Baris 970–1010**: `tahap_ekstrak()`: pilih halaman, cek bukan hasil scan, rangkai teks dengan
  tanda `[Halaman n]`, minta koki menyalin datanya (berpikir *low*, tanpa Landasan Kurikulum supaya
  hemat), cek, lalu simpan ke `output/ekstraksi/`.

### Jawaban contoh dan tombol mulai

- **Baris 1015–1058**: `CONTOH_DRY_RUN`: jawaban pura-pura untuk setiap tahap, misalnya CPL contoh
  dan RPS 16 minggu "Basis Data", supaya alurnya bisa dicoba tanpa koki sungguhan.
- **Baris 1061–1092**: `main()`: **tombol mulai**:
  - baca perintah (`index`, `cpl`, …, `--mk`, `--berkas`, `--halaman`, `--dry-run`);
  - pastikan `--mk`/`--berkas` diisi kalau perlu;
  - isi `KONTEKS`, lalu jalankan fungsi tahap yang cocok;
  - kalau dihentikan dengan Ctrl+C atau semua koki gagal, tampilkan pesan yang ramah.

---

## 2. `web/`: restoran Laravel

### 2.1 Pengaturan dan pintu masuk

**`web/config/rag.php`** (45 baris)
- **Baris 1–12**: Fungsi kecil `$absolut`: mengubah alamat relatif (`..`) menjadi alamat lengkap.
- **Baris 14–24**: Alamat dapur (`RAG_PATH`), Python yang dipakai (`RAG_PYTHON`), nama skrip, dan
  batas waktu satu tahap (1.800 detik).
- **Baris 26–36**: Daftar tahap beserta labelnya, dan apakah tahap itu butuh nama MK.
- **Baris 38–44**: Nama folder dokumen (`landasan_kurikulum`, `referensi_pendukung`) beserta label
  Landasan Kurikulum dan Referensi Pendukung, dan folder sumber PDF (`arsip`).

**`web/routes/web.php`** (53 baris): **papan petunjuk jalan**. Setiap baris berkata "kalau orang
membuka alamat X, panggil petugas Y."
- Baris awal: `use …` = memperkenalkan para petugas (controller).
- Lalu kelompok alamat: Beranda (`/`), Dokumen, Proses (`/proses`), Pemecah (`/pemecah`),
  Uji coba, Hasil (`/hasil/...`), Ekspor (`/ekspor/{nama}/{format}`), Pengaturan, Token.
- `->where(...)` = penjaga pintu: hanya nama yang bentuknya benar yang boleh masuk, supaya tidak
  ada yang menyelinap ke folder lain.

**`web/mulai.bat`** (5 baris): pindah ke folder web, buka jendela **worker** (petugas dapur
antrean), lalu nyalakan server web di port 8000.

### 2.2 Model dan basis data

**`web/app/Models/Run.php`** (58 baris): satu **kartu pesanan**.
- **Baris 9–15**: Kolom yang boleh diisi (tahap, MK, berkas, halaman, uji coba?, status, log,
  prompt, …) dan cara membaca kolom tanggal/boolean.
- **Baris 17–20**: `scopeAktif`: "pesanan yang masih antri atau sedang dimasak."
- **Baris 22–29**: `label`: judul kartu, misalnya "Tahap 3 · CPMK — Kecerdasan Buatan".
- **Baris 31–34**: `selesai`: sudah selesai atau gagal?
- **Baris 36–45**: `durasi`: lama memasak, misalnya "1m 20d".
- **Baris 47–58**: `peringatan`: memungut baris "PERINGATAN VALIDASI" dari log.

**Migrasi** (`web/database/migrations/2026_*`): **cetak biru laci**.
- `create_jobs_table`: laci antrean pesanan (bawaan Laravel untuk worker).
- `create_runs_table`: laci kartu pesanan: kolom tahap, mk, dry_run, status, log, exit_code,
  waktu mulai dan selesai. `down()` = cara membongkar laci itu lagi.
- `tambah_prompt_ke_runs`: menambah kolom `prompt` (salinan surat ke koki).
- `tambah_berkas_ke_runs`: menambah kolom `berkas` dan `halaman` untuk pemecah dokumen.

### 2.3 Para pembantu (Services)

**`Rag.php`** (402 baris): **penjaga gudang dapur**. Ia tahu letak semua berkas Python.
- **Baris 14–21**: Daftar tetap: kata terlarang, ranah, ekstensi yang boleh, urutan prasyarat
  tahap.
- **Baris 24–33**: `__construct`/`base()`: gudang mana yang dipakai, yang asli atau salinan uji
  coba, lalu membangun alamat lengkap.
- **Baris 35–79**: `skripAda`, `folderDokumen`, `daftarDokumen`, `pathDokumen`: melihat isi rak
  dokumen, dan menolak nama berkas yang mencoba keluar folder (`../`).
- **Baris 81–124**: Rak PDF sumber: `folderSumber`, `daftarSumber`, `pathSumber` (aman), dan
  `berkasRelatif`.
- **Baris 126–139**: `cadangkan()`: memotret hasil lama ke `output/riwayat/` sebelum ditimpa.
- **Baris 141–161**: `statusIndex()`: "sudah ada index? berapa potongan? sudah basi karena ada
  dokumen baru?"
- **Baris 163–215**: `slug`, `namaHasil` (nama berkas tiap tahap), `pathHasil` (aman), `adaHasil`,
  `muat`, `teksHasil`.
- **Baris 217–238**: `simpanTeks()`: menyimpan JSON hasil revisi. Cek dulu JSON-nya benar dan
  punya kunci yang tepat, buat cadangan `.bak`, baru simpan.
- **Baris 240–256**: `daftarMk()` dan `cariMk()`: daftar mata kuliah dari pemetaan, plus status
  CPMK/Sub-CPMK/RPS-nya masing-masing.
- **Baris 258–283**: `cekPrasyarat()`: "boleh masak tahap ini sekarang? index sudah ada? tahap
  sebelumnya sudah ada?"
- **Baris 285–402**: **Ibu pengecek versi PHP**: `cekKataKerja`, `validasiCpl`, `validasiPemetaan`,
  `validasiCpmk`, `validasiSubCpmk`, `validasiRps`. Aturannya sama dengan versi Python, jadi
  hasil yang diedit tangan pun tetap dicek.

**`Sandbox.php`** (87 baris): **dapur mainan** untuk uji coba.
- **Baris 16–43**: Lokasinya `storage/app/dry-run`, penanda `.dibuat`, kapan dibuat, dan "gudang"
  versi mainan.
- **Baris 45–64**: `buat()`: hapus dapur mainan lama, salin dokumen, index, dan hasil dari dapur
  asli.
- **Baris 66–75**: `salinSumber()`: menyalin satu PDF untuk dicoba dipecah.
- **Baris 77–87**: `siapkan()`: kalau belum ada, buat dulu, lalu salin skrip terbaru ke dalamnya.

**`Pengaturan.php`** (129 baris): **kotak kunci dan buku menu**.
- **Baris 15–44**: Tempat simpan (`pengaturan.json`), daftar penyedia beserta link ambil key,
  periode batas, dan nilai bawaan (nama model, base URL, batas, kop dokumen).
- **Baris 46–51**: `semua()`: baca berkas, isi yang kosong dengan nilai bawaan.
- **Baris 53–79**: `apiKey()`: buka kunci yang tersimpan terenkripsi. Kalau tidak ada, lihat
  pengaturan komputer. `apiKeyTersamar()` menampilkan `••••••••abcd`.
- **Baris 81–88**: `adaKeyLlm()`: "minimal ada satu koki yang punya kunci?"
- **Baris 90–102**: `simpan()`: gabungkan nilai baru, enkripsi kunci baru, hapus kunci yang
  diminta dihapus.
- **Baris 104–129**: `envProses()`: menyiapkan **tas bekal** untuk dapur Python: semua kunci,
  model, batas, dan pengaturan bahasa (UTF-8).

**`PemakaianToken.php`** (172 baris): **pembaca buku jajan**.
- **Baris 21–43**: `path()` dan `semua()`: baca `pemakaian_token.jsonl` baris per baris (sekali
  per permintaan), lewati baris rusak, ubah jamnya ke WITA.
- **Baris 45–58**: `dalamPeriode()`: saring hari ini, bulan ini, atau semua.
- **Baris 60–83**: `bar()`: data untuk bar di sidebar: per koki, berapa terpakai, batasnya, persen.
- **Baris 85–136**: `totalHariIni`, `perHari` (14 hari terakhir per koki), `perTahap`, `perModel`.
- **Baris 138–147**: `untukRun()` (jajan satu pesanan) dan `terbaru()` (catatan paling baru).
- **Baris 149–161**: `ringkas()`: 12.900 → "12,9 rb", 4.200.000 → "4,2 jt".
- **Baris 163–172**: `tingkat()`: warna meter: aman, ⚠ hampir habis (≥80%), ⛔ batas tercapai.

**`DaftarModel.php`** (147 baris): **menu pilihan koki** untuk dropdown.
- **Baris 18–26**: Daftar bawaan, dan kata-kata model yang bukan untuk teks (suara, gambar,
  embedding).
- **Baris 36–53**: `untuk()`: pakai daftar dari penyedia kalau ada, kalau tidak pakai bawaan.
  Model yang sedang dipakai selalu ikut ditampilkan.
- **Baris 55–100**: `perbarui()`: telepon penyedia ("model apa saja yang kamu punya?"), saring
  yang bukan teks (dan Gemma untuk Gemini), lalu simpan ke `storage/app/model/`.
- **Baris 102–147**: `bacaCache` (daftar lama dianggap basi kalau alamatnya sudah berganti),
  `bukanTeks`, `ujiTanpaDaftar` (kirim "ping" kalau penyedia tidak punya daftar model),
  `pesanGagal`.

**`Ekstraksi.php`** (327 baris): **pengurus hasil pemecah dokumen**.
- **Baris 17–64**: Lima bagian data; `path`/`muat`/`teks`. `normal()` melengkapi kolom yang
  hilang supaya halaman tidak rusak.
- **Baris 65–105**: `daftar()` (semua hasil ekstraksi) dan `simpanTeks()` (revisi JSON, dengan
  cadangan).
- **Baris 107–131**: `pindai()`: menyuruh Python memindai PDF, lalu menyimpan hasilnya sebagai
  cache per versi berkas.
- **Baris 133–191**: `validasi()`: pengecek versi PHP dari `validasi_ekstraksi`.
- **Baris 193–275**: `keAcuan`/`markdownAcuan`: menulis PL, CPL, BK, dan MK sebagai **Landasan
  Kurikulum** ringkas. `keRag`/`markdownRag`: menulis CPMK **satu paragraf per MK** ke `referensi_pendukung`,
  supaya pencarian mengambil CPMK satu MK utuh.
- **Baris 277–307**: `keCpl`/`kePemetaan`: memakai hasil ekstraksi langsung sebagai hasil Tahap 1/2.
- **Baris 309–327**: `mkTerlepas()` (MK yang sudah punya CPMK tapi namanya hilang) dan
  `tulisHasil()` (cadangkan dulu, baru tulis).

**`Ekspor/Dokumen.php`** (388 baris): **penata piring** untuk Word/PDF. Ia menyusun isi dokumen
sebagai "balok netral" (judul, paragraf, tabel, daftar, kolom tanda tangan), supaya Word dan PDF
isinya sama persis.
- **Baris 33–56**: `buat()`: memilih dokumen sesuai namanya (CPL, pemetaan, CPMK, Sub-CPMK, RPS,
  kurikulum lengkap).
- **Baris 58–151**: Resep tiap dokumen: `cpl`, `pemetaan` (A4 mendatar), `cpmk`, `subcpmk`,
  `rps`, dan `kurikulum` (semua digabung, dengan halaman baru di antaranya).
- **Baris 153–233**: Balok penyusun: tabel CPL per ranah, matriks centang ✓ beserta jumlahnya,
  CPL yang dibebankan, dan CPMK + Sub-CPMK.
- **Baris 235–279**: `blokRps()`: identitas, kolom tanda tangan, CPL, CPMK, Sub-CPMK, deskripsi,
  tabel 16 minggu (UTS/UAS disorot), rekap bobot, referensi.
- **Baris 281–312**: `rekapBobot()`: menjumlah bobot per CPMK lewat Sub-CPMK. UTS/UAS dan kode
  yang tidak dikenal dipisah.
- **Baris 314–388**: Helper: identitas MK, tabel CPMK/Sub-CPMK, `kerangka` (judul, kop, tanggal
  WITA, nama berkas), `judul`, `tabel`, `angka` (2,86 bukan 2.857142).

**`Ekspor/PenulisWord.php`** (173 baris): **tukang cetak Word**.
- **Baris 14–18**: Warna garis, kepala tabel, sorotan, dan margin 2 cm.
- **Baris 23–64**: `tulis()`: buat dokumen, gaya judul, kertas tegak/mendatar, kaki halaman
  "Halaman X dari Y", lalu sampul dan setiap balok, simpan ke berkas sementara.
- **Baris 66–79**: `sampul()`: kop, judul besar, subjudul, tanggal bergaris bawah.
- **Baris 81–134**: `blok()`: menerjemahkan setiap jenis balok jadi Word (judul, paragraf, halaman
  baru, daftar bernomor, tabel info, kolom tanda tangan).
- **Baris 136–173**: `tabel()`: lebar kolom sebanding bobot, kepala tabel berulang di setiap
  halaman, baris tidak terbelah, sorotan, sel berbutir (•).

### 2.4 Petugas dapur antrean (Job)

**`Jobs/JalankanTahap.php`** (135 baris): **kurir** antara restoran dan dapur.
- **Baris 22–33**: Ia anggota antrean (`ShouldQueue`), hanya dicoba sekali, dan batas waktunya
  sedikit lebih lama dari batas tahap.
- **Baris 35–95**: `handle()`:
  1. Tandai kartu "berjalan".
  2. Uji coba → masak di dapur mainan. Sungguhan → potret hasil lama dulu.
  3. Susun perintah `python rag_kurikulum.py <tahap> --mk … --berkas … --halaman … [--dry-run]`.
  4. Jalankan, dan setiap ada tulisan baru, simpan ke log (maksimal tiap 0,5 detik) supaya
     layar bisa menampilkannya langsung.
  5. Selesai → simpan log, prompt, kode keluar, status.
- **Baris 97–107**: `bacaPrompt()`: ambil `prompt_<tahap>.txt`, tapi hanya kalau ditulis oleh
  proses ini (bukan sisa proses lama).
- **Baris 109–124**: `cadangkanHasil()`: potret hasil yang akan ditimpa.
- **Baris 126–135**: `failed()`: kalau kurir jatuh, tulis "gagal" dan pesan errornya.

### 2.5 Pelayan (Controllers)

- **`Controller.php`** (12 baris): induk semua pelayan, bawaan Laravel.
- **`DashboardController.php`** (30 baris): mengumpulkan semua status untuk Beranda: ada skrip,
  ada key, index, jumlah dokumen, CPL, pemetaan, peringatan, daftar MK, 5 proses terakhir.
- **`DokumenController.php`** (66 baris): `index` (daftar dokumen per folder), `store` (unggah:
  hanya md/txt/pdf, nama dibersihkan), `show` (buka berkas), `destroy` (hapus).
- **`RunController.php`** (116 baris): **kasir pesanan**.
  - Baris 15–18 `index`: riwayat.
  - Baris 20–74 `store`: periksa semua syarat (skrip ada, tidak ada pesanan lain yang berjalan,
    ada key, index butuh Gemini, berkas dan halaman pemecah valid, prasyarat tahap di dapur asli
    atau mainan), buat kartu, kirim ke antrean.
  - Baris 76–84 `show`: halaman log + token.
  - Baris 86–94 `status`: data kecil untuk diperiksa ulang tiap 1,5 detik.
  - Baris 96–104 `cancel`: batalkan yang masih antri.
  - Baris 106–116 `tautanHasil`: link "Lihat hasil".
- **`HasilController.php`** (114 baris): `cpl`, `pemetaan`, `mk` (tab CPMK/Sub-CPMK/RPS + validasi),
  `edit`/`update` (revisi JSON), `unduh`, `urlKembali` (kembali ke halaman yang tepat setelah simpan).
- **`EksporController.php`** (40 baris): minta `Dokumen` menyusun isi. Untuk `docx` → minta
  `PenulisWord` mencetak lalu unduh. Untuk `pdf` → dompdf mencetak dari template, menambah nomor
  halaman (dengan karakter yang pasti ada di font), lalu tampilkan.
- **`PemecahController.php`** (149 baris): `index` (daftar PDF + hasilnya), `store` (unggah),
  `pindai` (halaman pilih halaman), `hasil` (review + perkiraan token Landasan Kurikulum), `edit`/`update`,
  `unduh`, `terapkan` (simpan ke Landasan Kurikulum, Referensi Pendukung, Tahap 1, atau Tahap 2 sesuai centang).
- **`UjiCobaController.php`** (56 baris): `index`: menghitung tahap mana yang bisa dicoba di dapur
  mainan, dan MK mana yang siap. `reset`: buat ulang dapur mainan.
- **`PengaturanController.php`** (80 baris): `edit` (tampilkan form + daftar model), `update`
  (bersihkan angka "1.000.000", validasi: model harus dari daftar, simpan), `uji` (tombol "Uji
  koneksi & muat model").
- **`TokenController.php`** (50 baris): menyiapkan semua angka untuk halaman Pemakaian token;
  `skalaBulat()` membulatkan puncak grafik ke 1/2/2,5/5 × 10ⁿ supaya garis bantunya rapi.

### 2.6 Penyedia layanan

**`Providers/AppServiceProvider.php`** (40 baris)
- **Baris 14–19** `register()`: Rag, Pengaturan, dan PemakaianToken dibuat **satu saja** per
  permintaan (singleton), supaya tidak membaca berkas berulang-ulang.
- **Baris 21–40** `boot()`: memberi bekal ke tampilan: daftar MK dan bar token untuk sidebar.
  Untuk tombol "Jalankan", pesanan aktif dan status key dihitung **sekali** per permintaan.

### 2.7 Tampilan (Blade): wajah restoran

Blade = HTML yang bisa diselipi `{{ nilai }}`, `@if`, `@foreach`. Di sini dijelaskan per bagian,
tanpa nomor baris.

- **`layouts/app.blade.php`** (82): bingkai semua halaman: menu samping (dengan sorotan halaman
  aktif), **bar token** di bawah menu, pita "sedang berjalan", pesan sukses/error, lalu isi halaman.
- **`dashboard.blade.php`** (138): judul + tombol ekspor kurikulum lengkap, peringatan (skrip/key),
  4 kotak angka, kartu tahap prodi (index, CPL, pemetaan), tabel 60 MK dengan tombol tahap 3–5,
  proses terakhir.
- **`partials/jalankan.blade.php`** (11): satu tombol "Jalankan" (mati kalau tidak ada key atau ada
  pesanan berjalan; minta konfirmasi kalau hasil lama akan ditimpa).
- **`partials/peringatan.blade.php`** (9): kotak kuning daftar peringatan, atau kotak hijau "aman".
- **`partials/pilih-model.blade.php`** (10): dropdown model. Kalau nilai yang dikirim ditolak,
  kembali ke model yang tersimpan.
- **`dokumen/index.blade.php`** (83): status index, form unggah, tabel Landasan Kurikulum dan Referensi Pendukung.
- **`hasil/cpl.blade.php`** (52), **`hasil/pemetaan.blade.php`** (72), **`hasil/mk.blade.php`**
  (142): tabel hasil, peringatan, tombol revisi/unduh/ekspor (`hasil/_aksi.blade.php`, 7).
  Halaman MK punya tiga tab, dan di RPS baris UTS/UAS disorot.
- **`hasil/edit.blade.php`** (52): kotak teks JSON + skrip kecil: cek JSON valid saat mengetik,
  Tab = 2 spasi, tombol Rapikan, konfirmasi kalau JSON rusak.
- **`runs/index.blade.php`** (15), **`runs/_tabel.blade.php`** (22), **`runs/_status.blade.php`** (5):
  riwayat proses dan lencana status berwarna.
- **`runs/show.blade.php`** (134): log hitam, tabel token proses ini, prompt yang bisa dibuka +
  tombol Salin. Skripnya bertanya ke server tiap 1,5 detik, lalu memuat ulang halaman saat
  selesai.
- **`uji-coba.blade.php`** (135): penjelasan uji coba, form tahap + MK (MK yang belum siap
  dimatikan), status dapur mainan, tombol salin ulang, riwayat uji coba.
- **`pemecah/index.blade.php`** (65): alur 4 langkah, unggah, tabel PDF sumber.
- **`pemecah/pindai.blade.php`** (131): kotak-kotak nomor halaman (biru = ada kode) yang bisa
  diklik, isian rentang halaman. Skripnya menyelaraskan kotak ↔ teks dan menghitung perkiraan
  token langsung (karakter ÷ 4 + 600).
- **`pemecah/hasil.blade.php`** (148) + **`pemecah/_tabel.blade.php`** (19): tabel PL, CPL, BK,
  MK, CPMK yang bisa dilipat, catatan, peringatan, dan form Terapkan dengan perkiraan token Landasan Kurikulum.
- **`pengaturan.blade.php`** (199): satu kartu per penyedia (key, dropdown model, base URL, batas +
  periode, tombol Uji koneksi), kop dokumen, info lingkungan. Skripnya mengisi ulang dropdown dari
  jawaban server.
- **`token.blade.php`** (243): 4 kotak angka, tabel kuota + meter, grafik kolom bertumpuk 14 hari
  (tooltip saat disorot), tabel per tahap/model, panggilan terbaru.
- **`ekspor/pdf.blade.php`** (105): template PDF. Gaya cetak (DejaVu Sans, header tabel berulang)
  dan penerjemah balok netral ke HTML.

### 2.8 `web/public/css/app.css` (223 baris): baju restoran

- **Baris 1–67**: Warna (`--bg`, `--brand`, …), versi gelap untuk mode malam, warna penyedia
  (biru Gemini, oranye Groq, hijau Qwen), dan dasar huruf.
- **Baris 68–95**: Kerangka: menu samping lengket, isi utama, dan tata letak HP (lebar < 860 px).
- **Baris 96–172**: Komponen: panel, grid kotak, tombol, lencana, kotak pesan, tabel, tab, form,
  log hitam, titik berkedip.
- **Baris 173–191**: Pemecah: kotak nomor halaman, panel lipat, pilihan centang.
- **Baris 192–223**: Token: kunci warna, meter (track lebih muda dari isinya), bar sidebar, kotak
  angka, legenda, grafik kolom (≤ 24 px, sudut atas membulat 4 px, jarak 2 px), tooltip.

---

## 3. Berkas bawaan Laravel (tidak ditulis khusus untuk proyek ini)

Berkas-berkas ini adalah **perabot standar restoran** yang datang bersama Laravel 10. Proyek ini
hampir tidak mengubahnya, jadi cukup diketahui gunanya:

- `web/artisan`: tombol perintah Laravel (`php artisan serve`, `migrate`, `queue:work`).
- `web/bootstrap/app.php`: menyalakan aplikasi.
- `web/config/*.php` (app, auth, cache, database, queue, …): pengaturan bawaan. Yang diubah proyek
  ini hanya `app.php` (zona waktu WITA) dan `queue.php` (`retry_after` lebih lama supaya tahap
  panjang tidak diulang).
- `web/app/Http/Kernel.php` + `Middleware/*`: satpam permintaan (CSRF, rapikan teks, cookie
  terenkripsi, …).
- `web/app/Models/User.php`, `create_users_table`, `password_reset`, `personal_access_tokens`,
  `failed_jobs`, `UserFactory`, `DatabaseSeeder`: perlengkapan login. Belum dipakai, karena
  aplikasi ini belum punya login.
- `web/app/Providers/*ServiceProvider.php` (selain App): penyedia layanan bawaan
  (auth, event, route).
- `web/app/Console/Kernel.php`, `web/routes/console.php`, `api.php`, `channels.php`: perintah
  terjadwal, API, dan broadcast. Belum dipakai.
- `web/tests/*`: contoh tes bawaan.
- `web/composer.json`, `package.json`, `vite.config.js`: daftar pustaka PHP (termasuk dompdf dan
  PhpWord yang ditambahkan proyek ini) dan alat frontend (tidak dipakai, karena CSS ditulis manual).

---

## 4. Ringkasan untuk bayi 👶

1. Kamu menekan tombol di **restoran** (web).
2. **Kasir** (`RunController`) membuat kartu pesanan dan menaruhnya di **antrean**.
3. **Kurir** (`JalankanTahap`) membawa pesanan ke **dapur** (`rag_kurikulum.py`).
4. Dapur **mencari** resep lama (`cari`), **bertanya ke koki** (`tanya_llm`: Gemini → Groq →
   Qwen), **mengecek** (`periksa`), lalu **menaruh** hasilnya di piring (`output/*.json`).
5. Restoran menampilkan hasilnya, mengizinkanmu **merevisi**, lalu **membungkus** jadi Word/PDF.
6. Setiap jajan token dicatat, dan bar di samping memberi tahu kalau uang jajan hampir habis.
