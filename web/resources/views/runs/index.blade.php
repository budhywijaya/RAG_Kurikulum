@extends('layouts.app')
@section('judul', 'Riwayat proses')

@section('isi')
<div class="kepala">
    <div>
        <h1>Riwayat proses</h1>
        <div class="sub">Setiap tahap dijalankan di latar belakang oleh worker antrean.</div>
    </div>
</div>
<div class="panel">
    @include('runs._tabel', ['runs' => $runs])
    <div style="margin-top:1rem">{{ $runs->links('pagination::simple-default') }}</div>
</div>
@endsection
