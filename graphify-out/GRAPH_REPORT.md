# Graph Report - rag_kurikulum  (2026-10-12)

## Corpus Check
- Corpus is ~49,517 words - fits in a single context window. You may not need a graph.

## Summary
- 933 nodes · 1761 edges · 90 communities (36 shown, 54 thin omitted)
- Extraction: 88% EXTRACTED · 12% INFERRED · 1% AMBIGUOUS · INFERRED: 206 edges (avg confidence: 0.84)
- Token cost: 314,600 input · 0 output

## Community Hubs (Navigation)
- Laravel Base Classes
- Pengaturan & Daftar Model
- Regulasi & Evaluasi Kurikulum 2026
- Composer Dependencies
- Ekspor Word/PDF
- Database Migrations
- Bahan Kajian 2026
- Pemakaian Token
- Python Imports
- Rag Service
- Pemecah Dokumen Web
- Profil Lulusan & CPL
- CPL Sikap & KU
- Kecerdasan Buatan Alignment
- Fitur RAG (README)
- Ekstraksi Dokumen (Python)
- App Service Provider
- Frontend Tooling
- CPL Pengetahuan & KK
- Pipeline Tahap Python
- Auth & Rate Limiting
- Panduan OBE Acuan
- LLM Fallback Calls
- HTTP Middleware Auth
- User Factory & Config
- Test Bootstrap
- Embedding & Penyedia
- Pipeline Bertahap Gemini
- Sub-CPMK Kecerdasan Buatan
- Struktur Mata Kuliah
- Dokumen Routes
- Event Provider
- Hasil Controller
- RPS Lama Basis Data
- Console Kernel
- User Model
- Indexing Dokumen
- View CPL
- View Mata Kuliah
- View Pemetaan
- Database Seeder
- Auth Provider
- Trust Hosts
- View Hasil Ekstraksi
- Unit Test
- Batas Token
- View Dashboard
- View Log Proses
- Encrypt Cookies
- HTTP Kernel
- Maintenance Middleware
- Trim Strings
- CSRF Middleware
- Signature Middleware
- View Pengaturan
- View Dokumen
- View Riwayat
- View Uji Coba
- Graphify Instructions
- View Edit JSON
- View Pemecah Index
- View Pilih Halaman
- Partial Tabel Proses
- View Token
- Pydantic

## God Nodes (most connected - your core abstractions)
1. `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` - 89 edges
2. `Rag` - 75 edges
3. `Buku Kurikulum S1 Ilmu Komputer UHO 2022-2026 (OBE-MBKM)` - 66 edges
4. `Ekstraksi` - 31 edges
5. `Pengaturan` - 31 edges
6. `APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024)` - 31 edges
7. `Dokumen` - 27 edges
8. `Run` - 26 edges
9. `ACM Computer Science Curricula 2023 (CS2023)` - 23 edges
10. `BK Wajib Informatika 2022 (BK01-BK19, CC2020 Landscape)` - 23 edges

## Surprising Connections (you probably didn't know these)
- `Validasi keselarasan di web` --semantically_similar_to--> `Validasi otomatis berbasis kode (bukan LLM)`  [INFERRED] [semantically similar]
  web/README.md → README.md
- `Revisi JSON di browser` --conceptually_related_to--> `Pipeline bertahap (index, CPL, pemetaan, CPMK, Sub-CPMK, RPS)`  [INFERRED]
  web/README.md → README.md
- `CPMK-1: Menerapkan konsep sistem cerdas, ruang keadaan, representasi pengetahuan (C3)` --semantically_similar_to--> `CPMK032 (CPL03, 2022): menerapkan metode/algoritma`  [INFERRED] [semantically similar]
  output/3_cpmk_kecerdasan_buatan.md → dokumen/rps_lama/kurikulum_ilkom_2022_ringkas.md
