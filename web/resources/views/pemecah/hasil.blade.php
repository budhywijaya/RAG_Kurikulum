@extends('layouts.app')
@section('judul', 'Hasil ekstraksi')

@php
    $jumlah = fn ($b) => count($h[$b]);
    $daftar = fn ($a) => implode(', ', $a);
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $sumberPdf = strtolower(pathinfo($h['sumber'], PATHINFO_EXTENSION)) === 'pdf';
@endphp

@section('isi')
@if (session('pemecahDiterapkan.slug') === $slug)
    <section class="panel review-setelah" aria-labelledby="judul-setelah">
        <h2 id="judul-setelah">Penerapan selesai</h2>
        <p>Periksa hasil yang baru diterapkan. Index ulang dijalankan terpisah; penerapan ini tidak memanggil API/AI.</p>
        <div class="baris">
            @if (in_array('cpl', session('pemecahDiterapkan.tujuan', [])))<a class="btn utama" href="{{ route('hasil.cpl') }}">Buka CPL</a>@endif
            @if (in_array('pemetaan', session('pemecahDiterapkan.tujuan', [])))<a class="btn" href="{{ route('hasil.pemetaan') }}">Buka pemetaan</a>@endif
            @if (in_array('rag', session('pemecahDiterapkan.tujuan', [])))<a class="btn" href="{{ route('dokumen.index') }}">Index ulang</a>@endif
            @if (in_array('acuan', session('pemecahDiterapkan.tujuan', [])))<a class="btn" href="{{ route('dokumen.index') }}">Buka Landasan Kurikulum</a>@endif
        </div>
    </section>
@endif
<div class="kepala">
    <div>
        <h1>Hasil ekstraksi</h1>
        <div class="sub">{{ $h['sumber'] }} · halaman {{ $h['halaman_dipakai'] ?: '–' }}</div>
    </div>
    <div class="baris">
        <a class="btn kecil" href="{{ route('pemecah.edit', $slug) }}">Revisi hasil</a>
        <a class="btn kecil" href="{{ route('pemecah.unduh', $slug) }}">.json</a>
        @if ($sumberAda)<a class="btn kecil" href="{{ route('pemecah.pindai', $h['sumber']) }}">Ekstrak ulang</a>@endif
    </div>
</div>

<div class="baris" style="margin-bottom:1rem">
    <span class="lencana info">{{ $jumlah('profil_lulusan') }} profil lulusan</span>
    <span class="lencana info">{{ $jumlah('cpl') }} CPL</span>
    <span class="lencana info">{{ $jumlah('bahan_kajian') }} BK</span>
    <span class="lencana info">{{ $jumlah('mata_kuliah') }} mata kuliah</span>
    <span class="lencana info">{{ $jumlah('cpmk') }} CPMK</span>
</div>

@if (count($h['catatan']))
    <div class="alert info">
        <strong>Catatan dari ekstraksi</strong>
        <ul>@foreach ($h['catatan'] as $c)<li>{{ $c }}</li>@endforeach</ul>
    </div>
@endif
@include('partials.peringatan', ['peringatan' => $peringatan])

<p class="muted kecil">Periksa isinya dengan dokumen asli (nomor halaman tercantum). Perbaiki lewat <em>Revisi hasil</em> sebelum diterapkan.</p>

<div id="review-berdampingan" @class(['review-berdampingan' => $sumberAda && $sumberPdf])>
<div class="review-hasil">
<details class="panel" open>
    <summary><h2>Profil lulusan</h2> <span class="lencana">{{ $jumlah('profil_lulusan') }}</span></summary>
    @include('pemecah._tabel', [
        'kolom' => ['Kode', 'Deskripsi', 'Hal.'],
        'baris' => array_map(fn ($x) => [$x['kode'], $x['deskripsi'], $x['halaman']], $h['profil_lulusan']),
    ])
</details>

