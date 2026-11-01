@extends('layouts.app')
@section('judul', 'CPL')

@section('isi')
<div class="kepala">
    <div>
        <h1>Capaian Pembelajaran Lulusan (CPL)</h1>
        <div class="sub">Hasil tahap 1. Revisi bila perlu sebelum menjalankan pemetaan.</div>
    </div>
    <div class="baris">
        @if ($cpl)@include('hasil._aksi', ['nama' => '1_cpl'])@endif
        @include('partials.jalankan', ['tahap' => 'cpl', 'teks' => $cpl ? 'Jalankan ulang' : 'Jalankan tahap 1', 'ulang' => (bool) $cpl, 'utama' => ! $cpl])
    </div>
</div>

@if ($cpl)
    @include('hasil._review', ['namaReview' => '1_cpl'])
    @include('partials.peringatan', ['peringatan' => $peringatan])
    @foreach (\App\Services\Rag::RANAH as $ranah)
        @php($daftar = collect($cpl['cpl'])->where('ranah', $ranah))
        @continue($daftar->isEmpty())
        <div class="panel">
            <h2>{{ $ranah }} <span class="lencana">{{ $daftar->count() }}</span></h2>
            <div class="tabel-wrap">
                <table>
                    <thead><tr><th style="width:90px">Kode</th><th>Rumusan</th><th style="width:120px">Profil lulusan</th><th style="width:28%">Alasan</th></tr></thead>
                    <tbody>
                    @foreach ($daftar as $c)
                        <tr>
                            <td class="kode">{{ $c['kode'] }}</td>
                            <td>{{ $c['rumusan'] }}</td>
                            <td>@foreach ($c['profil_lulusan'] ?? [] as $pl)<span class="lencana info">{{ $pl }}</span> @endforeach</td>
                            <td class="muted kecil">{{ $c['alasan'] ?? '' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
    @php($lain = collect($cpl['cpl'])->whereNotIn('ranah', \App\Services\Rag::RANAH))
    @if ($lain->isNotEmpty())
        <div class="panel">
            <h2>Ranah lain</h2>
            <table><tbody>
            @foreach ($lain as $c)<tr><td class="kode">{{ $c['kode'] }}</td><td>{{ $c['ranah'] }}</td><td>{{ $c['rumusan'] }}</td></tr>@endforeach
            </tbody></table>
        </div>
    @endif
@else
    <div class="panel kosong">CPL belum dibuat. Pastikan index sudah ada, lalu jalankan tahap 1.</div>
@endif
@endsection
