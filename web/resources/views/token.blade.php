@extends('layouts.app')
@section('judul', 'Pemakaian token')

@php
    $ringkas = fn ($n) => \App\Services\PemakaianToken::ringkas($n);
    $penuh = fn ($n) => number_format($n, 0, ',', '.');
@endphp

@section('isi')
<div class="kepala">
    <div>
        <h1>Pemakaian token</h1>
        <div class="sub">Setiap panggilan API dari web maupun CLI dicatat di <code>output/pemakaian_token.jsonl</code>.</div>
    </div>
    <a class="btn" href="{{ route('pengaturan') }}#batas">Atur batas token</a>
</div>

@unless ($ada)
    <div class="panel kosong">Belum ada pemakaian token. Catatan muncul setelah tahap dijalankan dengan API (bukan uji coba).</div>
@else

<div class="grid">
    @foreach ($tile as $t)
        <div class="panel tile">
            <div class="label">{{ $t['label'] }}</div>
            <div class="nilai" title="{{ $penuh($t['rekam']->sum('total')) }} token">{{ $ringkas($t['rekam']->sum('total')) }}</div>
            <div class="muted kecil">{{ $t['rekam']->count() }} panggilan API</div>
        </div>
    @endforeach
</div>

<div class="panel">
    <h2 id="batas">Kuota per penyedia</h2>
    <p class="muted kecil" style="margin-top:-.4rem">Urutan cadangan: Gemini → Groq → Qwen. Penyedia yang mencapai batasnya dilewati otomatis.</p>
    <div class="tabel-wrap">
        <table>
            <thead><tr><th>Penyedia</th><th style="width:40%">Pemakaian</th><th class="angka">Terpakai</th><th class="angka">Batas</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($bar as $b)
                @php($tingkat = \App\Services\PemakaianToken::tingkat($b['persen']))
                <tr>
                    <td><i class="kunci-seri" style="background:var(--seri-{{ $b['penyedia'] }})"></i>{{ $b['label'] }}
                        @unless ($b['ada_key'])<span class="lencana">tanpa API key</span>@endunless</td>
                    <td>
                        @if ($b['batas'])
                            <div class="meter {{ $tingkat['kelas'] }}" role="meter" aria-valuemin="0" aria-valuemax="{{ $b['batas'] }}"
                                 aria-valuenow="{{ $b['dipakai'] }}" aria-label="Token {{ $b['label'] }} {{ $b['periode'] }}"><span style="width:{{ $b['persen'] }}%"></span></div>
                            <span class="muted kecil">{{ str_replace('.', ',', $b['persen']) }}% · {{ $b['periode'] }}</span>
                        @else
                            <span class="muted kecil">{{ $b['periode'] }} · belum diberi batas</span>
                        @endif
                    </td>
                    <td class="angka">{{ $penuh($b['dipakai']) }}</td>
                    <td class="angka">{{ $b['batas'] ? $penuh($b['batas']) : '–' }}</td>
                    <td class="kecil">{{ $tingkat['label'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="kosong">Belum ada penyedia dengan API key.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="baris spasi">
        <h2 style="margin:0">Token per hari, 14 hari terakhir</h2>
        <div class="legenda" style="margin:0">
            @foreach ($penyedia as $p => $info)
                <span><i class="kunci-seri" style="background:var(--seri-{{ $p }})"></i>{{ $info['label'] }}</span>
            @endforeach
        </div>
    </div>
    <div class="grafik" id="grafik-harian" style="margin-top:1rem">
        <div class="sumbu-y">
            @foreach ([0, 0.25, 0.5, 0.75, 1] as $f)
                <span style="bottom:{{ $f * 100 }}%">{{ $ringkas($skalaMaks * $f) }}</span>
            @endforeach
        </div>
        <div class="plot">
            @foreach ([0.25, 0.5, 0.75, 1] as $f)
                <div class="garis" style="bottom:{{ $f * 100 }}%"></div>
            @endforeach
            @foreach ($perHari as $h)
                @php($isi = array_filter($h['per_penyedia']))
                <div class="kolom" tabindex="0"
                     data-tanggal="{{ $h['tanggal']->locale('id')->translatedFormat('l, j F Y') }}"
                     data-nilai='@json($h['per_penyedia'])' data-total="{{ $h['total'] }}"
                     aria-label="{{ $h['tanggal']->locale('id')->translatedFormat('j F') }}: {{ $penuh($h['total']) }} token">
                    @foreach ($isi as $p => $n)
                        <div @class(['ruas', 'atas' => $p === array_key_last($isi)])
                             style="height:{{ $n / $skalaMaks * 100 }}%;background:var(--seri-{{ $p }})"></div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="label-x" style="grid-column: 1 / -1">
            @foreach ($perHari as $i => $h)
                <span>{{ $i % 2 === 1 || $loop->last ? $h['tanggal']->format('j/n') : '' }}</span>
            @endforeach
        </div>
    </div>
    <details style="margin-top:.75rem">
        <summary class="kecil" style="cursor:pointer">Tampilkan sebagai tabel</summary>
        <div class="tabel-wrap" style="margin-top:.5rem">
            <table>
                <thead><tr><th>Tanggal</th>@foreach ($penyedia as $info)<th class="angka">{{ $info['label'] }}</th>@endforeach<th class="angka">Total</th></tr></thead>
                <tbody>
                @foreach (array_reverse($perHari) as $h)
                    <tr>
                        <td>{{ $h['tanggal']->locale('id')->translatedFormat('D, j M') }}</td>
                        @foreach ($h['per_penyedia'] as $n)<td class="angka">{{ $penuh($n) }}</td>@endforeach
                        <td class="angka"><strong>{{ $penuh($h['total']) }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr))">
    <div class="panel">
        <h2>Per tahap</h2>
        <div class="tabel-wrap">
            <table>
                <thead><tr><th>Tahap</th><th class="angka">Panggilan</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Total</th></tr></thead>
                <tbody>
                @foreach ($perTahap as $t)
                    <tr>
                        <td>{{ $t['label'] }}</td>
                        <td class="angka">{{ $t['panggilan'] }}</td>
                        <td class="angka">{{ $ringkas($t['input']) }}</td>
                        <td class="angka">{{ $ringkas($t['output'] + $t['berpikir']) }}</td>
                        <td class="angka"><strong>{{ $ringkas($t['total']) }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <h2>Per model</h2>
        <div class="tabel-wrap">
            <table>
                <thead><tr><th>Model</th><th class="angka">Panggilan</th><th class="angka">Total</th></tr></thead>
                <tbody>
                @foreach ($perModel as $m)
                    <tr>
                        <td><i class="kunci-seri" style="background:var(--seri-{{ $m['penyedia'] }})"></i>{{ $m['penyedia'] }}/{{ $m['model'] }}</td>
                        <td class="angka">{{ $m['panggilan'] }}</td>
                        <td class="angka"><strong>{{ $ringkas($m['total']) }}</strong></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <h2>Panggilan terbaru</h2>
    <div class="tabel-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Tahap</th><th>Penyedia/model</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Berpikir</th><th class="angka">Total</th><th></th></tr></thead>
            <tbody>
            @foreach ($terbaru as $r)
                <tr>
                    <td class="kecil muted" style="white-space:nowrap">{{ $r['waktu_c']->format('d M H:i') }}</td>
                    <td class="kecil">{{ config('rag.tahap.'.$r['tahap'].'.label', $r['tahap'] ?? '-') }}@if ($r['mk'] ?? null)<div class="muted">{{ $r['mk'] }}</div>@endif</td>
                    <td class="kecil"><i class="kunci-seri" style="background:var(--seri-{{ $r['penyedia'] }})"></i>{{ $r['penyedia'] }}/{{ $r['model'] }}
                        @if (($r['jenis'] ?? '') === 'embed')<span class="lencana">embedding</span>@endif</td>
                    <td class="angka">{{ $penuh($r['input'] ?? 0) }}</td>
                    <td class="angka">{{ $penuh($r['output'] ?? 0) }}</td>
                    <td class="angka">{{ ($r['berpikir'] ?? 0) ? $penuh($r['berpikir']) : '–' }}</td>
                    <td class="angka"><strong>{{ $penuh($r['total'] ?? 0) }}</strong>@if ($r['perkiraan'] ?? false)<div class="muted kecil" title="API tidak melaporkan token; diperkirakan dari panjang teks">perkiraan</div>@endif</td>
                    <td>@if ($r['run_id'] ?? null)<a class="kecil" href="{{ route('runs.show', $r['run_id']) }}">log</a>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endunless
@endsection

@push('skrip')
<script>
(() => {
    const grafik = document.getElementById('grafik-harian');
    if (!grafik) return;
    const label = @json(collect($penyedia)->map(fn ($p) => $p['label']));
    const fmt = n => Number(n).toLocaleString('id-ID');
    const tt = document.createElement('div');
    tt.className = 'tooltip-grafik';
    tt.hidden = true;
    document.body.appendChild(tt);

    // isi tooltip dengan textContent: nilai di depan (tebal), nama penyedia sekunder
    function isi(kolom) {
        tt.replaceChildren();
        const judul = document.createElement('div');
        judul.className = 'muted kecil';
        judul.textContent = kolom.dataset.tanggal;
        tt.appendChild(judul);
        const nilai = JSON.parse(kolom.dataset.nilai);
        for (const [p, n] of Object.entries(nilai)) {
            const baris = document.createElement('div');
            baris.className = 'baris-tt';
            const kunci = document.createElement('i');
            kunci.style.background = `var(--seri-${p})`;
            const nama = document.createElement('span');
            nama.className = 'muted';
            nama.textContent = label[p];
            const angka = document.createElement('strong');
            angka.textContent = fmt(n);
            baris.append(kunci, nama, angka);
            tt.appendChild(baris);
        }
        const total = document.createElement('div');
        total.className = 'baris-tt';
        total.style.borderTop = '1px solid var(--line)';
        total.style.paddingTop = '.25rem';
        const t1 = document.createElement('span'); t1.textContent = 'Total';
        const t2 = document.createElement('strong'); t2.textContent = fmt(kolom.dataset.total);
        total.append(t1, t2);
        tt.appendChild(total);
    }
    function letakkan(x, y) {
        const r = tt.getBoundingClientRect();
        tt.style.left = Math.min(x + 14, innerWidth - r.width - 8) + 'px';
        tt.style.top = Math.max(8, y - r.height - 12) + 'px';
    }
    grafik.querySelectorAll('.kolom').forEach(k => {
        k.addEventListener('pointerenter', () => { isi(k); tt.hidden = false; });
        k.addEventListener('pointermove', e => letakkan(e.clientX, e.clientY));
        k.addEventListener('pointerleave', () => tt.hidden = true);
        k.addEventListener('focus', () => { isi(k); tt.hidden = false; const r = k.getBoundingClientRect(); letakkan(r.left + r.width / 2, r.top + 40); });
        k.addEventListener('blur', () => tt.hidden = true);
    });
})();
</script>
@endpush
