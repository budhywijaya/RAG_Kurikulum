# Rencana Pembelajaran Semester

**Mata kuliah:** Computer Vision  
**SKS:** 3  
**Semester:** 6

**CPL dibebankan:** CPL03, CPL08

**Deskripsi:** Mata kuliah Computer Vision membekali mahasiswa dengan penguasaan teori, algoritma, dan aplikasi sistem penglihatan komputer. Cakupan materi meliputi pembentukan citra, operasi spasial, ekstraksi fitur visual klasik hingga representasi deep learning, segmentasi citra, deteksi objek, pelacakan visual, serta evaluasi metrik kinerja model. Pembelajaran diarahkan untuk menyelesaikan permasalahan nyata dengan fokus pada konteks wilayah pesisir, kelautan, dan pedesaan melalui pendekatan project-based learning.

## CPMK
- **CPMK-1** Menganalisis teknik ekstraksi fitur, representasi visual, dan pembentukan citra digital dalam arsitektur sistem visi komputer. (C4)
- **CPMK-2** Mengimplementasikan algoritma deteksi objek, segmentasi, dan pelacakan berbasis kecerdasan artifisial untuk pengolahan data visual. (C3)
- **CPMK-3** Mengevaluasi performa model visi komputer dan algoritma pembelajaran mesin berdasarkan metrik evaluasi standar pada skenario komputasi organisasi. (C5)
- **CPMK-4** Membangun sistem visi komputer cerdas untuk penyelesaian permasalahan komputasi kontekstual di wilayah pesisir dan pedesaan. (C6)

## Rencana mingguan

