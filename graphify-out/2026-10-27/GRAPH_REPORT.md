# Graph Report - rag_kurikulum  (2026-10-27)

## Corpus Check
- 161 files · ~80,811 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 16, .css 4, .example 1)

## Summary
- 1188 nodes · 2204 edges · 130 communities (37 shown, 93 thin omitted)
- Extraction: 84% EXTRACTED · 15% INFERRED · 1% AMBIGUOUS · INFERRED: 340 edges (avg confidence: 0.89)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `da32f3ac`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Run
- Illuminate\Http\Request
- Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO
- composer.json
- Dokumen
- Illuminate\Database\Schema\Blueprint
- APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024)
- PemakaianToken
- rag_kurikulum.py
- 2.3 Para pembantu (Services)
- Ekstraksi
- MK Wajib Prodi 2022 (34 MK inti: pemrograman, RPL, sistem & jaringan, AI & data, Skripsi)
- MK Etika, Magang & Riset 2026 (Etika dan Profesi, Kerja Praktek/Magang, Tata Tulis Ilmiah, Tugas Akhir 6 sks)
- Kurikulum Ilmu Komputer UHO 2022-2026 (kurikulum lama, bahan evaluasi)
- RAG Perancangan Kurikulum OBE (CPL, CPMK, Sub-CPMK, RPS)
- tahap_ekstrak
- AppServiceProvider.php
- package.json
- Pemetaan MK-CPMK-Sub-CPMK (Tabel 9.3, draft 2026)
- tanya_llm
- RouteServiceProvider.php
- Catatan evaluasi RPS Basis Data 2022 (memahami tidak terukur, penilaian 70% ujian)
- Bicara dengan koki
- UserFactory.php
- TestCase
- embed
- Peta arsitektur RAG — Kurikulum OBE
- DocumentFolderNamesTest
- Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester
- EventServiceProvider.php
- Catatan evaluasi RPS APS 2022 (prasyarat Basis Data, studi kasus UMKM pariwisata)
- Kernel
- User.php
- ReviewHasil
- cpl.blade.php
- mk.blade.php
- pemetaan.blade.php
- JalankanTahap.php
- AuthServiceProvider
- TrustHosts
- hasil.blade.php
- ExampleTest
- 1. `rag_kurikulum.py`: dapur utama (1.092 baris)
- dashboard.blade.php
- show.blade.php
- Illuminate\Cookie\Middleware\EncryptCookies
- Illuminate\Foundation\Http\Kernel
- Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance
- Illuminate\Foundation\Http\Middleware\TrimStrings
- Illuminate\Foundation\Http\Middleware\VerifyCsrfToken
- Illuminate\Routing\Middleware\ValidateSignature
- pengaturan.blade.php
- dokumen/index.blade.php
- runs/index.blade.php
- uji-coba.blade.php
- graphify skill trigger (/graphify)
- edit.blade.php
- pemecah/index.blade.php
- pindai.blade.php
- runs/_tabel.blade.php
- token.blade.php
- pydantic
- Illuminate\Support\Facades\File
- Sandbox
- DashboardCourseFilterTest
- DaftarModel.php
- Pengaturan
- Rencana Pembelajaran Semester
- Rencana Pembelajaran Semester
- DaftarModel
- AGENTS.md
- 1_cpl.md
- 2_pemetaan.md
- 3_cpmk_computer_vision.md
- 3_cpmk_data_mining.md
- 3_cpmk_data_science.md
- 4_subcpmk_computer_vision.md
- 4_subcpmk_data_mining.md
- PemecahReviewTest
- Rag
- ReviewHasilTest
- Throwable
- CreatesApplication.php
- editor-hasil.browser.test.mjs
- Controller
- 2. `web/`: restoran Laravel
- EditorHasilTest
- Kurikulum Program Studi S1 Ilmu Komputer FMIPA Universitas Halu Oleo, draf 2026 (ringkasan untuk prototipe)
- perubahan.blade.php
- pratinjau.blade.php
- DocumentFolderNamesTest
- Ringkasan Panduan Penyusunan Kurikulum OBE (CONTOH)