- `CPMK-2: Menganalisis algoritma pencarian heuristik dan penalaran logika (C4)` --semantically_similar_to--> `CPMK041 (CPL04, 2022): menganalisis persoalan computing kompleks`  [INFERRED] [semantically similar]
  output/3_cpmk_kecerdasan_buatan.md → dokumen/rps_lama/kurikulum_ilkom_2022_ringkas.md
- `Pipeline bertahap (index, CPL, pemetaan, CPMK, Sub-CPMK, RPS)` --conceptually_related_to--> `Hierarki capaian pembelajaran (Profil Lulusan > CPL > CPMK > Sub-CPMK)`  [INFERRED]
  README.md → dokumen/acuan/01_panduan_obe_ringkas.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Rantai keselarasan OBE Kecerdasan Buatan (PL04 -> CPL03/CPL08 -> CPMK -> Sub-CPMK)** — dokumen_acuan_02_profil_lulusan_dan_kurikulum_pl04, dokumen_acuan_02_profil_lulusan_dan_kurikulum_cpl03, dokumen_acuan_02_profil_lulusan_dan_kurikulum_cpl08, output_3_cpmk_kecerdasan_buatan_cpmk_1, output_3_cpmk_kecerdasan_buatan_cpmk_2, output_3_cpmk_kecerdasan_buatan_cpmk_3, output_4_subcpmk_kecerdasan_buatan_subcpmk_kecerdasan_buatan [EXTRACTED 1.00]
- **Pipeline generasi bertahap CPL -> pemetaan -> CPMK -> Sub-CPMK -> RPS** — readme_tahap_1_cpl, readme_tahap_2_pemetaan, readme_tahap_3_cpmk, readme_tahap_4_subcpmk, readme_tahap_5_rps [EXTRACTED 1.00]
- **Validasi deterministik kaidah OBE (kata kerja terukur, keselarasan, ketentuan RPS)** — readme_validasi_otomatis, web_readme_validasi_keselarasan, dokumen_acuan_01_panduan_obe_ringkas_kaidah_perumusan, dokumen_acuan_01_panduan_obe_ringkas_keselarasan_konstruktif, dokumen_acuan_01_panduan_obe_ringkas_ketentuan_rps [INFERRED 0.85]
- **OBE alignment chain 2026: PL -> CPL -> BK -> MK -> CPMK -> RPS** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl01, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__bk12, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__mk_pemrograman_algoritma, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpmk_cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__rencana_pembelajaran_semester [INFERRED 0.85]
- **Coastal/rural (pesisir-pedesaan) specialisation thread** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__visi_prodi_2030, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl04, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl08, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl09, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl10 [INFERRED 0.85]
- **Curriculum quality assurance system (PPEPP, LPPMP-UJM-TMJM, CPL measurement)** — dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_siklus_ppepp, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_hierarki_penjaminan_mutu_lppmp_ujm_tmjm, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_spmi_spme, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_sistem_pengukuran_cpl_uho, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_rubrik_dan_portofolio_penilaian [INFERRED 0.85]

## Communities (90 total, 54 thin omitted)

