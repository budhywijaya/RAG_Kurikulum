@extends('layouts.app')
@section('judul', 'Revisi '.$nama)
@section('isi')
<div class="kepala"><div><h1>Revisi hasil kurikulum</h1><div class="sub">{{ $nama }} · Periksa dan perbaiki isian sebelum melanjutkan. Versi sebelumnya dicadangkan saat disimpan.</div></div><a class="btn" href="{{ $kembali }}">Kembali</a></div>
<form method="post" action="{{ $aksi ?? route('hasil.update', $nama) }}" id="form-edit">
@csrf @method('put')
<div class="panel">
<div class="baris editor-toolbar"><button type="button" class="btn" id="mode-editor" aria-controls="form-fields raw-editor" aria-describedby="editor-help">Gunakan formulir</button><span class="muted kecil" id="editor-help">Editor JSON lanjutan</span></div>
<div id="form-fields" hidden></div>
<div id="raw-editor"><label for="isi">Data JSON</label><textarea class="json" name="isi" id="isi" spellcheck="false">{{ old('isi', $teks) }}</textarea></div>
<div class="baris spasi editor-footer"><span id="cek-json" role="status" aria-live="polite"></span><button class="btn utama">Simpan revisi</button></div>
</div></form>
@endsection
@push('gaya')
<link rel="stylesheet" href="{{ asset('css/editor-hasil.css') }}?v={{ filemtime(public_path('css/editor-hasil.css')) }}">
@endpush
@push('skrip')
<script src="{{ asset('js/editor-hasil-model.js') }}?v={{ filemtime(public_path('js/editor-hasil-model.js')) }}" defer></script>
<script src="{{ asset('js/editor-hasil.js') }}?v={{ filemtime(public_path('js/editor-hasil.js')) }}" defer></script>
@endpush
