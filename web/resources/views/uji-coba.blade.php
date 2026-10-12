@extends('layouts.app')
@section('judul', 'Uji coba')

@section('isi')
<div class="kepala">
    <div>
        <h1>Uji coba (dry-run)</h1>
        <div class="sub">Coba alur tanpa memanggil Gemini dan tanpa mengubah data asli.</div>
    </div>
</div>

<div class="grid">
    <div class="panel">
        <h2>Yang terjadi saat uji coba</h2>
        <ul class="kecil" style="margin:0;padding-left:1.1rem">
            <li>Gemini <strong>tidak dipanggil</strong>: tidak butuh API key dan tidak memakai kuota.</li>
            <li>Skrip membaca dokumen, mengambil chunk, menyusun prompt, lalu memakai <strong>jawaban contoh</strong> yang tetap.</li>
            <li>Semua dijalankan di <strong>salinan uji coba</strong>. Data asli di <code>output/</code> dan <code>index/</code> tidak berubah.</li>
        </ul>
    </div>
    <div class="panel">
        <h2>Berguna untuk</h2>
        <ul class="kecil" style="margin:0;padding-left:1.1rem">
            <li>Memastikan Python, dokumen, dan index terbaca tanpa error.</li>
            <li>Melihat <strong>prompt lengkap</strong> dan perkiraan jumlah token sebelum memakai kuota.</li>
            <li>Memeriksa aturan validasi dan alur antartahap.</li>
        </ul>
        <p class="muted kecil" style="margin-top:.5rem">Embedding pada uji coba adalah tiruan, jadi chunk yang terambil tidak mewakili hasil sebenarnya. Isi CPL/CPMK/RPS juga hanya contoh.</p>
    </div>
</div>

<div class="panel">
    <h2>Jalankan uji coba</h2>
    <form method="post" action="{{ route('runs.store') }}" id="form-uji">
        @csrf
        <input type="hidden" name="dry_run" value="1">
        <div class="baris" style="align-items:flex-end">
            <div style="flex:1;min-width:220px">
                <label for="tahap">Tahap</label>
                <select name="tahap" id="tahap">
                    @foreach (collect(config('rag.tahap'))->except('ekstrak') as $kunci => $t)
                        <option value="{{ $kunci }}" @selected(old('tahap') === $kunci) @disabled($alasan[$kunci])>
                            {{ $t['label'] }}{{ $alasan[$kunci] ? ' — '.$alasan[$kunci] : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="flex:1;min-width:220px" id="medan-mk" hidden>
                <label for="mk">Mata kuliah</label>
                <select name="mk" id="mk">
                    @foreach ($mk as $m)
                        <option value="{{ $m['mata_kuliah'] }}" @selected(old('mk') === $m['mata_kuliah'])
                                data-cpmk="1" data-subcpmk="{{ (int) $m['ada_cpmk'] }}" data-rps="{{ (int) $m['ada_subcpmk'] }}">
                            {{ $m['mata_kuliah'] }} (smt {{ $m['semester'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="btn utama" @disabled($runAktif)>Jalankan uji coba</button>
        </div>
        <p class="muted kecil" id="ket-mk" hidden style="margin-top:.5rem">
            Hanya mata kuliah yang tahap sebelumnya sudah ada di salinan uji coba yang bisa dipilih.
        </p>
    </form>
</div>

<div class="panel">
    <div class="baris spasi">
        <div>
            <h2 style="margin:0">Salinan uji coba</h2>
            <div class="muted kecil">
                @if ($sandboxAda)
                    Disalin dari data asli pada {{ date('d M Y H:i', $dibuat) }}. Hasil uji coba berikutnya ditulis ke salinan ini.
                @else
                    Belum dibuat. Akan disalin otomatis dari data asli saat uji coba pertama.
                @endif
            </div>
        </div>
        @if ($sandboxAda)
            <form method="post" action="{{ route('uji-coba.reset') }}" class="inline"
                  onsubmit="return confirm('Hasil uji coba sebelumnya akan dihapus dan diganti salinan baru dari data asli. Lanjutkan?')">
                @csrf
                <button class="btn kecil" @disabled($runAktif)>Salin ulang dari data asli</button>
            </form>
        @endif
    </div>
    <div class="baris" style="margin-top:.75rem">
        <span class="lencana {{ $index['ada'] ? 'ok' : '' }}">Index: {{ $index['ada'] ? $index['chunk'].' chunk' : 'belum' }}</span>
        <span class="lencana {{ $adaCpl ? 'ok' : '' }}">CPL: {{ $adaCpl ? 'ada' : 'belum' }}</span>
        <span class="lencana {{ $mk ? 'ok' : '' }}">Pemetaan: {{ $mk ? count($mk).' MK' : 'belum' }}</span>
        <span class="lencana">CPMK: {{ collect($mk)->where('ada_cpmk', true)->count() }} MK</span>
        <span class="lencana">Sub-CPMK: {{ collect($mk)->where('ada_subcpmk', true)->count() }} MK</span>
        <span class="lencana">RPS: {{ collect($mk)->where('ada_rps', true)->count() }} MK</span>
    </div>
    <p class="muted kecil" style="margin-bottom:0">
        Dokumen atau hasil asli yang berubah setelah salinan dibuat tidak ikut terbawa. Klik <em>Salin ulang</em> untuk memperbaruinya.
    </p>
</div>

<div class="panel">
    <h2>Riwayat uji coba</h2>
    @include('runs._tabel', ['runs' => $runs])
</div>
@endsection

@push('skrip')
<script>
(() => {
    const butuhMk = @json(collect(config('rag.tahap'))->filter(fn ($t) => $t['butuh_mk'])->keys());
    const tahap = document.getElementById('tahap');
    const mk = document.getElementById('mk');

    function perbarui() {
        const pakaiMk = butuhMk.includes(tahap.value);
        document.getElementById('medan-mk').hidden = !pakaiMk;
        document.getElementById('ket-mk').hidden = !pakaiMk;
        mk.disabled = !pakaiMk;
        if (!pakaiMk) return;
        // hanya MK yang prasyaratnya sudah ada di salinan
        for (const o of mk.options) o.disabled = o.dataset[tahap.value] !== '1';
        if (mk.selectedOptions[0]?.disabled) {
            const pertama = [...mk.options].find(o => !o.disabled);
            if (pertama) pertama.selected = true;
        }
    }
    // pilih tahap pertama yang tersedia jika pilihan saat ini nonaktif
    if (tahap.selectedOptions[0]?.disabled) {
        const pertama = [...tahap.options].find(o => !o.disabled);
        if (pertama) pertama.selected = true;
    }
    tahap.addEventListener('change', perbarui);
    perbarui();
})();
</script>
@endpush
