@extends('layouts.app')
@section('judul', 'Beranda')

@section('isi')
<div class="kepala">
    <div>
        <h1>Perancangan Kurikulum OBE</h1>
        <div class="sub">Alur bertahap: index → CPL → pemetaan → CPMK → Sub-CPMK → RPS. Review dan revisi hasil di setiap tahap sebelum lanjut.</div>
    </div>
    @if ($cpl)
        <div class="baris" title="CPL, matriks pemetaan, dan RPS/CPMK seluruh mata kuliah yang sudah dibuat">
            <span class="muted kecil">Dokumen kurikulum lengkap:</span>
            <a class="btn kecil" href="{{ route('ekspor', ['kurikulum', 'docx']) }}">Word</a>
            <a class="btn kecil" href="{{ route('ekspor', ['kurikulum', 'pdf']) }}" target="_blank">PDF</a>
        </div>
    @endif
</div>

@unless ($skripAda)
    <div class="alert bad">rag_kurikulum.py tidak ditemukan. Periksa <code>RAG_PATH</code> di file <code>.env</code> aplikasi web.</div>
@endunless
@unless ($adaKey)
    <div class="alert warn">Belum ada API key (Gemini, Groq, atau Qwen), jadi tombol <em>Jalankan</em> dinonaktifkan.
        <a href="{{ route('pengaturan') }}">Isi di Pengaturan</a>, atau coba alurnya dulu lewat
        <a href="{{ route('uji-coba') }}">Uji coba (dry-run)</a>.</div>
@endunless

@include('partials.langkah-berikutnya')

<section class="panel" aria-labelledby="judul-kemajuan">
    <h2 id="judul-kemajuan">Kemajuan penyusunan</h2>
    <div class="grid progress-cards">
        <div class="stat"><div class="angka">{{ count($cpl['cpl'] ?? []) }}</div><div class="ket">Rumusan CPL</div></div>
        <div class="stat"><div class="angka">{{ count($mk) }}</div><div class="ket">Mata kuliah terpetakan</div></div>
        @foreach (['cpmk' => 'CPMK', 'subcpmk' => 'Sub-CPMK', 'rps' => 'RPS'] as $t => $label)
            <div class="stat"><div class="angka">{{ $kemajuan[$t] }} <small>/ {{ count($mk) }}</small></div><div class="ket">{{ $label }} tersedia</div></div>
        @endforeach
    </div>
    <div class="review-diff">
        <div><label for="progress-tersedia">Hasil tersedia: {{ $kemajuan['tersedia'] }} dari {{ $kemajuan['total'] }} tahap</label><progress id="progress-tersedia" value="{{ $kemajuan['tersedia'] }}" max="{{ $kemajuan['total'] }}"></progress></div>
        <div><label for="progress-review">Sudah direview / final: {{ $kemajuan['direview'] }} dari {{ $kemajuan['total'] }} tahap</label><progress id="progress-review" value="{{ $kemajuan['direview'] }}" max="{{ $kemajuan['total'] }}"></progress></div>
    </div>
    <p class="muted kecil">Tahap = CPL dan pemetaan program studi, ditambah CPMK, Sub-CPMK, dan RPS setiap mata kuliah. Ketersediaan tidak berarti sudah disetujui.</p>
    <p><strong>{{ $kemajuan['perlu_review'] }} hasil perlu review</strong> · {{ $kemajuan['final'] }} hasil final.</p>
</section>
<details class="panel">
    <summary>Referensi dan kesiapan index</summary>
    <p class="muted kecil">{{ $jumlahAcuan }} dokumen Landasan Kurikulum · {{ $jumlahRag }} dokumen Referensi Pendukung · {{ $index['ada'] ? $index['chunk'] : 0 }} bagian dokumen terindeks.
        @if (! $index['ada'])<span class="lencana bad">Index belum ada</span>
        @elseif ($index['usang'])<span class="lencana warn">Perlu index ulang</span>
        @else<span class="lencana ok">Index mutakhir</span>@endif
        <a href="{{ route('dokumen.index') }}">Kelola referensi</a>
    </p>
