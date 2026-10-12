<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') · RAG Kurikulum OBE</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="shell">
    <aside class="side">
        <div class="brand">RAG Kurikulum OBE<small>CPL · CPMK · Sub-CPMK · RPS</small></div>
        <nav class="nav">
            <a href="{{ route('dashboard') }}" @class(['aktif' => request()->routeIs('dashboard')])>Beranda</a>
            <a href="{{ route('dokumen.index') }}" @class(['aktif' => request()->routeIs('dokumen.*')])>Dokumen &amp; Index</a>
            <a href="{{ route('pemecah.index') }}" @class(['aktif' => request()->routeIs('pemecah.*')])>Pemecah dokumen</a>
            @php($logUjiCoba = request()->routeIs('runs.show') && ($run->dry_run ?? false))
            <a href="{{ route('runs.index') }}" @class(['aktif' => request()->routeIs('runs.*') && ! $logUjiCoba])>Riwayat proses</a>
            <a href="{{ route('uji-coba') }}" @class(['aktif' => request()->routeIs('uji-coba') || $logUjiCoba])>Uji coba (dry-run)</a>

            <div class="grup">Hasil</div>
            <a href="{{ route('hasil.cpl') }}" @class(['aktif' => request()->routeIs('hasil.cpl')])>1 · CPL</a>
            <a href="{{ route('hasil.pemetaan') }}" @class(['aktif' => request()->routeIs('hasil.pemetaan')])>2 · Pemetaan CPL–MK</a>
            @foreach ($navMk as $m)
                @if ($m['ada_cpmk'])
                    <a class="sub @if (request()->route('slug') === $m['slug']) aktif @endif"
                       href="{{ route('hasil.mk', $m['slug']) }}">{{ $m['mata_kuliah'] }}</a>
                @endif
            @endforeach

            <div class="grup">Sistem</div>
            <a href="{{ route('token') }}" @class(['aktif' => request()->routeIs('token')])>Pemakaian token</a>
            <a href="{{ route('pengaturan') }}" @class(['aktif' => request()->routeIs('pengaturan')])>Pengaturan</a>
        </nav>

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
    </aside>

    <main class="main">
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
@stack('skrip')
</body>
</html>
