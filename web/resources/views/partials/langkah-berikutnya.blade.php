@php
    $nextTitle = 'Tinjau hasil kurikulum';
    $nextText = 'Hasil telah tersedia. Periksa rumusan dan keselarasan antar tahap sebelum mengekspor dokumen.';
    $nextUrl = route('hasil.pemetaan');
    $nextAction = 'Tinjau pemetaan';
    if ($runAktif) {
        $nextTitle = 'Proses sedang berlangsung'; $nextText = 'Pantau proses yang aktif sebelum menjalankan tahap berikutnya.';
        $nextUrl = route('runs.show', $runAktif); $nextAction = 'Lihat proses';
    } elseif (! $adaKey) {
        $nextTitle = 'Siapkan layanan AI'; $nextText = 'Lengkapi pengaturan penyedia AI untuk mulai menyusun kurikulum.';
        $nextUrl = route('pengaturan'); $nextAction = 'Buka pengaturan';
    } elseif (! $jumlahAcuan || ! $jumlahRag || ! $index['ada'] || $index['usang']) {
        $nextTitle = 'Siapkan dokumen kurikulum'; $nextText = 'Lengkapi Landasan Kurikulum dan Referensi Pendukung, lalu siapkan atau perbarui index dokumen.';
        $nextUrl = route('dokumen.index'); $nextAction = 'Kelola referensi';
    } elseif (! $cpl) {
        $nextTitle = 'Susun capaian pembelajaran lulusan'; $nextText = 'Referensi siap digunakan. Mulai dari tahap CPL pada bagian program studi di bawah.';
        $nextUrl = '#tahap-prodi'; $nextAction = 'Ke tahap CPL';
    } elseif (count($peringatanCpl) || ! $pemetaan) {
        $nextTitle = 'Tinjau CPL sebelum pemetaan'; $nextText = 'Periksa rumusan CPL dan peringatan validasi. Setelah ditinjau, lanjutkan pemetaan pada bagian program studi.';
        $nextUrl = route('hasil.cpl'); $nextAction = 'Tinjau CPL';
    } elseif (count($peringatanPemetaan)) {
        $nextTitle = 'Periksa pemetaan CPL–mata kuliah'; $nextText = 'Selesaikan peringatan pemetaan sebelum melanjutkan penyusunan per mata kuliah.';
    } elseif ($lanjutan) {
        $nextTitle = 'Lanjutkan '.$lanjutan['nama'];
        $nextText = 'Kembali ke mata kuliah terakhir dibuka atau hasil proses terakhir. Anda juga dapat memilih mata kuliah lain.';
        $nextUrl = $lanjutan['url']; $nextAction = 'Lanjutkan pekerjaan terakhir';
    } else {
        $nextTitle = 'Pilih mata kuliah untuk dikerjakan';
        $nextText = 'Gunakan pencarian di daftar mata kuliah atau pilih mata kuliah di bawah. Tidak perlu mengikuti urutan alfabet.';
        $nextUrl = '#tahap-mk'; $nextAction = 'Buka daftar mata kuliah';
    }
@endphp
<section class="panel next-step" aria-labelledby="next-title">
    <div class="muted kecil" style="margin-bottom:.5rem">LANGKAH BERIKUTNYA</div>
    <div class="baris spasi"><div><h2 id="next-title">{{ $nextTitle }}</h2><p class="muted">{{ $nextText }}</p></div><a class="btn utama" href="{{ $nextUrl }}">{{ $nextAction }}</a></div>
    @if ($lanjutan && $nextUrl !== $lanjutan['url'])
        <p><a class="btn kecil" href="{{ $lanjutan['url'] }}">Lanjutkan pekerjaan terakhir · {{ $lanjutan['nama'] }}</a></p>
    @endif
    @if (count($mk))
        <form method="get" action="{{ route('dashboard') }}#next-title" class="workspace-choice">
            <div><label for="lanjut-mk">Pilih mata kuliah yang ingin dikerjakan</label><select name="lanjut_mk" id="lanjut-mk" required>
                <option value="">Pilih mata kuliah</option>
                @foreach ($mk as $m)<option value="{{ $m['slug'] }}" @selected(($lanjutan['slug'] ?? null) === $m['slug'])>{{ $m['mata_kuliah'] }} · Semester {{ $m['semester'] }}</option>@endforeach
            </select></div><button class="btn">Pilih</button>
        </form>
    @endif
</section>
