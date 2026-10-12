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

<div class="grid">
    <div class="panel stat">
        <div class="angka">{{ $jumlahAcuan }}</div>
        <div class="ket">Dokumen acuan</div>
    </div>
    <div class="panel stat">
        <div class="angka">{{ $jumlahRag }}</div>
        <div class="ket">Dokumen RAG (rps_lama)</div>
    </div>
    <div class="panel stat">
        <div class="angka">{{ $index['ada'] ? $index['chunk'] : '–' }}</div>
        <div class="ket">
            Chunk terindeks
            @if (! $index['ada'])<span class="lencana bad">belum ada</span>
            @elseif ($index['usang'])<span class="lencana warn">perlu index ulang</span>
            @else<span class="lencana ok">mutakhir</span>@endif
        </div>
    </div>
    <div class="panel stat">
        <div class="angka">{{ count($cpl['cpl'] ?? []) ?: '–' }} / {{ count($mk) ?: '–' }}</div>
        <div class="ket">CPL / mata kuliah terpetakan</div>
    </div>
</div>

<div class="panel">
    <h2>Tahap tingkat program studi</h2>
    <div class="alur">
        <div class="langkah">
            <div class="judul">Indexing dokumen</div>
            <div class="kecil muted">Memecah dokumen rps_lama dan membuat embedding.</div>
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
    <div class="baris spasi"><h2>Tahap tingkat mata kuliah</h2><span class="muted kecil">Tahap 3 → 4 → 5 per mata kuliah</span></div>
    @if (count($mk))
        <div class="tabel-wrap">
            <table>
                <thead><tr><th>Mata kuliah</th><th class="pusat">Smt</th><th class="pusat">SKS</th><th>CPL</th><th>3 · CPMK</th><th>4 · Sub-CPMK</th><th>5 · RPS</th><th></th></tr></thead>
                <tbody>
                @foreach ($mk as $m)
                    <tr>
                        <td>{{ $m['mata_kuliah'] }}</td>
                        <td class="pusat">{{ $m['semester'] }}</td>
                        <td class="pusat">{{ $m['sks'] }}</td>
                        <td class="kecil">{{ implode(', ', $m['cpl_dibebankan']) }}</td>
                        <td>
                            @if ($m['ada_cpmk'])<span class="lencana ok">ada</span>
                            @else @include('partials.jalankan', ['tahap' => 'cpmk', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat']) @endif
                        </td>
                        <td>
                            @if ($m['ada_subcpmk'])<span class="lencana ok">ada</span>
                            @elseif ($m['ada_cpmk']) @include('partials.jalankan', ['tahap' => 'subcpmk', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat'])
                            @else<span class="lencana">–</span>@endif
                        </td>
                        <td>
                            @if ($m['ada_rps'])<span class="lencana ok">ada</span>
                            @elseif ($m['ada_subcpmk']) @include('partials.jalankan', ['tahap' => 'rps', 'mkNama' => $m['mata_kuliah'], 'teks' => 'Buat'])
                            @else<span class="lencana">–</span>@endif
                        </td>
                        <td>@if ($m['ada_cpmk'])<a class="btn kecil" href="{{ route('hasil.mk', $m['slug']) }}">Buka</a>@endif</td>
                    </tr>
                @endforeach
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
