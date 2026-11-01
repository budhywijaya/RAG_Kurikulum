<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') · RAG Kurikulum OBE</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v={{ filemtime(public_path('css/sidebar.css')) }}">
    @stack('gaya')
</head>
<body>
<a class="skip-link" href="#konten-utama">Lewati navigasi</a>
<div class="shell">
    <aside class="side" aria-label="Sidebar">
        <div class="sidebar-header">
            <a class="brand" href="{{ route('dashboard') }}">RAG Kurikulum OBE<small>CPL · CPMK · Sub-CPMK · RPS</small></a>
            <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Menu navigasi"
                    aria-controls="sidebar-content" aria-expanded="true" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                Menu
            </button>
        </div>
        <div class="sidebar-content" id="sidebar-content">
        @include('layouts._navigasi')

        <a class="token-sisi" href="{{ route('token') }}" style="display:block;color:inherit;text-decoration:none" aria-label="Rincian pemakaian token">
            <div class="judul-sisi">Token hari ini</div>
            <div class="angka-besar" title="{{ number_format($tokenHariIni, 0, ',', '.') }} token">{{ \App\Services\PemakaianToken::ringkas($tokenHariIni) }}</div>
            @forelse ($tokenBar as $t)
                @php($tingkat = \App\Services\PemakaianToken::tingkat($t['persen']))
                <div class="item">
                    <div class="baris spasi">
                        <span><i class="kunci-seri" style="background:var(--seri-{{ $t['penyedia'] }})"></i>{{ $t['label'] }}</span>
                        <span class="muted">{{ \App\Services\PemakaianToken::ringkas($t['dipakai']) }}@if ($t['batas']) / {{ \App\Services\PemakaianToken::ringkas($t['batas']) }}@endif</span>
                    </div>
                    @if ($t['batas'])
                        <div class="meter {{ $tingkat['kelas'] }}" role="meter" aria-valuemin="0" aria-valuemax="{{ $t['batas'] }}"
                             aria-valuenow="{{ $t['dipakai'] }}" aria-label="Token {{ $t['label'] }} {{ $t['periode'] }}"><span style="width:{{ $t['persen'] }}%"></span></div>
                        <div class="muted">{{ $t['periode'] }} · {{ $tingkat['label'] }}</div>
                    @else
                        <div class="muted">{{ $t['periode'] }} · tanpa batas</div>
                    @endif
                </div>
            @empty
                <div class="muted" style="margin-top:.4rem">Belum ada API key.</div>
            @endforelse
        </a>
        </div>
    </aside>

    <main class="main" id="konten-utama" tabindex="-1">
        @if ($runAktif && ! request()->routeIs('runs.show'))
            <div class="alert info baris spasi">
                <span><span class="titik"></span>&nbsp; {{ $runAktif->label }} sedang {{ $runAktif->status }}…</span>
                <a class="btn kecil" href="{{ route('runs.show', $runAktif) }}">Lihat log</a>
            </div>
        @endif
        @if (session('sukses'))
            <div class="alert ok">{{ session('sukses') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert bad">
                @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        @yield('isi')
    </main>
</div>
<script src="{{ asset('js/sidebar.js') }}?v={{ filemtime(public_path('js/sidebar.js')) }}" defer></script>
@stack('skrip')
</body>
</html>