<details class="panel" open>
    <summary><h2>Capaian Pembelajaran Lulusan</h2> <span class="lencana">{{ $jumlah('cpl') }}</span></summary>
    @include('pemecah._tabel', [
        'kolom' => ['Kode', 'Ranah', 'Rumusan', 'PL', 'Hal.'],
        'baris' => array_map(fn ($x) => [$x['kode'], $x['ranah'], $x['rumusan'], $daftar($x['profil_lulusan']), $x['halaman']], $h['cpl']),
    ])
</details>

<details class="panel" open>
    <summary><h2>Bahan kajian</h2> <span class="lencana">{{ $jumlah('bahan_kajian') }}</span></summary>
    @include('pemecah._tabel', [
        'kolom' => ['Kode', 'Bahan kajian', 'Cakupan', 'Hal.'],
        'baris' => array_map(fn ($x) => [$x['kode'], $x['nama'], $x['cakupan'], $x['halaman']], $h['bahan_kajian']),
    ])
</details>

<details class="panel" @if ($jumlah('mata_kuliah') <= 30) open @endif>
    <summary><h2>Susunan mata kuliah</h2> <span class="lencana">{{ $jumlah('mata_kuliah') }}</span></summary>
    @include('pemecah._tabel', [
        'kolom' => ['Kode', 'Mata kuliah', 'SKS', 'Smt', 'CPL', 'BK', 'Hal.'],
        'baris' => collect($h['mata_kuliah'])->sortBy([['semester', 'asc'], ['nama', 'asc']])
            ->map(fn ($x) => [$x['kode'], $x['nama'], $x['sks'], $x['semester'], $daftar($x['cpl']), $daftar($x['bahan_kajian']), $x['halaman']])->all(),
    ])
</details>

<details class="panel" @if ($jumlah('cpmk') <= 30) open @endif>
    <summary><h2>CPMK</h2> <span class="lencana">{{ $jumlah('cpmk') }}</span>
        <span class="muted kecil">dari {{ collect($h['cpmk'])->pluck('mata_kuliah')->unique()->count() }} mata kuliah</span></summary>
    @include('pemecah._tabel', [
        'kolom' => ['Mata kuliah', 'Kode', 'Rumusan', 'CPL', 'Hal.'],
        'baris' => array_map(fn ($x) => [$x['mata_kuliah'], $x['kode'], $x['rumusan'], $daftar($x['cpl_terkait']), $x['halaman']], $h['cpmk']),
    ])
</details>

</div>
@if ($sumberAda)
    <aside class="panel review-sumber" aria-labelledby="judul-sumber">
        <h2 id="judul-sumber">Dokumen sumber</h2>
        <p id="halaman-sumber" role="status" aria-live="polite">Pilih nomor halaman pada hasil ekstraksi.</p>
        <a class="btn kecil" id="buka-sumber" href="{{ route('pemecah.sumber', $h['sumber']) }}" target="_blank" rel="noopener">Buka sumber di tab baru</a>
        @if ($sumberPdf)
            <p class="muted kecil">Jika PDF tidak tampil, gunakan tautan tab baru. Nomor halaman adalah halaman PDF, bukan nomor cetak.</p>
            <object id="pratinjau-sumber" data="{{ route('pemecah.sumber', $h['sumber']) }}#page=1" type="application/pdf" aria-label="Pratinjau PDF sumber">
                <p>Browser tidak mendukung pratinjau PDF. <a href="{{ route('pemecah.sumber', $h['sumber']) }}" target="_blank" rel="noopener">Buka sumber di tab baru</a>.</p>
            </object>
        @else
            <p class="muted kecil">Sumber teks dibuka sebagai teks polos; penomoran halaman tidak tersedia pada MD/TXT.</p>
        @endif
    </aside>
@else
    <p class="alert warn">Berkas sumber tidak tersedia. Unggah kembali sumber untuk memeriksa halaman.</p>
