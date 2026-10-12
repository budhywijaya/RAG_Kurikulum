@extends('layouts.app')
@section('judul', 'Revisi '.$nama)

@section('isi')
<div class="kepala">
    <div>
        <h1>Revisi {{ $nama }}.json</h1>
        <div class="sub">Tahap berikutnya selalu membaca berkas ini. Versi sebelumnya disalin ke <code>{{ $nama }}.json.bak</code> saat disimpan.</div>
    </div>
    <a class="btn" href="{{ $kembali }}">← Kembali</a>
</div>

<form method="post" action="{{ $aksi ?? route('hasil.update', $nama) }}" id="form-edit">
    @csrf @method('put')
    <div class="panel">
        <textarea class="json" name="isi" id="isi" spellcheck="false">{{ old('isi', $teks) }}</textarea>
        <div class="baris spasi" style="margin-top:.75rem">
            <span id="cek-json" class="kecil muted"></span>
            <span class="baris">
                <button type="button" class="btn" id="rapikan">Rapikan</button>
                <button class="btn utama">Simpan revisi</button>
            </span>
        </div>
    </div>
</form>
@endsection

@push('skrip')
<script>
(() => {
    const isi = document.getElementById('isi');
    const info = document.getElementById('cek-json');
    const cek = () => {
        try { JSON.parse(isi.value); info.textContent = 'JSON valid'; info.style.color = 'var(--ok)'; return true; }
        catch (e) { info.textContent = 'JSON tidak valid: ' + e.message; info.style.color = 'var(--bad)'; return false; }
    };
    isi.addEventListener('input', cek);
    isi.addEventListener('keydown', e => {
        if (e.key === 'Tab') {
            e.preventDefault();
            const s = isi.selectionStart;
            isi.setRangeText('  ', s, isi.selectionEnd, 'end');
        }
    });
    document.getElementById('rapikan').onclick = () => {
        if (cek()) isi.value = JSON.stringify(JSON.parse(isi.value), null, 2);
    };
    document.getElementById('form-edit').onsubmit = () => cek() || confirm('JSON tidak valid. Tetap kirim?');
    cek();
})();
</script>
@endpush