### Community 0 - "Laravel Base Classes"
Cohesion: 0.06
Nodes (9): {closure#1}(), Handler, Controller, DashboardController, RunController, UjiCobaController, JalankanTahap, Run (+1 more)

### Community 1 - "Pengaturan & Daftar Model"
Cohesion: 0.05
Nodes (5): PengaturanController, {closure#3}(), DaftarModel, {closure#1}(), Pengaturan

### Community 2 - "Regulasi & Evaluasi Kurikulum 2026"
Cohesion: 0.07
Nodes (46): Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO, Panduan Penyusunan Kurikulum Pendidikan Tinggi 2024, Permendikbudristek No. 48 Tahun 2023 Akomodasi Peserta Didik Disabilitas, Permendikbudristek No. 50 Tahun 2024 Ijazah dan Sertifikat, Permendikbudristek No. 53 Tahun 2023 Penjaminan Mutu Dikti, Permendiktisaintek No. 21 Tahun 2025 Statuta UHO, Permendiktisaintek No. 39 Tahun 2025 Penjaminan Mutu Pendidikan Tinggi, Permendiktisaintek No. 4 Tahun 2025 Organisasi dan Tata Kerja UHO (+38 more)

### Community 3 - "Composer Dependencies"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+38 more)

### Community 4 - "Ekspor Word/PDF"
Cohesion: 0.13
Nodes (3): EksporController, Dokumen, PenulisWord

### Community 5 - "Database Migrations"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}() (+2 more)

### Community 6 - "Bahan Kajian 2026"
Cohesion: 0.19
Nodes (34): ACM Computer Science Curricula 2023 (CS2023), APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024), BK01 (2026) Society, Ethics and Professionalism, BK02 (2026) Security Technology and Implementation, BK03 (2026) Project Management, BK04 (2026) User Experience Design, BK05 (2026) Software Development Fundamentals, BK06 (2026) Data Management (+26 more)

### Community 7 - "Pemakaian Token"
Cohesion: 0.09
Nodes (3): TokenController, {closure#7}(), PemakaianToken

### Community 8 - "Python Imports"
Cohesion: 0.09
Nodes (15): BKEkstrak, CPL, CPLEkstrak, CPMK, CPMKEkstrak, HasilCPL, HasilCPMK, HasilPemetaan (+7 more)

### Community 10 - "Pemecah Dokumen Web"
Cohesion: 0.10
Nodes (3): {closure#1}(), PemecahController, Ekstraksi

### Community 11 - "Profil Lulusan & CPL"
Cohesion: 0.17
Nodes (25): BK22 (2026) Metodologi (BK Umum), PL01 (2026) Analisis persoalan computing & solusi organisasi, PL03 (2026) Berpikir logis-kritis untuk masalah nyata pesisir dan pedesaan, PL04 (2026) Penerapan Artificial Intelligence di wilayah pesisir dan pedesaan, Unsur Profesi Lulusan 2026 (Data Management, Software Dev, IT Mobility/IoT, AI Engineer, Instruktur/Asisten Peneliti, IT Security), APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022, BK33 (2022) Metodologi Penelitian (Wajib Umum), CPL02 (2022) Sikap profesional & respon isu pesisir/pedesaan [Sikap] (+17 more)

### Community 12 - "CPL Sikap & KU"
Cohesion: 0.17
Nodes (22): BK21 (2026) Pengembangan Diri (Softskill), CPL01 (2026) Ketaqwaan, jiwa Pancasila, kesadaran berbangsa [Sikap], CPL02 (2026) Sikap profesional, etika profesi, tim multidisiplin, belajar sepanjang hayat [Sikap], CPL06 (2026) Komunikasi lisan/tulis & kerja tim [KU], CPL07 (2026) Deskripsi saintifik/publikasi ilmiah [KU], CPL SN-Dikti Keterampilan Umum KU1-KU13, CPL SN-Dikti Sikap S1-S10, CPMK011-013 (2026) ketaqwaan, norma hukum, disiplin (+14 more)

### Community 13 - "Kecerdasan Buatan Alignment"
Cohesion: 0.19
Nodes (19): Buku Kurikulum INFOKOM APTIKOM v2.0 (2024), BK18 Artificial Intelligence, CPL03 (Pengetahuan): cara kerja sistem komputer dan penerapan algoritma, CPL08 (Keterampilan Khusus): implementasi metode/algoritma di wilayah pesisir dan pedesaan, Kurikulum S1 Ilmu Komputer UHO draf 2026 (KPT-OBE-MBKM), MK12 Kecerdasan Buatan (3 SKS, semester 3), PL04: aplikasi Artificial Intelligence di wilayah pesisir dan pedesaan, BK18 Intelligent Systems (2022) (+11 more)

### Community 14 - "Fitur RAG (README)"
Cohesion: 0.14
Nodes (13): Mode --dry-run (prompt disimpan ke output/prompt_*.txt), Log pemakaian token (output/pemakaian_token.jsonl), Pemecah dokumen kurikulum (pindai, ekstrak), RAG Perancangan Kurikulum OBE (CPL, CPMK, Sub-CPMK, RPS), httpx, pypdf, robots.txt (allow all crawlers), Ekspor Word/PDF dari satu sumber (Dokumen.php) (+5 more)

### Community 15 - "Ekstraksi Dokumen (Python)"
Cohesion: 0.16
Nodes (11): baca_halaman(), berkas_sumber(), BerkasEkstraksi, HasilEkstraksi, markdown_ekstraksi(), pindai(), ringkas_rentang(), tahap_ekstrak() (+3 more)

### Community 16 - "App Service Provider"
Cohesion: 0.14
Nodes (3): AppServiceProvider, {closure#2}(), BroadcastServiceProvider

### Community 17 - "Frontend Tooling"
Cohesion: 0.13
Nodes (12): axios, laravel-vite-plugin, vite, devDependencies, axios, laravel-vite-plugin, vite, private (+4 more)

### Community 19 - "CPL Pengetahuan & KK"
Cohesion: 0.22
Nodes (14): CPL03 (2026) Cara kerja sistem komputer & penerapan algoritma/metode [Pengetahuan], CPL05 (2026) Desain & simulasi aplikasi teknologi multi-platform [Pengetahuan/KK], CPL09 (2026) Aplikasi interaktif web/mobile untuk pesisir dan pedesaan [KK], CPL10 (2026) Aplikasi computing multi-platform untuk pesisir dan pedesaan [KK], CPL Keterampilan Khusus KK1-KK10, CPL Pengetahuan P1-P7, CPMK031-032 (2026) cara kerja sistem komputer, penerapan algoritma, CPMK051-052 (2026) konsep teoritis untuk desain & simulasi multi-platform (+6 more)

### Community 20 - "Pipeline Tahap Python"
Cohesion: 0.37
Nodes (14): ambil_pemetaan_mk(), cari(), cek_kata_kerja(), main(), muat(), periksa(), simpan(), slug() (+6 more)

### Community 21 - "Auth & Rate Limiting"
Cohesion: 0.18
Nodes (3): RedirectIfAuthenticated, {closure#1}(), RouteServiceProvider

### Community 22 - "Panduan OBE Acuan"
Cohesion: 0.22
Nodes (10): 1 SKS = 50 menit tatap muka + 60 menit terstruktur + 60 menit mandiri, Ketentuan RPS (16 minggu, UTS minggu 8, UAS minggu 16, bobot 100%), KKNI level 6 (sarjana, C4-C6), Ringkasan Panduan Penyusunan Kurikulum OBE, SN-Dikti, Taksonomi Bloom revisi (C1-C6), Ketentuan RPS di UHO (SCL, rubrik, portofolio, SPADA UHO), Catatan evaluasi RPS Basis Data 2022 (memahami tidak terukur, penilaian 70% ujian) (+2 more)

### Community 23 - "LLM Fallback Calls"
Cohesion: 0.16
Nodes (7): ambil_json(), catat_token(), dengan_retry(), KuotaHabis, panggil_gemini(), panggil_openai(), ServerSibuk

### Community 24 - "HTTP Middleware Auth"
Cohesion: 0.19
Nodes (3): Authenticate, TrustProxies, GET /user()

### Community 27 - "Test Bootstrap"
Cohesion: 0.24
Nodes (3): CreatesApplication, ExampleTest, TestCase

### Community 28 - "Embedding & Penyedia"
Cohesion: 0.22
Nodes (6): ada_kunci_gemini(), client(), daftar_penyedia(), embed(), embed_tiruan(), skor_kata_kunci()

### Community 29 - "Pipeline Bertahap Gemini"
Cohesion: 0.22
Nodes (8): Hierarki capaian pembelajaran (Profil Lulusan > CPL > CPMK > Sub-CPMK), Gemini 3.8 Flash + Gemini Embedding 2 (Google AI Studio), Tahap 1: CPL dari profil lulusan, Tahap 2: matriks CPL x mata kuliah, Tahap 5: RPS per mata kuliah, Tahap index (embedding rps_lama), google-genai, numpy

### Community 30 - "Sub-CPMK Kecerdasan Buatan"
Cohesion: 0.33
Nodes (8): Ciri khas prodi: ilmu komputer untuk wilayah pesisir, kelautan, pedesaan, CPMK-3: Mengimplementasikan sistem pakar/logika fuzzy untuk pesisir dan pedesaan (C3), Indikator penilaian per Sub-CPMK (2-3 indikator teramati), Sub-CPMK-11: logika fuzzy untuk kelayakan wilayah tangkap nelayan pesisir, Sub-CPMK-12: sistem pakar diagnosis penyakit tanaman di pedesaan, Sub-CPMK Kecerdasan Buatan (MK12, 12 Sub-CPMK), Prompt Tahap 4 Sub-CPMK (Kecerdasan Buatan), Tahap 4: Sub-CPMK per mata kuliah

### Community 31 - "Struktur Mata Kuliah"
Cohesion: 0.33
Nodes (8): MK Pilihan AI & Data 2026 (Data Science, AI Computing Platform, NLP, Data Mining, Deep Learning, Computer Vision), MK Pilihan Jaringan & Keamanan 2026 (Blockchain, Digital Forensic, WSN, SDN, Cybersecurity, Parallel Computing & Cluster, Network Management), MK Pilihan RPL & Sistem Informasi 2026 (Penjaminan Kualitas PL, Web Semantic, Enterprise Architecture, Audit SI, Analisis Jejaring Sosial), Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester, Model Hak Belajar Maksimum 3 Semester di Luar Prodi (maks 60 sks), MK Pilihan 2022 (12 MKP untuk 3 peminatan: Data Mining, NLP, Sistem Pakar, AI Computing Platform, Jaringan Komputer Lanjut, Kriptografi, Digital Forensic, WSN, Data Science, Web Semantic, Pemrograman Seluler, Penjaminan Kualitas PL), MK Wajib Ditempuh di Prodi Sendiri (semester 1-3 + Tugas Akhir/Skripsi), Struktur Kurikulum 2022: 57 MK (7 wajib UHO, 4 wajib FMIPA, 34 wajib PS, 12 pilihan), 144 sks

### Community 35 - "RPS Lama Basis Data"
Cohesion: 0.40
Nodes (6): BK06 Data Management, MK09 Analisis dan Desain Perangkat Lunak, MK26 Basis Data (3 SKS, semester 3), Catatan evaluasi RPS APS 2022 (prasyarat Basis Data, studi kasus UMKM pariwisata), RPS Analisis dan Perancangan Sistem (kurikulum 2022), RPS Basis Data (kurikulum 2022, akan direvisi)

### Community 38 - "Indexing Dokumen"
Cohesion: 0.33
Nodes (4): baca_dokumen(), instruksi_sistem(), pecah_chunk(), tahap_index()

### Community 40 - "View CPL"
Cohesion: 0.40
Nodes (4): hasil._aksi, layouts.app, partials.jalankan, partials.peringatan

### Community 41 - "View Mata Kuliah"
Cohesion: 0.40
Nodes (4): hasil._aksi, layouts.app, partials.jalankan, partials.peringatan

### Community 42 - "View Pemetaan"
Cohesion: 0.40
Nodes (4): hasil._aksi, layouts.app, partials.jalankan, partials.peringatan

### Community 47 - "View Hasil Ekstraksi"
Cohesion: 0.50
Nodes (3): pemecah._tabel, layouts.app, partials.peringatan

### Community 50 - "View Dashboard"
Cohesion: 0.50
Nodes (3): layouts.app, partials.jalankan, runs._tabel

### Community 51 - "View Log Proses"
Cohesion: 0.50
Nodes (3): layouts.app, partials.peringatan, runs._status

## Ambiguous Edges - Review These
- `Tidak ada login: jalankan hanya lokal/jaringan internal` → `robots.txt (allow all crawlers)`  [AMBIGUOUS]
  web/public/robots.txt · relation: conceptually_related_to
- `APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022` → `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Permendikbudristek No. 53 Tahun 2023 Penjaminan Mutu Dikti` → `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` → `Tujuan & Strategi Prodi menyebut bidang Biologi (salinan dokumen Prodi Biologi)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Buku Kurikulum S1 Ilmu Komputer UHO 2022-2026 (OBE-MBKM)` → `Tujuan & Strategi Prodi menyebut bidang Biologi (salinan dokumen Prodi Biologi)`  [AMBIGUOUS]
  dokumen/arsip/Buku Kurikulum Ilkom 2022_14022024_ttd.pdf · relation: references
- `PL01 (2026) Analisis persoalan computing & solusi organisasi` → `PL03 (2022) Bertindak dan menilai secara profesional [KU]`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `CPL01 (2026) Ketaqwaan, jiwa Pancasila, kesadaran berbangsa [Sikap]` → `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `CPL08 (2026) Implementasi metode/algoritma untuk pesisir dan pedesaan [KK]` → `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `CPL09 (2026) Aplikasi interaktif web/mobile untuk pesisir dan pedesaan [KK]` → `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `MK Matematika & Sains Dasar 2026 (Kalkulus, Aljabar Linier, Matematika Diskrit, Statistika, Logika Matematika, Fisika Dasar)` → `Tabel 11.2 MBKM draft 2026 masih memuat Biologi Dasar, Kimia Dasar, Kalkulus II (tidak ada di Tabel 12)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `MK Pilihan AI & Data 2026 (Data Science, AI Computing Platform, NLP, Data Mining, Deep Learning, Computer Vision)` → `Generative AI (MK semester 7 di Tabel 8.1, tanpa kode/sks)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester` → `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `MK Wajib Ditempuh di Prodi Sendiri (semester 1-3 + Tugas Akhir/Skripsi)` → `Tabel 11.2 MBKM draft 2026 masih memuat Biologi Dasar, Kimia Dasar, Kalkulus II (tidak ada di Tabel 12)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references

## Knowledge Gaps
- **59 isolated node(s):** `layouts.app`, `partials.jalankan`, `runs._tabel`, `layouts.app`, `partials.jalankan` (+54 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 323 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Rag` connect `Rag Service` to `Laravel Base Classes`, `Dokumen Routes`, `Hasil Controller`, `Pengaturan & Daftar Model`, `Ekspor Word/PDF`, `Pemakaian Token`, `Pemecah Dokumen Web`, `App Service Provider`, `Dokumen Ekspor Builder`, `HTTP Middleware Auth`, `Hasil & File Helpers`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **What connects `layouts.app`, `partials.jalankan`, `runs._tabel` to the rest of the system?**
  _59 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Laravel Base Classes` be split into smaller, more focused modules?**
  _Cohesion score 0.059887005649717516 - nodes in this community are weakly interconnected._
- **Why does `Pengaturan` connect `Pengaturan & Daftar Model` to `Laravel Base Classes`, `Ekspor Word/PDF`, `Pemakaian Token`, `Pemecah Dokumen Web`, `App Service Provider`, `Dokumen Ekspor Builder`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `Pengaturan & Daftar Model` be split into smaller, more focused modules?**
  _Cohesion score 0.05185185185185185 - nodes in this community are weakly interconnected._

### Low-confidence Hints
_AMBIGUOUS edges — the extractor was unsure. Verify before acting on these._

- **What is the exact relationship between `Tidak ada login: jalankan hanya lokal/jaringan internal` and `robots.txt (allow all crawlers)`?**
  _Edge tagged AMBIGUOUS (relation: conceptually_related_to) - confidence is low._
- **What is the exact relationship between `APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022` and `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`?**
  _Edge tagged AMBIGUOUS (relation: references) - confidence is low._