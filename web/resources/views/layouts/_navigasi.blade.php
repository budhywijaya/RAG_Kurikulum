@php
    $logUjiCoba = request()->routeIs('runs.show') && ($run->dry_run ?? false);
    $dokumenAktif = request()->routeIs('dokumen.*', 'pemecah.*');
    $hasilAktif = request()->routeIs('hasil.*');
    $namaHasil = $hasilAktif ? (string) request()->route('nama') : '';
    $cplAktif = request()->routeIs('hasil.cpl') || $namaHasil === '1_cpl';
    $pemetaanAktif = request()->routeIs('hasil.pemetaan') || $namaHasil === '2_pemetaan';
    preg_match('/^[345]_(?:cpmk|subcpmk|rps)_(.+)$/', $namaHasil, $hasilMk);
    $slugAktif = request()->routeIs('hasil.mk') ? request()->route('slug') : ($hasilMk[1] ?? null);
    $prosesAktif = request()->routeIs('runs.*', 'uji-coba', 'uji-coba.*');
    $sistemAktif = request()->routeIs('token', 'pengaturan', 'pengaturan.*');
    $navHasilMk = collect($navMk)->filter(fn ($m) => $m['ada_cpmk'] || $m['ada_subcpmk'] || $m['ada_rps']);
@endphp
<nav class="nav" aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}" @class(['aktif' => request()->routeIs('dashboard')])
       @if (request()->routeIs('dashboard')) aria-current="page" @endif>Beranda</a>

    <details class="nav-section" data-nav-group="dokumen" data-nav-active="{{ $dokumenAktif ? 'true' : 'false' }}" @if ($dokumenAktif) open @endif>
        <summary>Dokumen</summary>
        <div class="nav-submenu">
            <a href="{{ route('dokumen.index') }}" @class(['aktif' => request()->routeIs('dokumen.*')])
               @if (request()->routeIs('dokumen.*')) aria-current="page" @endif>Dokumen &amp; Index</a>
            <a href="{{ route('pemecah.index') }}" @class(['aktif' => request()->routeIs('pemecah.*')])
               @if (request()->routeIs('pemecah.*')) aria-current="page" @endif>Pemecah dokumen</a>
        </div>
    </details>

    <details class="nav-section" data-nav-group="hasil" data-nav-active="{{ $hasilAktif ? 'true' : 'false' }}" @if ($hasilAktif) open @endif>
        <summary>Hasil Kurikulum</summary>
        <div class="nav-submenu">
            <a href="{{ route('hasil.cpl') }}" @class(['aktif' => $cplAktif])
               @if ($cplAktif) aria-current="page" @endif>1 · CPL</a>
            <a href="{{ route('hasil.pemetaan') }}" @class(['aktif' => $pemetaanAktif])
               @if ($pemetaanAktif) aria-current="page" @endif>2 · Pemetaan CPL–MK</a>
            <details class="nav-course-group" data-nav-group="mata-kuliah" data-nav-active="{{ $slugAktif !== null ? 'true' : 'false' }}" @if ($slugAktif !== null) open @endif>
                <summary><span>Hasil per mata kuliah</span><span class="nav-count" aria-label="{{ $navHasilMk->count() }} mata kuliah memiliki hasil">{{ $navHasilMk->count() }}</span></summary>
                <div class="nav-course-list">
                    <a href="{{ route('dashboard') }}#tahap-mk">Lihat semua mata kuliah</a>
                    @forelse ($navHasilMk as $m)
                        <a @class(['sub', 'aktif' => $slugAktif === $m['slug']])
                           href="{{ route('hasil.mk', $m['slug']) }}"
                           @if ($slugAktif === $m['slug']) aria-current="page" @endif>{{ $m['mata_kuliah'] }}</a>
                    @empty
                        <p class="nav-empty">Hasil mata kuliah belum tersedia.</p>
                    @endforelse
                </div>
            </details>
        </div>
    </details>

    <details class="nav-section" data-nav-group="proses" data-nav-active="{{ $prosesAktif ? 'true' : 'false' }}" @if ($prosesAktif) open @endif>
        <summary>Proses AI</summary>
        <div class="nav-submenu">
            <a href="{{ route('runs.index') }}" @class(['aktif' => request()->routeIs('runs.*') && ! $logUjiCoba])
               @if (request()->routeIs('runs.*') && ! $logUjiCoba) aria-current="page" @endif>Riwayat proses</a>
            <a href="{{ route('uji-coba') }}" @class(['aktif' => request()->routeIs('uji-coba', 'uji-coba.*') || $logUjiCoba])
               @if (request()->routeIs('uji-coba', 'uji-coba.*') || $logUjiCoba) aria-current="page" @endif>Uji coba (dry-run)</a>
        </div>
    </details>

    <details class="nav-section" data-nav-group="sistem" data-nav-active="{{ $sistemAktif ? 'true' : 'false' }}" @if ($sistemAktif) open @endif>
        <summary>Sistem</summary>
        <div class="nav-submenu">
            <a href="{{ route('token') }}" @class(['aktif' => request()->routeIs('token')])
               @if (request()->routeIs('token')) aria-current="page" @endif>Pemakaian token</a>
            <a href="{{ route('pengaturan') }}" @class(['aktif' => request()->routeIs('pengaturan', 'pengaturan.*')])
               @if (request()->routeIs('pengaturan', 'pengaturan.*')) aria-current="page" @endif>Pengaturan</a>
        </div>
    </details>
</nav>
