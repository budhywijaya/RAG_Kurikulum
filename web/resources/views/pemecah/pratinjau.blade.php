@extends('layouts.app')
@section('judul', 'Pratinjau penerapan')

@section('isi')
<div class="kepala">
    <div><h1>Pratinjau penerapan</h1><p class="sub">{{ $h['sumber'] }} · periksa tujuan dan perubahan sebelum menulis.</p></div>
    <a class="btn" href="{{ route('pemecah.hasil', $slug) }}#form-terapkan">Kembali / ubah pilihan</a>
</div>
<p class="alert info">Belum ada berkas yang ditulis. Hanya tujuan yang dipilih di bawah ini yang akan diterapkan.</p>
@foreach ($tujuan as $kunci => $t)
<section class="panel pemecah-diff">
    <h2><span class="lencana {{ $t['status'] === 'Ditimpa' ? 'warn' : 'info' }}">{{ $t['status'] }}</span> <code>{{ $t['path'] }}</code></h2>
    <p>{{ $t['jumlah'] }} {{ $t['label'] }} dari hasil ekstraksi.</p>
    @if ($t['status'] === 'Dilewati')
        <p>Tidak ada item untuk tujuan ini; berkas lama tidak akan diubah.</p>
    @elseif ($t['status'] === 'Ditimpa')
        @if (in_array($kunci, ['cpl', 'pemetaan']))
            <p>Hasil yang sekarang akan ditimpa (salinannya disimpan di <code>output/riwayat/</code>).</p>
        @else
            <p class="alert warn">Dokumen dengan nama yang sama diganti seluruhnya. Dokumen Landasan Kurikulum dan Referensi Pendukung tidak dicadangkan otomatis.</p>
        @endif
    @endif
    @if (isset($t['bedaValid']) && $t['status'] !== 'Dilewati')
        @if (! $t['bedaValid'])
            <p class="alert warn">Berkas lama tidak dapat dibandingkan sebagai daftar {{ $t['label'] }}. Periksa berkas lama sebelum menimpa.</p>
        @else
            <p class="muted kecil">Perbedaan isi CPL berdasarkan kode; MK berdasarkan nama. Alasan/provenans tidak dibandingkan. Nama yang berubah tampil sebagai hapus + tambah.</p>
            @forelse ($t['beda'] as $b)
                <details class="panel" open>
                    <summary>{{ $b['aksi'] }}: {{ $b['kode'] }}</summary>
                    @if ($b['lama'] !== null)<h3>Sebelum</h3><pre>{{ json_encode($b['lama'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                    @if ($b['baru'] !== null)<h3>Sesudah</h3><pre>{{ json_encode($b['baru'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                </details>
            @empty
                <p>Tidak ada perubahan isi pada kolom yang dibandingkan; berkas tetap akan ditulis ulang dengan provenans sumber ekstraksi.</p>
            @endforelse
        @endif
    @endif
</section>
@endforeach
@if (count($mkTerlepas))
<div class="alert warn">Mata kuliah berikut sudah punya CPMK/Sub-CPMK/RPS, tetapi namanya tidak ada di susunan MK ini, sehingga hasilnya tidak akan tampil lagi: <strong>{{ implode(', ', $mkTerlepas) }}</strong>. Samakan namanya lewat Revisi hasil bila perlu.</div>
@endif
<form method="post" action="{{ route('pemecah.terapkan', $slug) }}" class="panel" id="form-konfirmasi-terapkan">
    @csrf
    <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
    @foreach ($pilih as $kunci => $nilai)<input type="hidden" name="{{ $kunci }}" value="1">@endforeach
    @foreach ($tujuan as $kunci => $t)
        @if (in_array($kunci, ['cpl', 'pemetaan']) && $t['status'] === 'Ditimpa')<input type="hidden" data-timpa="{{ $t['path'] }}">@endif
    @endforeach
    <label class="review-konfirmasi"><input type="checkbox" name="konfirmasi" value="1" required><span>Saya sudah memeriksa ringkasan ini dan menyetujui penambahan/penggantian berkas yang dipilih.</span></label>
    <button class="btn utama">Konfirmasi dan terapkan</button>
</form>
@endsection

@push('gaya')
<link rel="stylesheet" href="{{ asset('css/pemecah-review.css') }}?v={{ filemtime(public_path('css/pemecah-review.css')) }}">
@endpush
@push('skrip')
<script src="{{ asset('js/pemecah-review.js') }}?v={{ filemtime(public_path('js/pemecah-review.js')) }}" defer></script>
@endpush
