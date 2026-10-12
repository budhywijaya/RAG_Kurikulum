@extends('layouts.app')
@section('judul', 'Pilih halaman')

@section('isi')
<div class="kepala">
    <div>
        <h1>Pilih halaman yang diekstrak</h1>
        <div class="sub">{{ $nama }}</div>
    </div>
    <a class="btn" href="{{ route('pemecah.index') }}">← Pemecah dokumen</a>
</div>

@if (isset($peta['error']))
    <div class="alert bad">Gagal membaca dokumen: {{ $peta['error'] }}</div>
@else
    @if ($adaHasil)
        <div class="alert info">Dokumen ini sudah pernah diekstrak. <a href="{{ route('pemecah.hasil', $slug) }}">Lihat hasilnya</a>.
            Ekstrak ulang akan menimpanya (hasil lama dicadangkan ke <code>output/riwayat/</code>).</div>
    @endif
    @if ($peta['tanpa_teks'] > 0)
        <div class="alert warn">{{ $peta['tanpa_teks'] }} halaman tidak berisi teks (halaman kosong, gambar, atau hasil scan). Halaman itu tidak berguna untuk ekstraksi.</div>
    @endif

    <form method="post" action="{{ route('runs.store') }}" class="panel" id="form-pindai">
        @csrf
        <input type="hidden" name="tahap" value="ekstrak">
        <input type="hidden" name="berkas" value="{{ $nama }}">

        <div class="baris spasi">
            <h2 style="margin:0">{{ $peta['jumlah_halaman'] }} halaman</h2>
            <span class="baris">
                <button type="button" class="btn kecil" data-pilih="otomatis">Pilih otomatis</button>
                <button type="button" class="btn kecil" data-pilih="semua">Semua</button>
                <button type="button" class="btn kecil" data-pilih="kosong">Kosongkan</button>
            </span>
        </div>
        <p class="muted kecil">
            Halaman bergaris biru memuat kode PL/CPL/BK/MK/CPMK dan terpilih otomatis. Klik untuk menambah atau membuang halaman,
            misalnya halaman daftar isi atau tabel yang tidak relevan. Arahkan kursor untuk melihat kode yang ditemukan.
        </p>

        <div class="halaman-grid">
            @foreach ($peta['halaman'] as $p)
                @php($kode = collect($p['kode'])->map(fn ($n, $k) => "$k ×$n")->implode(', '))
                <label @class(['hal', 'berkode' => $p['kode'], 'tanpa-teks' => $p['karakter'] < 20])
                       title="Halaman {{ $p['hal'] }} · {{ number_format($p['karakter'], 0, ',', '.') }} karakter{{ $kode ? ' · '.$kode : '' }}">
                    <input type="checkbox" value="{{ $p['hal'] }}" data-karakter="{{ $p['karakter'] }}">
                    <span>{{ $p['hal'] }}</span>
                </label>
            @endforeach
        </div>

        <div class="medan">
            <label for="halaman">Halaman yang dikirim</label>
            <input type="text" name="halaman" id="halaman" value="{{ old('halaman', $peta['otomatis']) }}" placeholder="contoh: 20-35, 39-71">
        </div>

        <div class="baris spasi">
            <div>
                <div><strong id="jumlah-hal">–</strong> halaman · perkiraan input <strong id="token">–</strong> token</div>
                <div class="muted kecil">Ditambah token keluaran sesuai banyaknya data (CPMK paling banyak). Ekstraksi cukup sekali per versi dokumen.</div>
            </div>
            <span class="baris">
                <button class="btn" name="dry_run" value="1" @disabled($runAktif)
                        title="Tanpa Gemini: memeriksa halaman terpilih dan menyusun prompt, jawaban memakai contoh">Uji coba</button>
                <button class="btn utama" name="dry_run" value="0" @disabled($runAktif || ! $adaKey)
                        @unless ($adaKey) title="Isi API key di Pengaturan dulu" @endunless>Ekstrak dengan LLM</button>
            </span>
        </div>
    </form>
@endif
@endsection

@push('skrip')
@unless (isset($peta['error']))
<script>
(() => {
    const otomatis = @json($peta['otomatis']);
    const input = document.getElementById('halaman');
    const kotak = [...document.querySelectorAll('.hal input')];
    const maks = kotak.length;
    // kira-kira 4 karakter per token, ditambah instruksi ekstraksi (~600 token)
    const OVERHEAD = 600;

    const urai = teks => {
        const hasil = new Set();
        for (const b of teks.split(',').map(s => s.trim()).filter(Boolean)) {
            const [a, z] = b.split('-').map(s => parseInt(s, 10));
            // "5" tidak punya bagian kedua (z undefined), "5-" menghasilkan NaN: keduanya berarti satu halaman
            const akhir = z === undefined || Number.isNaN(z) ? a : z;
            if (Number.isNaN(a)) continue;
            for (let i = Math.max(1, a); i <= Math.min(maks, akhir); i++) hasil.add(i);
        }
        return hasil;
    };
    const ringkas = nomor => {
        const n = [...nomor].sort((a, b) => a - b), bagian = [];
        for (const x of n) {
            const akhir = bagian[bagian.length - 1];
            if (akhir && x === akhir[1] + 1) akhir[1] = x; else bagian.push([x, x]);
        }
        return bagian.map(([a, b]) => a === b ? `${a}` : `${a}-${b}`).join(', ');
    };
    const hitung = () => {
        const pilih = kotak.filter(k => k.checked);
        const karakter = pilih.reduce((s, k) => s + Number(k.dataset.karakter), 0);
        document.getElementById('jumlah-hal').textContent = pilih.length;
        document.getElementById('token').textContent =
            pilih.length ? '~' + Math.round(karakter / 4 + OVERHEAD).toLocaleString('id-ID') : '0';
    };
    const dariTeks = () => {
        const s = urai(input.value);
        kotak.forEach(k => k.checked = s.has(Number(k.value)));
        hitung();
    };
    const keTeks = () => {
        input.value = ringkas(kotak.filter(k => k.checked).map(k => Number(k.value)));
        hitung();
    };

    kotak.forEach(k => k.addEventListener('change', keTeks));
    input.addEventListener('input', dariTeks);
    document.querySelectorAll('[data-pilih]').forEach(b => b.addEventListener('click', () => {
        input.value = {otomatis, semua: `1-${maks}`, kosong: ''}[b.dataset.pilih];
        dariTeks();
    }));
    dariTeks();
})();
</script>
@endunless
@endpush