## God Nodes (most connected - your core abstractions)
1. `Rag` - 89 edges
2. `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` - 89 edges
3. `2.3 Para pembantu (Services)` - 72 edges
4. `Buku Kurikulum S1 Ilmu Komputer UHO 2022-2026 (OBE-MBKM)` - 66 edges
5. `Kurikulum Ilmu Komputer UHO 2022-2026 (kurikulum lama, bahan evaluasi)` - 42 edges
6. `Ekstraksi` - 35 edges
7. `Pengaturan` - 31 edges
8. `APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024)` - 31 edges
9. `Run` - 30 edges
10. `Dokumen` - 28 edges

## Surprising Connections (you probably didn't know these)
- `5. Jalur retrieval` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `7. Pipeline kurikulum dan dependensi` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `8. Jalur Pemecah bukan retrieval RAG` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `Jawaban contoh dan tombol mulai` --references--> `main()`  [INFERRED]
  docs/penjelasan-kode.md → rag_kurikulum.py
- `Cetakan kue (skema jawaban)` --references--> `HasilEkstraksi`  [INFERRED]
  docs/penjelasan-kode.md → rag_kurikulum.py

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Pipeline generasi bertahap CPL -> pemetaan -> CPMK -> Sub-CPMK -> RPS** — readme_tahap_1_cpl, readme_tahap_2_pemetaan, readme_tahap_3_cpmk, readme_tahap_4_subcpmk, readme_tahap_5_rps [EXTRACTED 1.00]
- **OBE alignment chain 2026: PL -> CPL -> BK -> MK -> CPMK -> RPS** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl01, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__bk12, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__mk_pemrograman_algoritma, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpmk_cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__rencana_pembelajaran_semester [INFERRED 0.85]
- **Coastal/rural (pesisir-pedesaan) specialisation thread** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__visi_prodi_2030, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl04, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl08, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl09, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl10 [INFERRED 0.85]
- **Curriculum quality assurance system (PPEPP, LPPMP-UJM-TMJM, CPL measurement)** — dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_siklus_ppepp, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_hierarki_penjaminan_mutu_lppmp_ujm_tmjm, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_spmi_spme, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_sistem_pengukuran_cpl_uho, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_rubrik_dan_portofolio_penilaian [INFERRED 0.85]

## Communities (130 total, 93 thin omitted)

### Community 1 - "Illuminate\Http\Request"
Cohesion: 0.16
Nodes (3): Authenticate, TrustProxies, GET /user()

### Community 2 - "Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO"
Cohesion: 0.07
Nodes (46): Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO, Panduan Penyusunan Kurikulum Pendidikan Tinggi 2024, Permendikbudristek No. 48 Tahun 2023 Akomodasi Peserta Didik Disabilitas, Permendikbudristek No. 50 Tahun 2024 Ijazah dan Sertifikat, Permendikbudristek No. 53 Tahun 2023 Penjaminan Mutu Dikti, Permendiktisaintek No. 21 Tahun 2025 Statuta UHO, Permendiktisaintek No. 39 Tahun 2025 Penjaminan Mutu Pendidikan Tinggi, Permendiktisaintek No. 4 Tahun 2025 Organisasi dan Tata Kerja UHO (+38 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+38 more)

### Community 4 - "Dokumen"
Cohesion: 0.13
Nodes (3): EksporController, Dokumen, PenulisWord

### Community 5 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}() (+2 more)

### Community 6 - "APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024)"
Cohesion: 0.19
Nodes (34): ACM Computer Science Curricula 2023 (CS2023), APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024), BK01 (2026) Society, Ethics and Professionalism, BK02 (2026) Security Technology and Implementation, BK03 (2026) Project Management, BK04 (2026) User Experience Design, BK05 (2026) Software Development Fundamentals, BK06 (2026) Data Management (+26 more)

