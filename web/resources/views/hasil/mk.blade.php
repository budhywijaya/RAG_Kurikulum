@extends('layouts.app')
@section('judul', $mk['mata_kuliah'])

@php
    $nama = $mk['mata_kuliah'];
    $berkas = [
        'cpmk' => \App\Services\Rag::namaHasil('cpmk', $nama),
        'subcpmk' => \App\Services\Rag::namaHasil('subcpmk', $nama),
        'rps' => \App\Services\Rag::namaHasil('rps', $nama),
    ];
    $data = ['cpmk' => $cpmk, 'subcpmk' => $sub, 'rps' => $rps];
    $prasyarat = ['cpmk' => true, 'subcpmk' => (bool) $cpmk, 'rps' => (bool) $sub];
    $judulTab = ['cpmk' => '3 · CPMK', 'subcpmk' => '4 · Sub-CPMK', 'rps' => '5 · RPS'];
@endphp

@section('isi')
<div class="kepala">
    <div>
        <h1>{{ $nama }}</h1>
        <div class="sub">Semester {{ $mk['semester'] }} · {{ $mk['sks'] }} SKS · CPL dibebankan:
            @foreach ($mk['cpl_dibebankan'] as $k)<span class="lencana info" title="{{ $cpl[$k]['rumusan'] ?? '' }}">{{ $k }}</span> @endforeach
            · BK: {{ implode(', ', $mk['bahan_kajian'] ?? []) }}
        </div>
    </div>
</div>

<nav class="tab">
    @foreach ($judulTab as $kunci => $judul)
        <a href="{{ route('hasil.mk', [$mk['slug'], 'tab' => $kunci]) }}" @class(['aktif' => $tab === $kunci])>
            {{ $judul }}
            @if ($data[$kunci])
                <span class="lencana {{ in_array($reviewTab[$kunci]['status'], ['direview', 'final']) ? 'ok' : 'warn' }}">{{ $reviewTab[$kunci]['label'] }}</span>
            @endif
        </a>
    @endforeach
</nav>

<div class="baris spasi" style="margin-bottom:1rem">
    <div>@if ($data[$tab])@include('hasil._aksi', ['nama' => $berkas[$tab]])@endif</div>
    @include('partials.jalankan', [
        'tahap' => $tab, 'mkNama' => $nama,
        'teks' => $data[$tab] ? 'Jalankan ulang' : 'Jalankan '.$judulTab[$tab],
        'ulang' => (bool) $data[$tab], 'nonaktif' => ! $prasyarat[$tab], 'utama' => ! $data[$tab],
    ])
</div>

@if (! $data[$tab])
    <div class="panel kosong">
        @if ($prasyarat[$tab]) Belum dibuat. Jalankan tahap ini. @else Selesaikan tahap sebelumnya dulu. @endif
    </div>
@else
    @include('hasil._review', ['namaReview' => $berkas[$tab]])
    @include('partials.peringatan', ['peringatan' => $peringatan[$tab]])

    {{-- ===================== CPMK ===================== --}}
    @if ($tab === 'cpmk')
        <div class="panel">
            <div class="tabel-wrap">
                <table>
                    <thead><tr><th style="width:90px">Kode</th><th>Rumusan</th><th>CPL</th><th>Bloom</th><th>Kata kerja</th></tr></thead>
                    <tbody>
                    @foreach ($cpmk['cpmk'] as $c)
                        <tr>
                            <td class="kode">{{ $c['kode'] }}</td>
                            <td>{{ $c['rumusan'] }}</td>
                            <td>@foreach ($c['cpl_terkait'] ?? [] as $k)<span class="lencana info" title="{{ $cpl[$k]['rumusan'] ?? '' }}">{{ $k }}</span> @endforeach</td>
                            <td><span class="lencana">{{ $c['level_bloom'] ?? '' }}</span></td>
                            <td class="muted">{{ $c['kata_kerja'] ?? '' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if (! empty($cpmk['catatan_revisi']))
            <div class="panel"><h2>Catatan revisi</h2><p>{{ $cpmk['catatan_revisi'] }}</p></div>
        @endif
    @endif

    {{-- ===================== SUB-CPMK ===================== --}}
    @if ($tab === 'subcpmk')
        <div class="panel">
            <div class="tabel-wrap">
                <table>
                    <thead><tr><th style="width:110px">Kode</th><th>Rumusan</th><th>CPMK</th><th>Bloom</th><th style="width:32%">Indikator</th></tr></thead>
                    <tbody>
                    @foreach ($sub['sub_cpmk'] as $s)
                        <tr>
                            <td class="kode">{{ $s['kode'] }}</td>
                            <td>{{ $s['rumusan'] }}</td>
                            <td><span class="lencana info">{{ $s['cpmk_terkait'] ?? '' }}</span></td>
                            <td><span class="lencana">{{ $s['level_bloom'] ?? '' }}</span></td>
                            <td class="kecil"><ul>@foreach ($s['indikator'] ?? [] as $i)<li>{{ $i }}</li>@endforeach</ul></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===================== RPS ===================== --}}
    @if ($tab === 'rps')
        <div class="panel">
            <h2>Rencana Pembelajaran Semester</h2>
            <p><strong>Deskripsi:</strong> {{ $rps['deskripsi'] ?? '' }}</p>
            @if ($cpmk)
                <h3>CPMK</h3>
                <ul>@foreach ($cpmk['cpmk'] as $c)<li><strong>{{ $c['kode'] }}</strong> {{ $c['rumusan'] }} ({{ $c['level_bloom'] }})</li>@endforeach</ul>
            @endif
        </div>
        <div class="panel">
            <div class="baris spasi">
                <h2>Rencana mingguan</h2>
                <span class="muted kecil">Total bobot: {{ round(array_sum(array_column($rps['pertemuan'], 'bobot_persen')), 2) }}%</span>
            </div>
            <div class="tabel-wrap">
                <table>
                    <thead><tr><th>Mg</th><th>Sub-CPMK</th><th>Materi</th><th>Metode</th><th>Pengalaman belajar</th><th>Penilaian</th><th>Bobot</th></tr></thead>
                    <tbody>
                    @foreach (collect($rps['pertemuan'])->sortBy('minggu') as $p)
                        <tr @class(['ujian' => in_array($p['sub_cpmk'], ['UTS', 'UAS'])])>
                            <td class="kode">{{ $p['minggu'] }}</td>
                            <td class="kode">{{ $p['sub_cpmk'] }}</td>
                            <td>{{ $p['materi'] }}</td>
                            <td class="kecil">{{ $p['metode_pembelajaran'] }}</td>
                            <td class="kecil">{{ $p['pengalaman_belajar'] }}</td>
                            <td class="kecil">{{ $p['bentuk_penilaian'] }}</td>
                            <td style="white-space:nowrap">{{ rtrim(rtrim(number_format($p['bobot_persen'], 2, ',', ''), '0'), ',') }}%</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="panel">
            <h2>Referensi</h2>
            <ol>@foreach ($rps['referensi'] ?? [] as $r)<li>{{ $r }}</li>@endforeach</ol>
        </div>
    @endif
@endif
@endsection
