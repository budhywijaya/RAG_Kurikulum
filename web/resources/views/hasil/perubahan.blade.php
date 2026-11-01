@extends('layouts.app')
@section('judul', 'Bandingkan perubahan')
@section('isi')
<div class="kepala"><div><h1>Bandingkan perubahan</h1><p class="muted">{{ $nama }} · Perbandingan terhadap basis saat review atau sebelum revisi pertama melalui aplikasi.</p></div><a class="btn" href="{{ $kembali }}">Kembali ke hasil</a></div>
@forelse ($perubahan as $p)
<section class="panel">
    <h2>{{ $p['nama'] }}</h2>
    <div class="review-diff">
        <div><h3>Sebelum</h3><pre class="log">{{ json_encode($p['sebelum'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>
        <div><h3>Sekarang</h3><pre class="log">{{ json_encode($p['sesudah'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>
    </div>
</section>
@empty
<div class="panel kosong">Tidak ada perubahan terhadap basis yang tersimpan, atau hasil lama belum memiliki basis review. Periksa isi hasil sebelum menandainya direview.</div>
@endforelse
@endsection
