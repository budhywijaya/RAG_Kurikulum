@extends('layouts.app')
@section('judul', 'Proses #'.$run->id)

@section('isi')
<div class="kepala">
    <div>
        <h1>{{ $run->label }}</h1>
        <div class="sub baris">
            <span id="status">@include('runs._status', ['run' => $run])</span>
            @if ($run->dry_run)<span class="lencana">uji coba</span>@else<span class="lencana info">Gemini</span>@endif
            @if ($run->halaman)<span class="muted kecil">halaman {{ $run->halaman }}</span>@endif
            <span id="durasi" class="muted kecil">{{ $run->durasi }}</span>
            @if (! $run->selesai)<span id="titik" class="titik"></span>@endif
        </div>
    </div>
    <div class="baris">
        @if ($run->status === 'antri')
            <form method="post" action="{{ route('runs.cancel', $run) }}" class="inline">@csrf
                <button class="btn bahaya">Batalkan</button>
            </form>
        @endif
        @if ($run->tahap === 'ekstrak' && $run->berkas)
            <a class="btn" href="{{ route('pemecah.pindai', $run->berkas) }}">← Pilih halaman</a>
        @endif
        @if ($run->dry_run && $run->tahap !== 'ekstrak')
            <a class="btn" href="{{ route('uji-coba') }}">← Uji coba</a>
        @elseif (! $run->dry_run && $run->status === 'selesai')
            <a class="btn utama" href="{{ $tautanHasil }}">Lihat hasil →</a>
        @endif
    </div>
</div>

@if ($run->dry_run)
    <div class="alert info">
        Uji coba: Gemini tidak dipanggil dan jawaban memakai contoh tetap dari skrip, jadi isi hasil dan peringatan
        validasinya tidak mencerminkan kurikulum Anda. Data asli tidak berubah.
    </div>
@endif

@if ($run->status === 'antri')
    <div class="alert info" id="info-antri">
        Menunggu worker antrean. Jika status tidak berubah, pastikan worker berjalan:
        <code>php artisan queue:work --timeout={{ config('rag.timeout') + 60 }}</code>
    </div>
@endif

@if ($run->status === 'selesai' && count($run->peringatan))
    @include('partials.peringatan', ['peringatan' => $run->peringatan])
@endif

<div class="panel">
    <h2>Log</h2>
    <pre class="log" id="log">{{ $run->log ?: 'Menunggu output…' }}</pre>
</div>

@if ($token->isNotEmpty())
    <div class="panel">
        <div class="baris spasi">
            <h2 style="margin:0">Pemakaian token proses ini</h2>
            <strong>{{ number_format($token->sum('total'), 0, ',', '.') }} token</strong>
        </div>
        <div class="tabel-wrap" style="margin-top:.75rem">
            <table>
                <thead><tr><th>Waktu</th><th>Penyedia/model</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Berpikir</th><th class="angka">Total</th></tr></thead>
                <tbody>
                @foreach ($token as $r)
                    <tr>
                        <td class="kecil muted">{{ $r['waktu_c']->format('H:i:s') }}</td>
                        <td class="kecil"><i class="kunci-seri" style="background:var(--seri-{{ $r['penyedia'] }})"></i>{{ $r['penyedia'] }}/{{ $r['model'] }}
                            @if (($r['jenis'] ?? '') === 'embed')<span class="lencana">embedding</span>@endif</td>
                        <td class="angka">{{ number_format($r['input'] ?? 0, 0, ',', '.') }}</td>
                        <td class="angka">{{ number_format($r['output'] ?? 0, 0, ',', '.') }}</td>
                        <td class="angka">{{ ($r['berpikir'] ?? 0) ? number_format($r['berpikir'], 0, ',', '.') : '–' }}</td>
                        <td class="angka"><strong>{{ number_format($r['total'] ?? 0, 0, ',', '.') }}</strong>@if ($r['perkiraan'] ?? false) <span class="muted kecil">(perkiraan)</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($run->prompt)
    <details class="panel">
        <summary class="baris spasi" style="cursor:pointer">
            <strong>Prompt {{ $run->dry_run ? 'yang akan dikirim' : 'yang dikirim' }} ke Gemini</strong>
            <span class="muted kecil">~{{ number_format(intdiv(mb_strlen($run->prompt), 4), 0, ',', '.') }} token</span>
        </summary>
        <div class="baris" style="justify-content:flex-end;margin:.75rem 0 .5rem">
            <button type="button" class="btn kecil" id="salin-prompt">Salin prompt</button>
        </div>
        <pre class="log" id="prompt">{{ $run->prompt }}</pre>
    </details>
@endif
@endsection

@push('skrip')
<script>
(() => {
    document.getElementById('salin-prompt')?.addEventListener('click', async e => {
        await navigator.clipboard.writeText(document.getElementById('prompt').textContent);
        e.target.textContent = 'Tersalin ✓';
    });

    @unless ($run->selesai)
    const url = @json(route('runs.status', $run));
    const log = document.getElementById('log');
    const kelas = {antri: '', berjalan: 'warn', selesai: 'ok', gagal: 'bad'};

    async function tarik() {
        let d;
        try { d = await (await fetch(url, {headers: {Accept: 'application/json'}})).json(); }
        catch { return setTimeout(tarik, 3000); }

        // muat ulang saat selesai agar peringatan, prompt, dan tautan hasil tampil
        if (d.selesai) return location.reload();

        const diBawah = log.scrollTop + log.clientHeight >= log.scrollHeight - 30;
        if (d.log) log.textContent = d.log;
        if (diBawah) log.scrollTop = log.scrollHeight;

        const st = document.querySelector('#status [data-status]');
        st.textContent = d.status;
        st.className = 'lencana ' + (kelas[d.status] || '');
        document.getElementById('durasi').textContent = d.durasi || '';
        if (d.status !== 'antri') document.getElementById('info-antri')?.remove();
        setTimeout(tarik, 1500);
    }
    log.scrollTop = log.scrollHeight;
    setTimeout(tarik, 1000);
    @endunless
})();
</script>
@endpush
