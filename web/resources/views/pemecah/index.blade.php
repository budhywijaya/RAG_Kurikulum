@extends('layouts.app')
@section('judul', 'Pemecah dokumen')

@section('isi')
<div class="kepala">
    <div>
        <h1>Pemecah dokumen kurikulum</h1>
        <div class="sub">Ambil profil lulusan, CPL, bahan kajian, susunan MK, dan CPMK dari dokumen kurikulum (PDF) secara otomatis.</div>
    </div>
</div>

<div class="panel">
    <h2>Alurnya</h2>
    <div class="alur">
        <div class="langkah"><div class="judul">1 · Unggah</div><div class="kecil muted">Dokumen kurikulum utuh (.pdf/.md/.txt). Disimpan di <code>dokumen/{{ config('rag.folder_sumber') }}/</code>, tidak dibaca langsung oleh RAG.</div></div>
        <div class="langkah"><div class="judul">2 · Pilih halaman</div><div class="kecil muted">Halaman yang memuat kode PL/CPL/BK/MK/CPMK dipilih otomatis tanpa Gemini. Perkiraan token tampil langsung.</div></div>
        <div class="langkah"><div class="judul">3 · Ekstrak</div><div class="kecil muted">Hanya halaman terpilih dikirim ke Gemini, sekali saja. Bisa diuji coba dulu tanpa Gemini.</div></div>
        <div class="langkah"><div class="judul">4 · Review &amp; terapkan</div><div class="kecil muted">Periksa dan revisi hasilnya, lalu simpan sebagai Landasan Kurikulum, Referensi Pendukung, atau hasil Tahap 1/2.</div></div>
    </div>
</div>

<div class="panel">
    <h2>Unggah dokumen kurikulum</h2>
    <form method="post" action="{{ route('pemecah.store') }}" enctype="multipart/form-data" class="baris">
        @csrf
        <input type="file" name="file" accept=".pdf,.md,.txt" required style="flex:1;min-width:220px">
        <button class="btn utama">Unggah</button>
    </form>
    <p class="muted kecil" style="margin-bottom:0">PDF hasil scan (gambar) tidak bisa dibaca; jalankan OCR dulu.</p>
</div>

<div class="panel">
    <h2>Dokumen sumber</h2>
    @if (count($sumber))
        <div class="tabel-wrap">
            <table>
                <thead><tr><th>Berkas</th><th>Ukuran</th><th>Hasil ekstraksi</th><th></th></tr></thead>
                <tbody>
                @foreach ($sumber as $s)
                    @php($h = $hasil[$s['slug']] ?? null)
                    <tr>
                        <td>{{ $s['nama'] }}</td>
                        <td class="muted kecil" style="white-space:nowrap">{{ number_format($s['ukuran'] / 1024, 0, ',', '.') }} KB</td>
                        <td>
                            @if ($h)
                                <a href="{{ route('pemecah.hasil', $h['slug']) }}">
                                    {{ $h['jumlah']['profil_lulusan'] }} PL · {{ $h['jumlah']['cpl'] }} CPL · {{ $h['jumlah']['bahan_kajian'] }} BK ·
                                    {{ $h['jumlah']['mata_kuliah'] }} MK · {{ $h['jumlah']['cpmk'] }} CPMK
                                </a>
                                <div class="muted kecil">{{ date('d M Y H:i', $h['diubah']) }}</div>
                            @else
                                <span class="lencana">belum</span>
                            @endif
                        </td>
                        <td style="text-align:right"><a class="btn kecil {{ $h ? '' : 'utama' }}" href="{{ route('pemecah.pindai', $s['nama']) }}">{{ $h ? 'Ekstrak ulang' : 'Pilih halaman →' }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="kosong">Belum ada dokumen. Unggah dokumen kurikulum di atas.</div>
    @endif
</div>
@endsection
