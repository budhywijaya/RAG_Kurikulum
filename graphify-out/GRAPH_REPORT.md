# Graph Report - rag_kurikulum  (2026-11-01)

## Corpus Check
- 86 files · ~86,376 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1359 nodes · 2595 edges · 136 communities (47 shown, 89 thin omitted)
- Extraction: 83% EXTRACTED · 17% INFERRED · 1% AMBIGUOUS · INFERRED: 438 edges (avg confidence: 0.9)
- Token cost: 297,222 input · 0 output

## Community Hubs (Navigation)
- Regulasi Kurikulum 2026
- Dokumen Arsitektur RAG
- Composer Dependencies
- Kurikulum 2022 Ringkas
- Hasil Controller & Review
- Dokumen Ekspor Builder
- Database Migrations
- Bahan Kajian 2026
- CPMK Data Mining
- Python Imports & Skema
- CPMK Computer Vision
- Pengaturan Controller
- Daftar Model Penyedia
- Profil Lulusan & CPL
- Pemecah Controller
- CPMK Jaringan Komputer
- Ekstraksi Service
- CPL Sikap & KU
- LLM Fallback Calls
- Ekstraksi Dokumen Python
- Penjelasan Kode Python
- Token Controller
- Pipeline Tahap Python
- App Service Provider
- Hierarki Capaian OBE
- Test Helpers & Config
- Frontend Tooling
- Web Routes
- Fitur README
- CPL Pengetahuan & KK
- Pemakaian Token Service
- Rag Service
- Tes Folder Dokumen Python
- Review Hasil Service
- Tes Pemecah Review
- Auth & Rate Limiting
- CPMK Computer Vision Kerangka
- Jalur Eksekusi Arsitektur
- User Factory & Seeder
- CPL Hasil Tahap 1
- Tes Browser Node
- Tes Filter Dashboard
- Job Antrean Tahap
- Ekspor Controller
- Pemetaan CPL-MK
- Tes Review Hasil
- Dashboard Controller
- Penjelasan Kode Web
- Tes Navigasi Sidebar
- Test Bootstrap
- Tes Nama Folder Web
- Panduan OBE Landasan
- Validasi & Review Manusia
- Struktur Mata Kuliah
- CPMK Kecerdasan Buatan
- Event Provider
- Pemecah Closures
- Profil Lulusan Landasan
- Exception Handler
- Penjelasan Kode Ringkas
- View Dashboard
- Console Kernel
- User Model
- View CPL
- View Mata Kuliah
- View Pemetaan
- Batas Token
- RPS Computer Vision
- RPS Data Mining
- Auth Provider
- Trust Hosts
- View Hasil Ekstraksi
- Unit Test
- View Log Proses
- Illuminate\Cookie\Middleware\EncryptCook
- Illuminate\Foundation\Http\Kernel
- Illuminate\Foundation\Http\Middleware\Pr
- Illuminate\Foundation\Http\Middleware\Tr
- Illuminate\Foundation\Http\Middleware\Ve
- Illuminate\Routing\Middleware\ValidateSi
- pengaturan.blade.php
- dokumen/index.blade.php
- runs/index.blade.php
- uji-coba.blade.php
- graphify skill trigger (/graphify)
- AGENTS.md
- Catatan evaluasi RPS APS 2022 (prasyarat
- Catatan evaluasi RPS Basis Data 2022 (me
- layouts._navigasi
- 1_cpl.md
- edit.blade.php
- perubahan.blade.php
- pemecah/index.blade.php
- pindai.blade.php
- pratinjau.blade.php
- runs/_tabel.blade.php
- token.blade.php
- google-genai
- httpx
- numpy
- pydantic
- pypdf

## God Nodes (most connected - your core abstractions)
1. `Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO` - 89 edges
2. `Rag` - 89 edges
3. `2.3 Para pembantu (Services)` - 72 edges
4. `Buku Kurikulum S1 Ilmu Komputer UHO 2022-2026 (OBE-MBKM)` - 66 edges
5. `Kurikulum Ilmu Komputer UHO 2022-2026 (kurikulum lama, bahan evaluasi)` - 42 edges
6. `Ekstraksi` - 35 edges
7. `APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024)` - 31 edges
8. `RPS Computer Vision (3 SKS, smt 6, CPL03+CPL08)` - 31 edges
9. `RPS Data Mining (3 SKS, smt 5, CPL03+CPL08)` - 31 edges
10. `RPS Jaringan Komputer (4 SKS, smt 4, CPL03+CPL05)` - 29 edges

## Surprising Connections (you probably didn't know these)
- `5. Jalur retrieval` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `7. Pipeline kurikulum dan dependensi` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `8. Jalur Pemecah bukan retrieval RAG` --references--> `cari()`  [INFERRED]
  docs/arsitektur-rag.md → rag_kurikulum.py
- `Jawaban contoh dan tombol mulai` --references--> `main()`  [INFERRED]
  docs/penjelasan-kode.md → rag_kurikulum.py
- `2.5 Pelayan (Controllers)` --references--> `Dokumen`  [INFERRED]
  docs/penjelasan-kode.md → web/app/Services/Ekspor/Dokumen.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **OBE alignment chain 2026: PL -> CPL -> BK -> MK -> CPMK -> RPS** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl01, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__bk12, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__mk_pemrograman_algoritma, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpmk_cpl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__rencana_pembelajaran_semester [INFERRED 0.85]
- **Coastal/rural (pesisir-pedesaan) specialisation thread** — dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__visi_prodi_2030, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl03, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__profil_lulusan_pl04, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl08, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl09, dokumen_arsip_2026_10_03_draft_dok_kurikulum___kpt_obe_mbkm_rev_53_2023__1__cpl10 [INFERRED 0.85]
- **Curriculum quality assurance system (PPEPP, LPPMP-UJM-TMJM, CPL measurement)** — dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_siklus_ppepp, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_hierarki_penjaminan_mutu_lppmp_ujm_tmjm, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_spmi_spme, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_sistem_pengukuran_cpl_uho, dokumen_arsip_buku_kurikulum_ilkom_2022_14022024_ttd_rubrik_dan_portofolio_penilaian [INFERRED 0.85]
- **OBE outcome chain Profil Lulusan -> CPL -> CPMK -> Sub-CPMK enforced by the five-stage pipeline** — dokumen_landasan_kurikulum_01_panduan_obe_ringkas_hierarki_capaian, dokumen_landasan_kurikulum_01_panduan_obe_ringkas_cpl, dokumen_landasan_kurikulum_01_panduan_obe_ringkas_cpmk, dokumen_landasan_kurikulum_01_panduan_obe_ringkas_sub_cpmk, readme_pipeline_lima_tahap, dokumen_landasan_kurikulum_01_panduan_obe_ringkas_constructive_alignment [INFERRED 0.85]
- **RAG generation cycle: indexing, retrieval (with TF-IDF fallback), prompt augmentation with Landasan, provider fallback** — docs_arsitektur_rag_jalur_indexing, docs_arsitektur_rag_jalur_retrieval, docs_arsitektur_rag_fallback_tf_idf, docs_arsitektur_rag_augmentasi_prompt, readme_landasan_kurikulum, readme_referensi_pendukung, readme_model_cadangan_fallback [EXTRACTED 1.00]
- **Old 2022 curriculum as evaluation material for 2026 draft (PL, CPL, BK, MK)** — dokumen_referensi_pendukung_kurikulum_ilkom_2022_ringkas_profil_lulusan_2022, dokumen_referensi_pendukung_kurikulum_ilkom_2022_ringkas_cpl_2022, dokumen_referensi_pendukung_kurikulum_ilkom_2022_ringkas_bahan_kajian_2022, dokumen_referensi_pendukung_kurikulum_ilkom_2022_ringkas_mata_kuliah_2022, dokumen_landasan_kurikulum_02_profil_lulusan_dan_kurikulum_cpl_2026, dokumen_landasan_kurikulum_02_profil_lulusan_dan_kurikulum_profil_lulusan_2026 [INFERRED 0.85]
- **Pipeline 5 Tahap OBE: CPL -> Pemetaan -> CPMK -> Sub-CPMK -> RPS** — output_prompt_cpl_cpl_user_task, output_prompt_pemetaan_pemetaan_user_task, output_prompt_cpmk_cpmk_user_task, output_prompt_subcpmk_subcpmk_user_task, output_prompt_rps_rps_user_task [INFERRED 0.95]
- **Constructive Alignment Chain Jaringan Komputer** — output_1_cpl_cpl03, output_1_cpl_cpl05, output_3_cpmk_jaringan_komputer_cpmk_table, output_4_subcpmk_jaringan_komputer_subcpmk_table, output_5_rps_jaringan_komputer_rps [INFERRED 0.95]
- **CPMK-4 Capstone AI Pesisir dan Pedesaan lintas MK** — output_3_cpmk_computer_vision_cpmk_4, output_3_cpmk_data_mining_cpmk_4, output_3_cpmk_data_science_cpmk_4, output_1_cpl_cpl08, output_1_cpl_keunggulan_pesisir_pedesaan [INFERRED 0.85]

## Communities (136 total, 89 thin omitted)

### Community 0 - "Regulasi Kurikulum 2026"
Cohesion: 0.07
Nodes (46): Draft Dokumen Kurikulum OBE-MBKM 2026-2030 S1 Ilmu Komputer UHO, Panduan Penyusunan Kurikulum Pendidikan Tinggi 2024, Permendikbudristek No. 48 Tahun 2023 Akomodasi Peserta Didik Disabilitas, Permendikbudristek No. 50 Tahun 2024 Ijazah dan Sertifikat, Permendikbudristek No. 53 Tahun 2023 Penjaminan Mutu Dikti, Permendiktisaintek No. 21 Tahun 2025 Statuta UHO, Permendiktisaintek No. 39 Tahun 2025 Penjaminan Mutu Pendidikan Tinggi, Permendiktisaintek No. 4 Tahun 2025 Organisasi dan Tata Kerja UHO (+38 more)

### Community 1 - "Dokumen Arsitektur RAG"
Cohesion: 0.07
Nodes (18): 10. Temuan indeks aktual — perlu perhatian, 11. Batas arsitektur yang terlihat, 1. Bentuk arsitektur, 2. Peta tingkat sistem, 3. Tiga jalur dokumen yang berbeda, 5. Jalur retrieval, 6. Augmentasi prompt dan generation, 7. Pipeline kurikulum dan dependensi (+10 more)

### Community 2 - "Composer Dependencies"
Cohesion: 0.04
Nodes (46): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+38 more)

### Community 3 - "Kurikulum 2022 Ringkas"
Cohesion: 0.05
Nodes (42): Bahan kajian kurikulum 2022, CPL01 kurikulum 2022, CPL02 kurikulum 2022, CPL03 kurikulum 2022, CPL04 kurikulum 2022, CPL05 kurikulum 2022, CPL06 kurikulum 2022, CPL07 kurikulum 2022 (+34 more)

### Community 4 - "Hasil Controller & Review"
Cohesion: 0.12
Nodes (3): 2.3 Para pembantu (Services), HasilController, Rag

### Community 6 - "Database Migrations"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}() (+2 more)

### Community 7 - "Bahan Kajian 2026"
Cohesion: 0.19
Nodes (34): ACM Computer Science Curricula 2023 (CS2023), APTIKOM Buku Kurikulum Bidang INFOKOM OBE/KKNI/SKKNI Versi 2.0 (2024), BK01 (2026) Society, Ethics and Professionalism, BK02 (2026) Security Technology and Implementation, BK03 (2026) Project Management, BK04 (2026) User Experience Design, BK05 (2026) Software Development Fundamentals, BK06 (2026) Data Management (+26 more)

### Community 8 - "CPMK Data Mining"
Cohesion: 0.14
Nodes (30): CPL08 (Keterampilan Khusus): Mengimplementasikan kecerdasan artifisial untuk wilayah pesisir dan pedesaan, Mata Kuliah Data Mining (3 SKS, smt 5), Data Mining CPMK-1 (C4): Menganalisis pra-pemrosesan dan algoritma data mining, Data Mining CPMK-2 (C3): Mengimplementasikan klasifikasi, klasterisasi, asosiasi, Data Mining CPMK-3 (C5): Mengevaluasi performa model data mining, Data Mining CPMK-4 (C6): Membangun solusi penambangan data cerdas pesisir dan pedesaan, CPMK Data Mining, Data Science CPMK-3 (C3): Mengimplementasikan data science lifecycle untuk pesisir dan pedesaan (+22 more)

### Community 9 - "Python Imports & Skema"
Cohesion: 0.13
Nodes (16): Cetakan kue (skema jawaban), BKEkstrak, CPL, CPLEkstrak, CPMK, CPMKEkstrak, HasilCPL, HasilCPMK (+8 more)

### Community 10 - "CPMK Computer Vision"
Cohesion: 0.15
Nodes (27): Computer Vision CPMK-1 (C4): Menganalisis ekstraksi fitur dan pembentukan citra, Computer Vision CPMK-2 (C3): Mengimplementasikan deteksi objek, segmentasi, pelacakan berbasis AI, Computer Vision CPMK-3 (C5): Mengevaluasi performa model visi komputer, Computer Vision CPMK-4 (C6): Membangun sistem visi komputer cerdas pesisir dan pedesaan, CPMK Computer Vision, Computer Vision Sub-CPMK-1 (C2): Menjelaskan pembentukan citra dan model kamera, Computer Vision Sub-CPMK-10 (C5): Mengevaluasi efisiensi komputasi (FPS, kuantisasi, pruning), Computer Vision Sub-CPMK-11 (C4): Menganalisis kebutuhan visi pesisir dan pedesaan (+19 more)

### Community 11 - "Pengaturan Controller"
Cohesion: 0.12
Nodes (3): PengaturanController, DaftarModel, Pengaturan

### Community 13 - "Profil Lulusan & CPL"
Cohesion: 0.17
Nodes (25): BK22 (2026) Metodologi (BK Umum), PL01 (2026) Analisis persoalan computing & solusi organisasi, PL03 (2026) Berpikir logis-kritis untuk masalah nyata pesisir dan pedesaan, PL04 (2026) Penerapan Artificial Intelligence di wilayah pesisir dan pedesaan, Unsur Profesi Lulusan 2026 (Data Management, Software Dev, IT Mobility/IoT, AI Engineer, Instruktur/Asisten Peneliti, IT Security), APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022, BK33 (2022) Metodologi Penelitian (Wajib Umum), CPL02 (2022) Sikap profesional & respon isu pesisir/pedesaan [Sikap] (+17 more)

### Community 14 - "Pemecah Controller"
Cohesion: 0.13
Nodes (4): PemecahController, Authenticate, TrustProxies, GET /user()

### Community 15 - "CPMK Jaringan Komputer"
Cohesion: 0.18
Nodes (25): Jaringan Komputer CPMK-1 (C4): Menganalisis arsitektur jaringan berlapis OSI dan TCP/IP, Jaringan Komputer CPMK-2 (C3): Mengimplementasikan pengalamatan IPv4/IPv6 dan perutean dinamis, Jaringan Komputer CPMK-3 (C6): Merancang arsitektur jaringan aman dan skalabel, Jaringan Komputer CPMK-4 (C5): Mengevaluasi kinerja transmisi berbasis QoS, CPMK Jaringan Komputer, Jaringan Komputer Sub-CPMK-1 (C2): Menjelaskan transmisi data, topologi, lapisan fisik dan data link, Jaringan Komputer Sub-CPMK-10 (C6): Merancang cetak biru arsitektur jaringan aman dan skalabel, Jaringan Komputer Sub-CPMK-11 (C4): Mengukur parameter QoS (throughput, delay, jitter, packet loss) (+17 more)

### Community 17 - "CPL Sikap & KU"
Cohesion: 0.17
Nodes (22): BK21 (2026) Pengembangan Diri (Softskill), CPL01 (2026) Ketaqwaan, jiwa Pancasila, kesadaran berbangsa [Sikap], CPL02 (2026) Sikap profesional, etika profesi, tim multidisiplin, belajar sepanjang hayat [Sikap], CPL06 (2026) Komunikasi lisan/tulis & kerja tim [KU], CPL07 (2026) Deskripsi saintifik/publikasi ilmiah [KU], CPL SN-Dikti Keterampilan Umum KU1-KU13, CPL SN-Dikti Sikap S1-S10, CPMK011-013 (2026) ketaqwaan, norma hukum, disiplin (+14 more)

### Community 18 - "LLM Fallback Calls"
Cohesion: 0.15
Nodes (12): Bicara dengan koki, Menelepon koki, dan kalau koki sibuk, ada_kunci_gemini(), ambil_json(), catat_token(), client(), daftar_penyedia(), dengan_retry() (+4 more)

### Community 19 - "Ekstraksi Dokumen Python"
Cohesion: 0.17
Nodes (13): Pemecah dokumen, baca_halaman(), berkas_sumber(), BerkasEkstraksi, folder_dokumen(), HasilEkstraksi, markdown_ekstraksi(), pindai() (+5 more)

### Community 20 - "Penjelasan Kode Python"
Cohesion: 0.14
Nodes (14): 1. `rag_kurikulum.py`: dapur utama (1.092 baris), Alat bantu berkas, Bagian atas: keterangan dan alat, Jawaban contoh dan tombol mulai, Konfigurasi: menaruh barang di rak, Mencari halaman yang relevan (retrieval), Tahap index: memotong buku resep lama, baca_dokumen() (+6 more)

### Community 22 - "Pipeline Tahap Python"
Cohesion: 0.33
Nodes (17): 4. Ringkasan untuk bayi 👶, Ibu pengecek, Lima tahap masak, ambil_pemetaan_mk(), cari(), cek_kata_kerja(), main(), muat() (+9 more)

### Community 24 - "Hierarki Capaian OBE"
Cohesion: 0.21
Nodes (17): CPL (Capaian Pembelajaran Lulusan), CPMK (Capaian Pembelajaran Mata Kuliah), Learning outcome hierarchy (Profil Lulusan -> CPL -> CPMK -> Sub-CPMK), KKNI level 6 (sarjana), Sub-CPMK, Buku Kurikulum INFOKOM APTIKOM v2.0 (2024), Bahan kajian BK01-BK22 (2026), CPL01-CPL10 (2026) (+9 more)

### Community 26 - "Frontend Tooling"
Cohesion: 0.13
Nodes (12): axios, laravel-vite-plugin, vite, devDependencies, axios, laravel-vite-plugin, vite, private (+4 more)

### Community 28 - "Fitur README"
Cohesion: 0.23
Nodes (11): Prompt augmentation (SYSTEM = OBE rules + Landasan; USER = task + prior JSON + top-k), Retry (10s/20s, max 3) and per-provider token limits, Website RAG Kurikulum Ilmu Komputer (idea), Landasan Kurikulum (dokumen/landasan_kurikulum, full-in-prompt), Pemecah dokumen (pindai / ekstrak), Token usage log (output/pemakaian_token.jsonl), RAG Perancangan Kurikulum OBE (README), Referensi Pendukung (dokumen/referensi_pendukung, via RAG) (+3 more)

### Community 29 - "CPL Pengetahuan & KK"
Cohesion: 0.22
Nodes (14): CPL03 (2026) Cara kerja sistem komputer & penerapan algoritma/metode [Pengetahuan], CPL05 (2026) Desain & simulasi aplikasi teknologi multi-platform [Pengetahuan/KK], CPL09 (2026) Aplikasi interaktif web/mobile untuk pesisir dan pedesaan [KK], CPL10 (2026) Aplikasi computing multi-platform untuk pesisir dan pedesaan [KK], CPL Keterampilan Khusus KK1-KK10, CPL Pengetahuan P1-P7, CPMK031-032 (2026) cara kerja sistem komputer, penerapan algoritma, CPMK051-052 (2026) konsep teoritis untuk desain & simulasi multi-platform (+6 more)

### Community 35 - "Auth & Rate Limiting"
Cohesion: 0.18
Nodes (3): RedirectIfAuthenticated, {closure#1}(), RouteServiceProvider

### Community 36 - "CPMK Computer Vision Kerangka"
Cohesion: 0.20
Nodes (12): CPL03 (Pengetahuan): Menganalisis prinsip kerja sistem komputer dan algoritma, BK06 Data Management, BK17 Graphics and Interactive Techniques, BK18 Artificial Intelligence, BK20 Mathematical and Statistical Foundations, Mata Kuliah Computer Vision (3 SKS, smt 6), Mata Kuliah Data Science (3 SKS, smt 5), Mata Kuliah Kecerdasan Buatan (3 SKS, smt 3) (+4 more)

### Community 37 - "Jalur Eksekusi Arsitektur"
Cohesion: 0.23
Nodes (8): Graphify Agent Rules, Execution path: Browser -> Laravel controller -> JalankanTahap -> rag_kurikulum.py, Indexing path (baca_dokumen -> pecah_chunk -> embed -> L2 norm -> vektor.npy + chunks.json), Retrieval path (cari, TOP_K=6, cosine), Peta Arsitektur RAG (HTML diagram), Peta arsitektur RAG (Markdown), Index finding: 16 chunks but vektor.npy shape (1, 768), Web order flow (RunController -> queue -> JalankanTahap -> rag_kurikulum.py)

### Community 38 - "User Factory & Seeder"
Cohesion: 0.19
Nodes (3): 3. Berkas bawaan Laravel (tidak ditulis khusus untuk proyek ini), UserFactory, DatabaseSeeder

### Community 39 - "CPL Hasil Tahap 1"
Cohesion: 0.33
Nodes (13): CPL01 (Sikap): Internalisasi ketakwaan, etika Pancasila, bela negara, CPL02 (Sikap): Integritas profesional dan etika profesi TI, CPL04 (Keterampilan Khusus): Memformulasikan solusi komputasi dalam tata kelola proyek TI, CPL05 (Pengetahuan): Merancang arsitektur aplikasi multiplatform, CPL06 (Keterampilan Umum): Mendemonstrasikan komunikasi lisan dan tertulis, CPL07 (Keterampilan Umum): Menyusun publikasi ilmiah, CPL09 (Keterampilan Khusus): Mengevaluasi antarmuka dan pengalaman pengguna web/mobile, CPL10 (Keterampilan Khusus): Membangun perangkat lunak multiplatform adaptif pesisir dan pedesaan (+5 more)

### Community 43 - "Ekspor Controller"
Cohesion: 0.23
Nodes (3): 2.5 Pelayan (Controllers), EksporController, PenulisWord

### Community 44 - "Pemetaan CPL-MK"
Cohesion: 0.24
Nodes (9): BK08 Network and Communication, Matriks CPL terhadap Mata Kuliah, Mata Kuliah Jaringan Komputer (4 SKS, smt 4), Prompt Tahap 1: Rumuskan CPL, Konteks Retrieval Kurikulum Lama 2022 (kurikulum_ilkom_2022_ringkas.md #0), Prompt Tahap 3: Rumuskan CPMK Jaringan Komputer, Prompt Tahap 2: Pemetaan CPL ke Mata Kuliah, Prompt Tahap 5: Susun RPS 16 Minggu Jaringan Komputer (+1 more)

### Community 47 - "Penjelasan Kode Web"
Cohesion: 0.20
Nodes (7): 2.1 Pengaturan dan pintu masuk, 2.2 Model dan basis data, 2.4 Petugas dapur antrean (Job), 2.6 Penyedia layanan, 2.7 Tampilan (Blade): wajah restoran, 2.8 `web/public/css/app.css` (223 baris): baju restoran, 2. `web/`: restoran Laravel

### Community 49 - "Test Bootstrap"
Cohesion: 0.24
Nodes (3): CreatesApplication, ExampleTest, TestCase

### Community 51 - "Panduan OBE Landasan"
Cohesion: 0.20
Nodes (8): Hierarki capaian pembelajaran, Kaidah perumusan, Keselarasan konstruktif (constructive alignment), Ketentuan RPS, Ringkasan Panduan Penyusunan Kurikulum OBE (CONTOH), SN-Dikti, Ketentuan RPS di UHO (SCL, rubrik, SPADA UHO), Word/PDF export documents (CPL, Pemetaan, CPMK, Sub-CPMK, RPS, kurikulum lengkap)

### Community 53 - "Validasi & Review Manusia"
Cohesion: 0.22
Nodes (5): Validation, human review, observability and sandbox layer, Constructive alignment, Revised Bloom taxonomy C1-C6, Dry-run mode (--dry-run), Uji coba sandbox (storage/app/dry-run)

### Community 54 - "Struktur Mata Kuliah"
Cohesion: 0.33
Nodes (8): MK Pilihan AI & Data 2026 (Data Science, AI Computing Platform, NLP, Data Mining, Deep Learning, Computer Vision), MK Pilihan Jaringan & Keamanan 2026 (Blockchain, Digital Forensic, WSN, SDN, Cybersecurity, Parallel Computing & Cluster, Network Management), MK Pilihan RPL & Sistem Informasi 2026 (Penjaminan Kualitas PL, Web Semantic, Enterprise Architecture, Audit SI, Analisis Jejaring Sosial), Struktur Kurikulum 2026: 60 MK (42 inti + 18 pilihan MKP01-MKP18), 144 sks, 8 semester, Model Hak Belajar Maksimum 3 Semester di Luar Prodi (maks 60 sks), MK Pilihan 2022 (12 MKP untuk 3 peminatan: Data Mining, NLP, Sistem Pakar, AI Computing Platform, Jaringan Komputer Lanjut, Kriptografi, Digital Forensic, WSN, Data Science, Web Semantic, Pemrograman Seluler, Penjaminan Kualitas PL), MK Wajib Ditempuh di Prodi Sendiri (semester 1-3 + Tugas Akhir/Skripsi), Struktur Kurikulum 2022: 57 MK (7 wajib UHO, 4 wajib FMIPA, 34 wajib PS, 12 pilihan), 144 sks

### Community 55 - "CPMK Kecerdasan Buatan"
Cohesion: 0.33
Nodes (8): CPMK-1: Menerapkan konsep sistem cerdas, ruang keadaan, representasi pengetahuan (C3), CPMK-2: Menganalisis algoritma pencarian heuristik dan penalaran logika (C4), CPMK-3: Mengimplementasikan sistem pakar/logika fuzzy untuk pesisir dan pedesaan (C3), CPMK Kecerdasan Buatan (MK12), Indikator penilaian per Sub-CPMK (2-3 indikator teramati), Sub-CPMK-11: logika fuzzy untuk kelayakan wilayah tangkap nelayan pesisir, Sub-CPMK-12: sistem pakar diagnosis penyakit tanaman di pedesaan, Sub-CPMK Kecerdasan Buatan (MK12, 12 Sub-CPMK)

### Community 60 - "Profil Lulusan Landasan"
Cohesion: 0.29
Nodes (6): Bahan kajian (BK), Capaian Pembelajaran Lulusan (CPL), Ketentuan RPS di UHO, Kurikulum Program Studi S1 Ilmu Komputer FMIPA Universitas Halu Oleo, draf 2026 (ringkasan untuk prototipe), Profil lulusan, Susunan mata kuliah

### Community 62 - "Penjelasan Kode Ringkas"
Cohesion: 0.40
Nodes (5): 0. Cerita besarnya dulu, Kitchen/restaurant analogy (Python dapur, Laravel restoran), Penjelasan Kode RAG Kurikulum, dengan Bahasa Bayi 🍼, Pydantic stage schemas (CPL, PemetaanMK, CPMK, SubCPMK, RPS, *Ekstrak), Five-stage pipeline (index, CPL, pemetaan, CPMK, Sub-CPMK, RPS)

### Community 63 - "View Dashboard"
Cohesion: 0.33
Nodes (5): hasil._badge-review, partials.langkah-berikutnya, runs._tabel, layouts.app, partials.jalankan

### Community 66 - "View CPL"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 67 - "View Mata Kuliah"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 68 - "View Pemetaan"
Cohesion: 0.33
Nodes (5): hasil._aksi, hasil._review, layouts.app, partials.jalankan, partials.peringatan

### Community 69 - "Batas Token"
Cohesion: 0.50
Nodes (3): Buku catatan jajan (token), cek_batas(), terpakai()

### Community 71 - "RPS Computer Vision"
Cohesion: 0.40
Nodes (4): CPMK, Referensi, Rencana mingguan, Rencana Pembelajaran Semester

### Community 72 - "RPS Data Mining"
Cohesion: 0.40
Nodes (4): CPMK, Referensi, Rencana mingguan, Rencana Pembelajaran Semester

### Community 76 - "View Hasil Ekstraksi"
Cohesion: 0.50
Nodes (3): pemecah._tabel, layouts.app, partials.peringatan

### Community 78 - "View Log Proses"
Cohesion: 0.50
Nodes (3): layouts.app, partials.peringatan, runs._status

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
- `robots.txt (allow all crawlers)` → `No authentication - local/internal use only`  [AMBIGUOUS]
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
- **87 isolated node(s):** `layouts.app`, `partials.peringatan`, `runs._status`, `partials.pilih-model`, `layouts.app` (+82 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 523 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **89 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Rag` connect `Hasil Controller & Review` to `Review Hasil Service`, `Dokumen Arsitektur RAG`, `Dokumen Ekspor Builder`, `Job Antrean Tahap`, `Ekspor Controller`, `Pengaturan Controller`, `Dashboard Controller`, `Pemecah Controller`, `Ekstraksi Service`, `Penjelasan Kode Web`, `Tes Nama Folder Web`, `Review Hasil Closures`, `Token Controller`, `App Service Provider`, `Test Helpers & Config`, `Pemecah Closures`, `Web Routes`, `Rag Service`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Are the 71 inferred relationships involving `2.3 Para pembantu (Services)` (e.g. with `validasi_ekstraksi()` and `.bacaCache()`) actually correct?**
  _`2.3 Para pembantu (Services)` has 71 INFERRED edges - model-reasoned connections that need verification._
- **What connects `layouts.app`, `partials.peringatan`, `runs._status` to the rest of the system?**
  _87 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Regulasi Kurikulum 2026` be split into smaller, more focused modules?**
  _Cohesion score 0.07407407407407407 - nodes in this community are weakly interconnected._
- **Why does `2.3 Para pembantu (Services)` connect `Hasil Controller & Review` to `Dokumen Arsitektur RAG`, `Dokumen Ekspor Builder`, `Pengaturan Controller`, `Ekspor Controller`, `Daftar Model Penyedia`, `Penjelasan Kode Web`, `Ekstraksi Service`, `Ekstraksi Dokumen Python`, `Token Controller`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._

### Low-confidence Hints
_AMBIGUOUS edges — the extractor was unsure. Verify before acting on these._

- **What is the exact relationship between `PL01 (2026) Analisis persoalan computing & solusi organisasi` and `PL03 (2022) Bertindak dan menilai secara profesional [KU]`?**
  _Edge tagged AMBIGUOUS (relation: conceptually_related_to) - confidence is low._
- **What is the exact relationship between `APTIKOM Panduan Kurikulum Bidang INFOKOM Berbasis OBE/KKNI/SKKNI 2022` and `Penutup draft 2026 masih menyebut APTIKOM 2022 dan 57 MK`?**
  _Edge tagged AMBIGUOUS (relation: references) - confidence is low._