### Community 8 - "rag_kurikulum.py"
Cohesion: 0.13
Nodes (16): Cetakan kue (skema jawaban), BKEkstrak, CPL, CPLEkstrak, CPMK, CPMKEkstrak, HasilCPL, HasilCPMK (+8 more)

### Community 10 - "Ekstraksi"
Cohesion: 0.10
Nodes (3): 4. Jalur indexing, PemecahController, Ekstraksi

### Community 11 - "MK Wajib Prodi 2022 (34 MK inti: pemrograman, RPL, sistem & jaringan, AI & data, Skripsi)"
Cohesion: 0.17
Nodes (25): BK22 (2026) Metodologi (BK Umum), PL01 (2026) Analisis persoalan computing & solusi organisasi, PL03 (2026) Berpikir logis-kritis untuk masalah nyata pesisir dan pedesaan, PL04 (2026) Penerapan Artificial Intelligence di wilayah pesisir dan pedesaan, Unsur Profesi Lulusan 2026 (Data Management, Software Dev, IT Mobility/IoT, AI Engineer, Instruktur/Asisten Peneliti, IT Security), APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022, BK33 (2022) Metodologi Penelitian (Wajib Umum), CPL02 (2022) Sikap profesional & respon isu pesisir/pedesaan [Sikap] (+17 more)

### Community 12 - "MK Etika, Magang & Riset 2026 (Etika dan Profesi, Kerja Praktek/Magang, Tata Tulis Ilmiah, Tugas Akhir 6 sks)"
Cohesion: 0.17
Nodes (22): BK21 (2026) Pengembangan Diri (Softskill), CPL01 (2026) Ketaqwaan, jiwa Pancasila, kesadaran berbangsa [Sikap], CPL02 (2026) Sikap profesional, etika profesi, tim multidisiplin, belajar sepanjang hayat [Sikap], CPL06 (2026) Komunikasi lisan/tulis & kerja tim [KU], CPL07 (2026) Deskripsi saintifik/publikasi ilmiah [KU], CPL SN-Dikti Keterampilan Umum KU1-KU13, CPL SN-Dikti Sikap S1-S10, CPMK011-013 (2026) ketaqwaan, norma hukum, disiplin (+14 more)

### Community 13 - "Kurikulum Ilmu Komputer UHO 2022-2026 (kurikulum lama, bahan evaluasi)"
Cohesion: 0.05
Nodes (42): Bahan kajian kurikulum 2022, CPL01 kurikulum 2022, CPL02 kurikulum 2022, CPL03 kurikulum 2022, CPL04 kurikulum 2022, CPL05 kurikulum 2022, CPL06 kurikulum 2022, CPL07 kurikulum 2022 (+34 more)

### Community 14 - "RAG Perancangan Kurikulum OBE (CPL, CPMK, Sub-CPMK, RPS)"
Cohesion: 0.07
Nodes (34): CPMK-1: Menerapkan konsep sistem cerdas, ruang keadaan, representasi pengetahuan (C3), CPMK-2: Menganalisis algoritma pencarian heuristik dan penalaran logika (C4), CPMK-3: Mengimplementasikan sistem pakar/logika fuzzy untuk pesisir dan pedesaan (C3), CPMK Kecerdasan Buatan (MK12), Indikator penilaian per Sub-CPMK (2-3 indikator teramati), Sub-CPMK-11: logika fuzzy untuk kelayakan wilayah tangkap nelayan pesisir, Sub-CPMK-12: sistem pakar diagnosis penyakit tanaman di pedesaan, Sub-CPMK Kecerdasan Buatan (MK12, 12 Sub-CPMK) (+26 more)

### Community 15 - "tahap_ekstrak"
Cohesion: 0.17
Nodes (13): Pemecah dokumen, baca_halaman(), berkas_sumber(), BerkasEkstraksi, folder_dokumen(), HasilEkstraksi, markdown_ekstraksi(), pindai() (+5 more)

### Community 16 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (3): AppServiceProvider, {closure#2}(), BroadcastServiceProvider

### Community 17 - "package.json"
Cohesion: 0.13
Nodes (12): axios, laravel-vite-plugin, vite, devDependencies, axios, laravel-vite-plugin, vite, private (+4 more)

