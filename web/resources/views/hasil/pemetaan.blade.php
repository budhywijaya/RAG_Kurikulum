@extends('layouts.app')
@section('judul', 'Pemetaan CPL–MK')

@section('isi')
<div class="kepala">
    <div>
        <h1>Matriks CPL terhadap Mata Kuliah</h1>
        <div class="sub">Hasil tahap 2. Daftar mata kuliah di sini dipakai untuk tahap 3–5.</div>
    </div>
    <div class="baris">
        @if ($ada)@include('hasil._aksi', ['nama' => '2_pemetaan'])@endif
        @include('partials.jalankan', ['tahap' => 'pemetaan', 'teks' => $ada ? 'Jalankan ulang' : 'Jalankan tahap 2', 'ulang' => $ada, 'utama' => ! $ada, 'nonaktif' => $cpl->isEmpty()])
    </div>
</div>

@if ($ada)
    @include('hasil._review', ['namaReview' => '2_pemetaan'])
    @include('partials.peringatan', ['peringatan' => $peringatan])

    <div class="panel">
        <div class="tabel-wrap">
            <table class="matriks">
                <thead>
                <tr>
                    <th>Mata kuliah</th><th>Smt</th><th>SKS</th>
                    @foreach ($kodeCpl as $k)<th class="pusat" title="{{ $cpl[$k]['rumusan'] ?? '' }}">{{ $k }}</th>@endforeach
                    <th>BK</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($mk as $m)
                    <tr>
                        <td>
                            @if ($m['ada_cpmk'])<a href="{{ route('hasil.mk', $m['slug']) }}">{{ $m['mata_kuliah'] }}</a>
                            @else{{ $m['mata_kuliah'] }}@endif
                        </td>
                        <td class="pusat">{{ $m['semester'] }}</td>
                        <td class="pusat">{{ $m['sks'] }}</td>
                        @foreach ($kodeCpl as $k)
                            <td class="cek">{{ in_array($k, $m['cpl_dibebankan']) ? '✓' : '' }}</td>
                        @endforeach
                        <td class="kecil">{{ implode(', ', $m['bahan_kajian'] ?? []) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3" class="muted kecil">Jumlah MK per CPL</td>
                    @foreach ($kodeCpl as $k)
                        <td class="pusat kecil muted">{{ collect($mk)->filter(fn ($m) => in_array($k, $m['cpl_dibebankan']))->count() }}</td>
                    @endforeach
                    <td></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>Alasan pemetaan</h2>
        <div class="tabel-wrap">
            <table>
                <thead><tr><th>Mata kuliah</th><th>CPL dibebankan</th><th>Alasan</th></tr></thead>
                <tbody>
                @foreach ($mk as $m)
                    <tr><td>{{ $m['mata_kuliah'] }}</td><td class="kecil">{{ implode(', ', $m['cpl_dibebankan']) }}</td><td class="muted kecil">{{ $m['alasan'] ?? '' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="panel kosong">Pemetaan belum dibuat. Jalankan tahap 2 setelah CPL selesai direview.</div>
@endif
@endsection
