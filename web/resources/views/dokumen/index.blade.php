@extends('layouts.app')
@section('judul', 'Dokumen')

@section('isi')
<div class="kepala">
    <div>
        <h1>Dokumen &amp; Index</h1>
        <div class="sub">Format yang didukung: .md, .txt, .pdf</div>
    </div>
</div>

<div class="panel">
    <div class="baris spasi">
        <div>
            <h2 style="margin:0">Index RAG</h2>
            <div class="muted kecil">
                @if ($index['ada'])
                    {{ $index['chunk'] }} chunk dari {{ $index['dokumen'] }} dokumen · dibuat {{ date('d M Y H:i', $index['diubah']) }}
                    @if ($index['usang'])<span class="lencana warn">Referensi Pendukung telah berubah, index ulang</span>@endif
                @else
                    Index belum dibuat.
                @endif
            </div>
        </div>
        @include('partials.jalankan', ['tahap' => 'index', 'teks' => $index['ada'] ? 'Index ulang' : 'Buat index', 'utama' => ! $index['ada'] || $index['usang']])
    </div>
</div>

<div class="panel">
    <h2>Unggah dokumen</h2>
    <form method="post" action="{{ route('dokumen.store') }}" enctype="multipart/form-data" class="baris" style="align-items:flex-end">
        @csrf
        <div style="flex:1;min-width:220px">
            <label for="folder">Jenis dokumen</label>
            <select name="folder" id="folder">
                @foreach (config('rag.folder_dokumen') as $kunci => $label)
                    <option value="{{ $kunci }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1;min-width:220px">
            <label for="file">Berkas</label>
            <input type="file" name="file[]" id="file" multiple accept=".md,.txt,.pdf" required>
        </div>
        <button class="btn utama">Unggah</button>
    </form>
    <p class="muted kecil" style="margin-top:.75rem">
        <strong>Landasan Kurikulum</strong>: regulasi, pedoman, profil lulusan, dan struktur program studi yang harus diikuti dalam penyusunan kurikulum. Digunakan utuh pada setiap penyusunan, jadi jaga tetap ringkas.<br>
        <strong>Referensi Pendukung</strong>: RPS, kurikulum, atau dokumen pembanding. AI mengambil bagian yang relevan sebagai bahan pendukung penyusunan. Jalankan index ulang setelah menambah atau mengubah dokumen.
    </p>
</div>

@foreach ($folder as $kunci => $f)
    <div class="panel">
        <h2>{{ $f['label'] }}</h2>
        <p class="muted kecil"><code>{{ $f['path'] }}/</code></p>
        @if (count($f['file']))
            <div class="tabel-wrap">
                <table>
                    <thead><tr><th>Nama berkas</th><th>Ukuran</th><th>Diubah</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($f['file'] as $d)
                        <tr>
                            <td><a href="{{ route('dokumen.show', [$kunci, $d['nama']]) }}" target="_blank">{{ $d['nama'] }}</a></td>
                            <td class="muted">{{ number_format($d['ukuran'] / 1024, 1, ',', '.') }} KB</td>
                            <td class="muted kecil">{{ date('d M Y H:i', $d['diubah']) }}</td>
                            <td style="text-align:right">
                                <form class="inline" method="post" action="{{ route('dokumen.destroy', [$kunci, $d['nama']]) }}"
                                      onsubmit="return confirm('Hapus {{ addslashes($d['nama']) }}?')">
                                    @csrf @method('delete')
                                    <button class="btn kecil bahaya">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="kosong">Belum ada dokumen.</div>
        @endif
    </div>
@endforeach
@endsection