@endif
</div>

<form method="get" action="{{ route('pemecah.pratinjau', $slug) }}" class="panel" id="form-terapkan">
    <h2>Terapkan hasil</h2>

    <label class="pilihan">
        <input type="checkbox" name="acuan" value="1" checked>
        <span>
            <strong>Simpan sebagai Landasan Kurikulum</strong>
            Profil lulusan, CPL, BK, dan susunan MK ke <code>{{ $folderLandasan }}/{{ $namaAcuan }}</code>
            (~{{ $angka($tokenAcuan) }} token).
            <span class="muted kecil" style="display:block">
                Landasan Kurikulum ikut masuk ke <em>setiap</em> prompt. Dokumen landasan lainnya saat ini ~{{ $angka($tokenAcuanLain) }} token:
                {{ collect($acuan)->pluck('nama')->reject(fn ($n) => $n === $namaAcuan)->implode(', ') ?: '–' }}.
                Jika berkas ini menggantikan ringkasan manual, hapus yang lama di menu
                <a href="{{ route('dokumen.index') }}">Dokumen</a> agar isinya tidak dobel.
            </span>
        </span>
    </label>

    <label class="pilihan">
        <input type="checkbox" name="rag" value="1" @checked($jumlah('cpmk')) @disabled(! $jumlah('cpmk'))>
        <span>
            <strong>Simpan CPMK sebagai Referensi Pendukung</strong>
            CPMK per mata kuliah ke <code>{{ $folderReferensi }}/{{ $namaRag }}</code>, sehingga hanya CPMK mata kuliah yang sedang
            diproses yang ikut ke prompt Tahap 3. Perlu <a href="{{ route('dokumen.index') }}">index ulang</a> setelahnya.
        </span>
    </label>

    <label class="pilihan">
        <input type="checkbox" name="cpl" value="1" data-timpa="{{ $adaCpl ? 'CPL (1_cpl.json)' : '' }}" @disabled(! $jumlah('cpl'))>
        <span>
            <strong>Pakai CPL ini sebagai hasil Tahap 1</strong>
            Untuk CPL yang sudah final di dokumen, sehingga tahap 1 tidak perlu dijalankan dengan Gemini.
            @if ($adaCpl)<span class="lencana warn">menimpa 1_cpl.json (dicadangkan)</span>@endif
        </span>
    </label>

    <label class="pilihan">
        <input type="checkbox" name="pemetaan" value="1" data-timpa="{{ $adaPemetaan ? 'pemetaan (2_pemetaan.json)' : '' }}" @disabled(! $jumlah('mata_kuliah'))>
        <span>
            <strong>Pakai susunan MK ini sebagai hasil Tahap 2</strong>
            CPL dan BK tiap mata kuliah dari dokumen menjadi matriks pemetaan.
            @if ($adaPemetaan)<span class="lencana warn">menimpa 2_pemetaan.json (dicadangkan)</span>@endif
            @if (count($mkTerlepas))
                <span class="alert warn" style="display:block;margin:.5rem 0 0">
                    Mata kuliah berikut sudah punya CPMK/Sub-CPMK/RPS, tetapi namanya tidak ada di susunan MK ini, sehingga hasilnya
                    tidak akan tampil lagi: <strong>{{ implode(', ', $mkTerlepas) }}</strong>. Samakan namanya lewat Revisi hasil bila perlu.
                </span>
            @endif
        </span>
    </label>

    <button class="btn utama">Pratinjau sebelum menerapkan</button>
</form>
@endsection

@push('gaya')
<link rel="stylesheet" href="{{ asset('css/pemecah-review.css') }}?v={{ filemtime(public_path('css/pemecah-review.css')) }}">
@endpush

@push('skrip')
<script src="{{ asset('js/pemecah-review.js') }}?v={{ filemtime(public_path('js/pemecah-review.js')) }}" defer></script>
@endpush
