@extends('layouts.app')
@section('judul', 'Pengaturan')

@php
    $penyedia = \App\Services\Pengaturan::PENYEDIA;
    $periode = \App\Services\Pengaturan::PERIODE;
    $keterangan = [
        'gemini' => 'Penyedia utama. Juga dipakai untuk embedding (indexing dan retrieval).',
        'groq' => 'Cadangan pertama: sangat cepat. Kuota gratisnya per menit kecil, jadi prompt besar (mis. ekstraksi dokumen) bisa ditolak lalu dilewati.',
        'qwen' => 'Cadangan kedua, lewat Alibaba Cloud Model Studio (DashScope). Ganti base URL untuk wilayah lain atau layanan kompatibel OpenAI lainnya.',
    ];
@endphp

@section('isi')
<div class="kepala">
    <div>
        <h1>Pengaturan</h1>
        <div class="sub">Diteruskan sebagai variabel lingkungan ke rag_kurikulum.py setiap kali tahap dijalankan.</div>
    </div>
</div>

<div class="alert info">
    <strong>Urutan cadangan:</strong> Gemini (model utama) → Gemini (model cadangan) → Groq → Qwen.
    Jika server sibuk, kuota habis, atau batas token tercapai, tahap otomatis pindah ke penyedia berikutnya.
    Penyedia tanpa API key dilewati.
</div>