</details>

<div class="panel">
    <h2 id="tahap-prodi">Tahap tingkat program studi</h2>
    <div class="alur">
        <div class="langkah">
            <div class="judul">Indexing dokumen</div>
            <div class="kecil muted">Menyiapkan Referensi Pendukung agar bagian yang relevan dapat dicari AI.</div>
            <div>
                @if (! $index['ada'])<span class="lencana bad">belum</span>
                @elseif ($index['usang'])<span class="lencana warn">usang</span>
                @else<span class="lencana ok">siap</span>@endif
            </div>
            @include('partials.jalankan', ['tahap' => 'index', 'teks' => $index['ada'] ? 'Index ulang' : 'Jalankan', 'utama' => ! $index['ada'] || $index['usang']])
        </div>
        <div class="langkah">
            <div class="judul">1 · CPL</div>
            <div class="kecil muted">Merumuskan CPL dari profil lulusan.</div>
            <div>
                @if ($cpl)
                    <span class="lencana ok">{{ count($cpl['cpl']) }} CPL</span>
                    <span class="lencana {{ in_array($reviewProdi['cpl']['status'], ['direview', 'final']) ? 'ok' : 'warn' }}">{{ $reviewProdi['cpl']['label'] }}</span>
                    @if (count($peringatanCpl))<span class="lencana warn">{{ count($peringatanCpl) }} peringatan</span>@endif
                @else<span class="lencana">belum</span>@endif
            </div>
            <div class="baris">
                @include('partials.jalankan', ['tahap' => 'cpl', 'teks' => $cpl ? 'Ulangi' : 'Jalankan', 'nonaktif' => ! $index['ada'], 'ulang' => (bool) $cpl, 'utama' => $index['ada'] && ! $cpl])
                @if ($cpl)<a class="btn kecil" href="{{ route('hasil.cpl') }}">Lihat</a>@endif
            </div>
        </div>
        <div class="langkah">
            <div class="judul">2 · Pemetaan CPL–MK</div>
            <div class="kecil muted">Membebankan CPL ke setiap mata kuliah.</div>
            <div>
                @if ($pemetaan)
                    <span class="lencana ok">{{ count($pemetaan['pemetaan']) }} MK</span>
                    <span class="lencana {{ in_array($reviewProdi['pemetaan']['status'], ['direview', 'final']) ? 'ok' : 'warn' }}">{{ $reviewProdi['pemetaan']['label'] }}</span>
                    @if (count($peringatanPemetaan))<span class="lencana warn">{{ count($peringatanPemetaan) }} peringatan</span>@endif
                @else<span class="lencana">belum</span>@endif
            </div>
            <div class="baris">
                @include('partials.jalankan', ['tahap' => 'pemetaan', 'teks' => $pemetaan ? 'Ulangi' : 'Jalankan', 'nonaktif' => ! $cpl, 'ulang' => (bool) $pemetaan, 'utama' => $cpl && ! $pemetaan])
                @if ($pemetaan)<a class="btn kecil" href="{{ route('hasil.pemetaan') }}">Lihat</a>@endif
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="baris spasi"><h2 id="tahap-mk">Tahap tingkat mata kuliah</h2><span class="muted kecil">Tahap 3 → 4 → 5 per mata kuliah</span></div>
    @if (count($mk))
        <form method="get" action="{{ route('dashboard') }}#tahap-mk" id="filter-mk" class="mk-filters" role="search" aria-label="Filter mata kuliah">
            <div class="mk-search">
                <label for="cari-mk">Cari mata kuliah</label>
                <input type="search" id="cari-mk" name="q" value="{{ $pencarian }}" maxlength="120" placeholder="Nama atau kode mata kuliah">
            </div>
            <div>
                <label for="semester-mk">Semester</label>
                <select id="semester-mk" name="semester">
                    <option value="">Semua semester</option>
                    @foreach ($semesterMk as $s)
                        <option value="{{ $s }}" @selected($semester === (string) $s)>Semester {{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status-mk">Status hasil</label>
                <select id="status-mk" name="status" aria-describedby="mk-status-help">
                    @foreach ($statusMk as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="baris mk-filter-actions">
                <label class="mk-check"><input type="checkbox" name="belum_selesai" value="1" @checked($belumSelesai)> Hanya yang belum lengkap</label>
                <input type="hidden" name="ringkas" value="0">
                <label class="mk-check"><input type="checkbox" name="ringkas" value="1" @checked($ringkas)> Tampilan ringkas</label>
                <button class="btn utama">Terapkan filter</button>
                <a class="btn" href="{{ route('dashboard') }}#tahap-mk">Reset</a>
            </div>
        </form>
        <p class="muted kecil" id="mk-status-help">Lengkap berarti CPMK, Sub-CPMK, dan RPS tersedia. Filter review cocok jika minimal satu hasil mata kuliah memiliki status tersebut.</p>
        <p class="kecil mk-count" id="mk-count">Menampilkan {{ count($mkTerfilter) }} dari {{ count($mk) }} mata kuliah</p>
        <div @class(['tabel-wrap', 'mk-table', 'ringkas' => $ringkas]) id="daftar-mk" tabindex="0" role="region" aria-labelledby="tahap-mk">
            <table aria-describedby="mk-count">
                <thead><tr><th scope="col">Mata kuliah</th><th scope="col" class="pusat">Smt</th><th scope="col" class="pusat">SKS</th><th scope="col">CPL</th><th scope="col">3 · CPMK</th><th scope="col">4 · Sub-CPMK</th><th scope="col">5 · RPS</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                @forelse ($mkTerfilter as $m)
                    <tr data-mk="{{ $m['slug'] }}">
                        <td>{{ $m['mata_kuliah'] }}@if (! empty($m['kode']))<div class="muted kecil">{{ $m['kode'] }}</div>@endif</td>
                        <td class="pusat">{{ $m['semester'] }}</td>
                        <td class="pusat">{{ $m['sks'] }}</td>
                        <td class="kecil">{{ implode(', ', $m['cpl_dibebankan']) }}</td>
                        <td>
                            @if ($m['ada_cpmk'])@include('hasil._badge-review', ['r' => $m['review']['cpmk']])
                            @else @include('partials.jalankan', ['tahap' => 'cpmk', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat']) @endif
                        </td>
                        <td>
                            @if ($m['ada_subcpmk'])@include('hasil._badge-review', ['r' => $m['review']['subcpmk']])
                            @elseif ($m['ada_cpmk']) @include('partials.jalankan', ['tahap' => 'subcpmk', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat'])
                            @else<span class="lencana">–</span>@endif
                        </td>
                        <td>
                            @if ($m['ada_rps'])@include('hasil._badge-review', ['r' => $m['review']['rps']])
                            @elseif ($m['ada_subcpmk']) @include('partials.jalankan', ['tahap' => 'rps', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat'])
                            @else<span class="lencana">–</span>@endif
                        </td>
                        <td>@if ($m['ada_cpmk'])<a class="btn kecil" href="{{ route('hasil.mk', $m['slug']) }}">Buka</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="kosong">Tidak ada mata kuliah yang cocok. Ubah kata kunci atau <a href="{{ route('dashboard') }}#tahap-mk">reset filter</a>.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="kosong">Daftar mata kuliah muncul setelah tahap 2 (pemetaan) selesai.</div>
    @endif
</div>

<div class="panel">
    <div class="baris spasi"><h2>Proses terakhir</h2><a class="kecil" href="{{ route('runs.index') }}">Semua riwayat →</a></div>
    @include('runs._tabel', ['runs' => $runTerakhir])
</div>
@endsection