| Minggu | Sub-CPMK | Materi | Metode | Pengalaman belajar | Penilaian | Bobot |
|---|---|---|---|---|---|---|
| 1 | Sub-CPMK-1 | Pengantar Computer Vision, model kamera lubang jarum (pinhole camera), proyeksi geometri, matriks citra, dan representasi kanal warna | Kuliah interaktif, diskusi kelas, dan demonstrasi komputasi citra | Mengkaji parameter kamera dan membedah struktur matriks citra digital dalam lingkungan pemrograman | Kuis tertulis pemahaman konsep dasar | 4% |
| 2 | Sub-CPMK-2 | Penapisan spasial, konvolusi citra, reduksi derau (Gaussian/Median), penajaman citra, dan operasi morfologi (erosi, dilatasi, opening, closing) | Contextual instruction dan praktikum mandiri terstruktur | Mengimplementasikan fungsi konvolusi spasial dan operasi morfologi pada data visual terdegradasi | Tes unjuk kerja praktikum pemrograman penapisan citra | 4% |
| 3 | Sub-CPMK-3 | Deteksi tepi (Sobel, Canny), deteksi sudut (Harris Corner), dan deskriptor fitur lokal (ORB, SIFT) | Problem-based learning dan praktikum komputasi fitur | Mengekstraksi titik kunci visual dan membandingkan kecocokan fitur pada pasangan citra dengan transformasi perspektif | Penugasan terstruktur analisis ekstraksi fitur lokal | 5% |
| 4 | Sub-CPMK-4 | Representasi visual klasik (HOG, Bag of Visual Words) versus representasi berbasis Convolutional Neural Network (CNN) | Case-based learning dan diskusi komparatif analitis | Menganalisis ketahanan fitur hand-crafted versus deep features pada dataset dengan variasi iluminasi dan rotasi | Tugas analisis komparatif performa representasi visual | 5% |
| 5 | Sub-CPMK-5 | Segmentasi ambang batas adaptif, segmentasi berbasis klasterisasi (K-Means), dan dasar segmentasi semantik (arsitektur U-Net) | Kuliah pengantar dan hands-on lab pemrograman segmentasi | Membangun alur segmentasi objek dan menghasilkan mask biner dari latar belakang kompleks | Tes unjuk kerja implementasi algoritma segmentasi citra | 6% |
| 6 | Sub-CPMK-6 | Arsitektur deteksi objek deep learning (Single Shot vs Two Stage: YOLO dan Faster R-CNN), penyusunan bounding box, dan inferensi model | Project-based learning dan workshop inferensi deep learning | Menjalankan inferensi arsitektur deteksi objek pada data citra lingkungan maritim dan pertanian | Unjuk kerja kode implementasi model deteksi objek | 6% |
| 7 | Sub-CPMK-7 | Visual Object Tracking, estimasi Optical Flow (Lucas-Kanade), dan algoritma pelacakan multi-objek (DeepSORT/ByteTrack) | Demonstrasi berbasis laboratorium dan latihan terbimbing | Mengembangkan modul penjejakan lintasan objek bergerak pada data runtun waktu video | Tugas pemrograman pelacakan objek video visual | 5% |
| 8 | UTS | Evaluasi pencapaian pembelajaran Sub-CPMK-1 hingga Sub-CPMK-7 (CPMK-1 dan CPMK-2) | Ujian evaluasi tertulis dan ujian unjuk kerja terstruktur | Menyelesaikan persoalan analisis citra dan implementasi algoritma visi komputer tingkat menengah | Ujian Tengah Semester (gabungan tes tertulis dan kaji unjuk kerja kode) | 15% |
| 9 | Sub-CPMK-8 | Analisis galat model visi komputer, pemetaan Confusion Matrix, degradasi akibat oklusi, derau cuaca buruk, dan air keruh pesisir | Case-based method dan diskusi kelompok diagnostik data | Mendiagnosis faktor galat klasifikasi/lokalisasi pada dataset uji dengan gangguan visual spesifik medan pesisir | Laporan studi kasus diagnosis galat sistem visi | 5% |
| 10 | Sub-CPMK-9 | Metrik kuantitatif evaluasi sistem visi komputer: IoU (Intersection over Union), Precision-Recall, mAP (mean Average Precision), dan F1-Score | Problem-based learning dan analisis kalkulasi metrik empiris | Menghitung dan mengevaluasi metrik IoU serta mAP untuk menilai performa detektor objek secara objektif | Studi kasus evaluasi kuantitatif performa model | 5% |
| 11 | Sub-CPMK-10 | Kelayakan efisiensi komputasi inferensi, pengukuran Latensi (ms) dan Throughput (FPS), teknik optimasi model (pruning, quantisation ONNX/TensorRT) | Hands-on profiling laboratorium dan diskusi optimasi komputasi | Mengukur beban memori dan latensi model pada edge device serta menguji efektivitas kuantisasi | Studi kasus penilaian kelayakan efisiensi komputasi model | 5% |
| 12 | Sub-CPMK-11 | Identifikasi persoalan visual terapan wilayah pesisir dan pedesaan (monitoring kapal nelayan, identifikasi mangrove, deteksi penyakit tanaman pedesaan) | Project-based learning tahap investigasi lapangan dan forum diskusi | Menelaah kebutuhan fungsional dan spesifikasi data visual untuk studi kasus nyata sektor pesisir atau pedesaan | Laporan analisis kebutuhan proyek visi pesisir dan pedesaan | 5% |
| 13 | Sub-CPMK-12 | Perancangan alur pipa (pipeline) sistem visi komputer end-to-end: akusisi citra, augmentasi kondisi ekstrem, pra-pemrosesan, dan model inferensi | Cooperative learning dan asistensi desain arsitektur proyek | Menyusun diagram alur pipa dan spesifikasi modul pra-pemrosesan data visual wilayah pesisir dan pedesaan | Dokumen rancangan arsitektur proyek (project design document) | 5% |
| 14 | Sub-CPMK-13 | Integrasi model visi komputer cerdas, fine-tuning model pada dataset lokal pesisir/pedesaan, dan deployment backend inferensi | Project-based learning tahap implementasi terpandu | Membangun purwarupa perangkat lunak visi komputer cerdas yang berfungsi penuh menggunakan data kontekstual lokal | Penilaian kemajuan proyek dan unjuk kerja purwarupa fungsional | 5% |
| 15 | Sub-CPMK-14 | Pengembangan antarmuka pengguna interaktif, visualisasi analitik deteksi visual, dan pengujian penerimaan pengguna di sektor maritim/agrikultur | Project presentation, simulasi interaktif, dan peer review | Mengintegrasikan purwarupa model dengan dasbor interaktif dan memvalidasi kebergunaan sistem bagi pemangku kepentingan | Presentasi dan unjuk kerja antarmuka sistem proyek akhir | 5% |
| 16 | UAS | Evaluasi komprehensif purwarupa sistem visi komputer kontekstual pesisir dan pedesaan (CPMK-3 dan CPMK-4) | Evaluasi proyek akhir (Project-Based Learning Showcase) dan penilaian portofolio | Mendemonstrasikan purwarupa akhir sistem visi komputer lengkap, mempertanggungjawabkan kode, serta menyajikan laporan evaluasi komprehensif | Penilaian produk proyek akhir (rubrik holistik proyek perangkat lunak dan laporan teknis) | 15% |

## Referensi
- Gonzalez, R. C., & Woods, R. E. (2018). Digital Image Processing (4th ed.). Pearson.
- Szeliski, R. (2022). Computer Vision: Algorithms and Applications (2nd ed.). Springer.
- Forsyth, D. A., & Ponce, J. (2012). Computer Vision: A Modern Approach (2nd ed.). Pearson.
- Goodfellow, I., Bengio, Y., & Courville, A. (2016). Deep Learning. MIT Press.
- Bradski, G., & Kaehler, A. (2008). Learning OpenCV: Computer Vision with the OpenCV Library. O'Reilly Media.
- Jocher, G., et al. (2023). Ultralytics YOLOv8 Documentation and Applied Vision Architectures. Ultralytics Inc.