### Community 19 - "Pemetaan MK-CPMK-Sub-CPMK (Tabel 9.3, draft 2026)"
Cohesion: 0.22
Nodes (14): CPL03 (2026) Cara kerja sistem komputer & penerapan algoritma/metode [Pengetahuan], CPL05 (2026) Desain & simulasi aplikasi teknologi multi-platform [Pengetahuan/KK], CPL09 (2026) Aplikasi interaktif web/mobile untuk pesisir dan pedesaan [KK], CPL10 (2026) Aplikasi computing multi-platform untuk pesisir dan pedesaan [KK], CPL Keterampilan Khusus KK1-KK10, CPL Pengetahuan P1-P7, CPMK031-032 (2026) cara kerja sistem komputer, penerapan algoritma, CPMK051-052 (2026) konsep teoritis untuk desain & simulasi multi-platform (+6 more)

### Community 20 - "tanya_llm"
Cohesion: 0.33
Nodes (17): 4. Ringkasan untuk bayi 👶, Ibu pengecek, Lima tahap masak, ambil_pemetaan_mk(), cari(), cek_kata_kerja(), main(), muat() (+9 more)

### Community 21 - "RouteServiceProvider.php"
Cohesion: 0.18
Nodes (3): RedirectIfAuthenticated, {closure#1}(), RouteServiceProvider

### Community 23 - "Bicara dengan koki"
Cohesion: 0.12
Nodes (15): Alat bantu berkas, Bicara dengan koki, Menelepon koki, dan kalau koki sibuk, ada_kunci_gemini(), ambil_json(), baca_dokumen(), catat_token(), client() (+7 more)

### Community 26 - "UserFactory.php"
Cohesion: 0.19
Nodes (3): 3. Berkas bawaan Laravel (tidak ditulis khusus untuk proyek ini), UserFactory, DatabaseSeeder

### Community 28 - "embed"
Cohesion: 0.25
Nodes (7): Mencari halaman yang relevan (retrieval), Tahap index: memotong buku resep lama, embed(), embed_tiruan(), pecah_chunk(), skor_kata_kunci(), tahap_index()

### Community 29 - "Peta arsitektur RAG — Kurikulum OBE"
Cohesion: 0.14
Nodes (13): 10. Temuan indeks aktual — perlu perhatian, 11. Batas arsitektur yang terlihat, 1. Bentuk arsitektur, 2. Peta tingkat sistem, 3. Tiga jalur dokumen yang berbeda, 5. Jalur retrieval, 6. Augmentasi prompt dan generation, 7. Pipeline kurikulum dan dependensi (+5 more)

### Community 31 - "Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester"
Cohesion: 0.33
Nodes (8): MK Pilihan AI & Data 2026 (Data Science, AI Computing Platform, NLP, Data Mining, Deep Learning, Computer Vision), MK Pilihan Jaringan & Keamanan 2026 (Blockchain, Digital Forensic, WSN, SDN, Cybersecurity, Parallel Computing & Cluster, Network Management), MK Pilihan RPL & Sistem Informasi 2026 (Penjaminan Kualitas PL, Web Semantic, Enterprise Architecture, Audit SI, Analisis Jejaring Sosial), Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester, Model Hak Belajar Maksimum 3 Semester di Luar Prodi (maks 60 sks), MK Pilihan 2022 (12 MKP untuk 3 peminatan: Data Mining, NLP, Sistem Pakar, AI Computing Platform, Jaringan Komputer Lanjut, Kriptografi, Digital Forensic, WSN, Data Science, Web Semantic, Pemrograman Seluler, Penjaminan Kualitas PL), MK Wajib Ditempuh di Prodi Sendiri (semester 1-3 + Tugas Akhir/Skripsi), Struktur Kurikulum 2022: 57 MK (7 wajib UHO, 4 wajib FMIPA, 34 wajib PS, 12 pilihan), 144 sks

### Community 40 - "cpl.blade.php"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 41 - "mk.blade.php"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 42 - "pemetaan.blade.php"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 47 - "hasil.blade.php"
Cohesion: 0.50
Nodes (3): pemecah._tabel, layouts.app, partials.peringatan

### Community 49 - "1. `rag_kurikulum.py`: dapur utama (1.092 baris)"
Cohesion: 0.18
Nodes (9): 0. Cerita besarnya dulu, 1. `rag_kurikulum.py`: dapur utama (1.092 baris), Bagian atas: keterangan dan alat, Buku catatan jajan (token), Jawaban contoh dan tombol mulai, Konfigurasi: menaruh barang di rak, Penjelasan Kode RAG Kurikulum, dengan Bahasa Bayi 🍼, cek_batas() (+1 more)

### Community 50 - "dashboard.blade.php"
Cohesion: 0.33
Nodes (5): hasil._badge-review, partials.langkah-berikutnya, layouts.app, partials.jalankan, runs._tabel

### Community 51 - "show.blade.php"
Cohesion: 0.50
Nodes (3): layouts.app, partials.peringatan, runs._status

### Community 95 - "Pengaturan"
Cohesion: 0.16
Nodes (4): TokenController, {closure#7}(), {closure#1}(), Pengaturan

### Community 97 - "Rencana Pembelajaran Semester"
Cohesion: 0.40
Nodes (4): CPMK, Referensi, Rencana mingguan, Rencana Pembelajaran Semester

### Community 98 - "Rencana Pembelajaran Semester"
Cohesion: 0.40
Nodes (4): CPMK, Referensi, Rencana mingguan, Rencana Pembelajaran Semester

### Community 110 - "Rag"
Cohesion: 0.14
Nodes (5): 2.5 Pelayan (Controllers), DokumenController, {closure#1}(), HasilController, Rag

### Community 119 - "2. `web/`: restoran Laravel"
Cohesion: 0.29
Nodes (6): 2.1 Pengaturan dan pintu masuk, 2.2 Model dan basis data, 2.6 Penyedia layanan, 2.7 Tampilan (Blade): wajah restoran, 2.8 `web/public/css/app.css` (223 baris): baju restoran, 2. `web/`: restoran Laravel

### Community 121 - "Kurikulum Program Studi S1 Ilmu Komputer FMIPA Universitas Halu Oleo, draf 2026 (ringkasan untuk prototipe)"
Cohesion: 0.29
Nodes (6): Bahan kajian (BK), Capaian Pembelajaran Lulusan (CPL), Ketentuan RPS di UHO, Kurikulum Program Studi S1 Ilmu Komputer FMIPA Universitas Halu Oleo, draf 2026 (ringkasan untuk prototipe), Profil lulusan, Susunan mata kuliah

### Community 129 - "Ringkasan Panduan Penyusunan Kurikulum OBE (CONTOH)"
Cohesion: 0.33
Nodes (5): Hierarki capaian pembelajaran, Kaidah perumusan, Keselarasan konstruktif (constructive alignment), Ketentuan RPS, Ringkasan Panduan Penyusunan Kurikulum OBE (CONTOH)

## Ambiguous Edges - Review These
- `PL01 (2026) Analisis persoalan computing & solusi organisasi` → `PL03 (2022) Bertindak dan menilai secara profesional [KU]`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022` → `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `CPL01 (2026) Ketaqwaan, jiwa Pancasila, kesadaran berbangsa [Sikap]` → `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)` → `CPL08 (2026) Implementasi metode/algoritma untuk pesisir dan pedesaan [KK]`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Inkonsistensi rumusan CPL01/CPL08/CPL09 antara Tabel 7 dan Tabel 9.1 (draft 2026)` → `CPL09 (2026) Aplikasi interaktif web/mobile untuk pesisir dan pedesaan [KK]`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `robots.txt (allow all crawlers)` → `Tidak ada login: jalankan hanya lokal/jaringan internal`  [AMBIGUOUS]
  web/public/robots.txt · relation: conceptually_related_to
- `MK Matematika & Sains Dasar 2026 (Kalkulus, Aljabar Linier, Matematika Diskrit, Statistika, Logika Matematika, Fisika Dasar)` → `Tabel 11.2 MBKM draft 2026 masih memuat Biologi Dasar, Kimia Dasar, Kalkulus II (tidak ada di Tabel 12)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Tabel 11.2 MBKM draft 2026 masih memuat Biologi Dasar, Kimia Dasar, Kalkulus II (tidak ada di Tabel 12)` → `MK Wajib Ditempuh di Prodi Sendiri (semester 1-3 + Tugas Akhir/Skripsi)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` → `Tujuan & Strategi Prodi menyebut bidang Biologi (salinan dokumen Prodi Biologi)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references
- `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` → `Permendikbudristek No. 53 Tahun 2023 Penjaminan Mutu Dikti`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `Buku Kurikulum S1 Ilmu Komputer UHO 2022-2026 (OBE-MBKM)` → `Tujuan & Strategi Prodi menyebut bidang Biologi (salinan dokumen Prodi Biologi)`  [AMBIGUOUS]
  dokumen/arsip/Buku Kurikulum Ilkom 2022_14022024_ttd.pdf · relation: references
- `MK Pilihan AI & Data 2026 (Data Science, AI Computing Platform, NLP, Data Mining, Deep Learning, Computer Vision)` → `Generative AI (MK semester 7 di Tabel 8.1, tanpa kode/sks)`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: conceptually_related_to
- `Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester` → `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`  [AMBIGUOUS]
  dokumen/arsip/2026_10_03_Draft-Dok-Kurikulum - KPT-OBE-MBKM rev 53 2023 (1).pdf · relation: references

## Knowledge Gaps
- **69 isolated node(s):** `layouts.app`, `partials.langkah-berikutnya`, `partials.jalankan`, `hasil._badge-review`, `runs._tabel` (+64 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 501 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **93 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Rag` connect `Rag` to `Run`, `Illuminate\Http\Request`, `Dokumen`, `PemakaianToken`, `2.3 Para pembantu (Services)`, `Ekstraksi`, `AppServiceProvider.php`, `DocumentFolderNamesTest`, `Dokumen.php`, `ReviewHasil`, `JalankanTahap.php`, `Illuminate\Support\Facades\File`, `Sandbox`, `Pengaturan`, `PengaturanController.php`, `DaftarModel`, `Illuminate\Support\Str`, `ReviewHasilTest.php`, `Controller`?**
  _High betweenness centrality (0.107) - this node is a cross-community bridge._
- **Are the 71 inferred relationships involving `2.3 Para pembantu (Services)` (e.g. with `validasi_ekstraksi()` and `.bacaCache()`) actually correct?**
  _`2.3 Para pembantu (Services)` has 71 INFERRED edges - model-reasoned connections that need verification._
- **What connects `layouts.app`, `partials.langkah-berikutnya`, `partials.jalankan` to the rest of the system?**
  _69 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` be split into smaller, more focused modules?**
  _Cohesion score 0.07407407407407407 - nodes in this community are weakly interconnected._
- **Why does `2.3 Para pembantu (Services)` connect `2.3 Para pembantu (Services)` to `DaftarModel`, `Dokumen`, `PemakaianToken`, `Ekstraksi`, `tahap_ekstrak`, `2. `web/`: restoran Laravel`, `Sandbox`, `DaftarModel.php`, `Pengaturan`?**
  _High betweenness centrality (0.065) - this node is a cross-community bridge._

### Low-confidence Hints
_AMBIGUOUS edges — the extractor was unsure. Verify before acting on these._

- **What is the exact relationship between `PL01 (2026) Analisis persoalan computing & solusi organisasi` and `PL03 (2022) Bertindak dan menilai secara profesional [KU]`?**
  _Edge tagged AMBIGUOUS (relation: conceptually_related_to) - confidence is low._
- **What is the exact relationship between `APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022` and `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`?**
  _Edge tagged AMBIGUOUS (relation: references) - confidence is low._