<form method="post" action="{{ route('pengaturan.update') }}">
    @csrf @method('put')

    @foreach ($penyedia as $p => $info)
        <div class="panel" id="penyedia-{{ $p }}">
            <div class="baris spasi">
                <h2 style="margin:0"><i class="kunci-seri" style="background:var(--seri-{{ $p }})"></i>{{ $info['label'] }}
                    @if ($keyTersamar[$p])<span class="lencana ok">API key tersimpan</span>@else<span class="lencana">belum ada API key</span>@endif
                </h2>
                <span class="baris">
                    <button type="button" class="btn kecil" data-uji="{{ $p }}" @disabled(! $keyTersamar[$p])
                            title="{{ $keyTersamar[$p] ? 'Cek API key yang tersimpan dan ambil daftar model terbaru dari penyedia' : 'Simpan API key dulu' }}">Uji koneksi &amp; muat model</button>
                </span>
            </div>
            <p class="muted kecil">{{ $keterangan[$p] }}</p>
            <div class="hasil-uji kecil" id="uji-{{ $p }}" hidden></div>

            <div class="medan">
                <label for="key-{{ $p }}">API key</label>
                <input type="password" id="key-{{ $p }}" name="{{ $p }}_api_key" autocomplete="off"
                       placeholder="{{ $keyTersamar[$p] ? 'Tersimpan: '.$keyTersamar[$p].' (kosongkan agar tidak berubah)' : 'Tempel API key' }}">
                <div class="baris spasi" style="margin-top:.35rem">
                    @if ($keyTersamar[$p])
                        <label class="cek-dry"><input type="checkbox" name="hapus_key_{{ $p }}" value="1"> hapus API key yang tersimpan</label>
                    @else
                        <span></span>
                    @endif
                    <a class="kecil" href="{{ $info['daftar_key'] }}" target="_blank" rel="noopener">Ambil API key →</a>
                </div>
            </div>

            <div class="grid" style="margin-bottom:.25rem">
                @if ($p === 'gemini')
                    <div>
                        <label for="m-gemini">Model utama</label>
                        @include('partials.pilih-model', ['id' => 'm-gemini', 'nama' => 'gemini_model', 'penyedia' => 'gemini'])
                    </div>
                    <div>
                        <label for="m-gemini-2">Model cadangan Gemini</label>
                        @include('partials.pilih-model', ['id' => 'm-gemini-2', 'nama' => 'gemini_model_cadangan', 'penyedia' => 'gemini'])
                    </div>
                    <div>
                        <label for="t-gemini">Tingkat berpikir</label>
                        <select id="t-gemini" name="gemini_thinking">
                            @foreach (['low' => 'low (cepat)', 'medium' => 'medium', 'high' => 'high (paling teliti, paling lama)'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('gemini_thinking', $nilai['gemini_thinking']) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label for="m-{{ $p }}">Model</label>
                        @include('partials.pilih-model', ['id' => "m-$p", 'nama' => "{$p}_model", 'penyedia' => $p])
                    </div>
                    <div style="grid-column: span 2">
                        <label for="u-{{ $p }}">Base URL (kompatibel OpenAI)</label>
                        <input type="text" id="u-{{ $p }}" name="{{ $p }}_base_url" value="{{ old("{$p}_base_url", $nilai["{$p}_base_url"]) }}">
                    </div>
                @endif
            </div>
            <p class="muted kecil" id="sumber-model-{{ $p }}" style="margin:0 0 1rem">
                @if ($daftarModel[$p]['sumber'] === 'penyedia')
                    Daftar model dari {{ $info['label'] }}, dimuat {{ \Illuminate\Support\Carbon::createFromTimestamp($daftarModel[$p]['diperbarui'])->timezone(config('app.timezone'))->format('d M Y H:i') }}.
                @else
                    Daftar bawaan (bisa sudah usang).
                    {{ $keyTersamar[$p] ? 'Klik "Uji koneksi & muat model" untuk mengambil daftar terbaru.' : 'Simpan API key lalu klik "Uji koneksi & muat model" untuk mengambil daftar terbaru.' }}
                @endif
            </p>

            <div class="grid" style="margin:0" @if ($loop->first) id="batas" @endif>
                <div>
                    <label for="b-{{ $p }}">Batas token (opsional)</label>
                    <input type="text" inputmode="numeric" id="b-{{ $p }}" name="batas_{{ $p }}" placeholder="kosong = tanpa batas"
                           value="{{ old("batas_$p", $nilai["batas_$p"]) }}">
                </div>
                <div>
                    <label for="pr-{{ $p }}">Periode batas</label>
                    <select id="pr-{{ $p }}" name="periode_{{ $p }}">
                        @foreach ($periode as $v => $l)
                            <option value="{{ $v }}" @selected(old("periode_$p", $nilai["periode_$p"]) === $v)>{{ ucfirst($v) }} ({{ $l }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="muted kecil" style="align-self:end">
                    Saat pemakaian mencapai batas, {{ $info['label'] }} dilewati dan dipakai cadangan berikutnya.
                    Isi sesuai kuota akun Anda.
                </div>
            </div>
        </div>
    @endforeach

    <div class="panel">
        <h2>Identitas dokumen ekspor</h2>
        <p class="muted kecil" style="margin-top:-.4rem">Ditampilkan sebagai kop pada berkas Word/PDF. Boleh dikosongkan.</p>
        <div class="grid" style="margin-bottom:0">
            <div>
                <label for="prodi">Program studi</label>
                <input type="text" id="prodi" name="nama_prodi" placeholder="mis. Program Studi S1 Ilmu Komputer"
                       value="{{ old('nama_prodi', $nilai['nama_prodi']) }}">
            </div>
            <div>
                <label for="inst">Fakultas / institusi</label>
                <input type="text" id="inst" name="nama_institusi" placeholder="mis. FMIPA Universitas …"
                       value="{{ old('nama_institusi', $nilai['nama_institusi']) }}">
            </div>
        </div>
    </div>

    <div class="baris" style="margin-bottom:1.25rem">
        <button class="btn utama">Simpan pengaturan</button>
        <span class="muted kecil">API key disimpan terenkripsi di <code>storage/app/pengaturan.json</code>. Jika kosong, dipakai variabel lingkungan sistem (mis. <code>GROQ_API_KEY</code>).</span>
    </div>
</form>

<div class="panel">
    <h2>Lingkungan</h2>
    <table>
        <tr><th style="width:220px">Folder RAG</th><td><code>{{ $ragPath }}</code> @if ($skripAda)<span class="lencana ok">rag_kurikulum.py ditemukan</span>@else<span class="lencana bad">rag_kurikulum.py tidak ditemukan</span>@endif</td></tr>
        <tr><th>Python</th><td><code>{{ $python }}</code> @if ($versiPython)<span class="lencana ok">{{ $versiPython }}</span>@else<span class="lencana bad">tidak bisa dijalankan</span>@endif</td></tr>
        <tr><th>Antrean</th><td><code>{{ $antrean }}</code>
            @if ($antrean === 'sync')<span class="lencana warn">tahap berjalan langsung di request web; halaman akan menunggu sampai selesai</span>
            @else<span class="muted kecil">butuh worker: <code>php artisan queue:work --timeout={{ config('rag.timeout') + 60 }}</code></span>@endif
        </td></tr>
    </table>
    <p class="muted kecil">Folder RAG, Python, dan antrean diatur lewat <code>RAG_PATH</code>, <code>RAG_PYTHON</code>, dan <code>QUEUE_CONNECTION</code> di berkas <code>.env</code>.</p>
</div>
@endsection

@push('skrip')
<script>
(() => {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const url = @json(route('pengaturan.uji', '__P__'));

    document.querySelectorAll('[data-uji]').forEach(tombol => tombol.addEventListener('click', async () => {
        const p = tombol.dataset.uji;
        const kotak = document.getElementById('uji-' + p);
        tombol.disabled = true;
        tombol.textContent = 'Menguji…';
        let d;
        try {
            const r = await fetch(url.replace('__P__', p), {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, Accept: 'application/json'}});
            d = await r.json();
        } catch (e) {
            d = {ok: false, pesan: 'Permintaan gagal: ' + e.message};
        }
        tombol.disabled = false;
        tombol.textContent = 'Uji koneksi & muat model';

        // teks dari server/penyedia dimasukkan lewat textContent
        kotak.hidden = false;
        kotak.className = 'hasil-uji kecil alert ' + (d.ok ? 'ok' : 'bad');
        kotak.textContent = (d.ok ? '✓ ' : '✕ ') + d.pesan;

        // isi ulang dropdown model penyedia ini; pilihan yang sedang dipakai dipertahankan
        const model = d.model || [];
        if (!model.length) return;
        document.querySelectorAll(`select[data-model="${p}"]`).forEach(pilih => {
            const sekarang = pilih.value;
            pilih.replaceChildren(...model.map(m => {
                const o = document.createElement('option');
                o.value = o.textContent = m;
                o.selected = m === sekarang;
                return o;
            }));
        });
        document.getElementById('sumber-model-' + p).textContent =
            'Daftar model baru dimuat dari penyedia. Pilih model lalu klik Simpan pengaturan.';
    }));
})();
</script>
@endpush
