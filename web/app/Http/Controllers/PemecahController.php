<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\Ekstraksi;
use App\Services\Rag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PemecahController extends Controller
{
    public function index(Rag $rag, Ekstraksi $ekstraksi)
    {
        return view('pemecah.index', [
            'sumber' => $rag->daftarSumber(),
            'hasil' => collect($ekstraksi->daftar())->keyBy('slug'),
        ]);
    }

    public function store(Request $request, Rag $rag)
    {
        $request->validate(['file' => 'required|file|max:51200']);
        $f = $request->file('file');
        if (! in_array(strtolower($f->getClientOriginalExtension()), Rag::EKSTENSI_DOKUMEN)) {
            return back()->withErrors(['file' => 'Hanya .pdf, .md, dan .txt yang didukung.']);
        }
        $nama = ltrim(preg_replace('/[^\w\-. ()]+/u', '_', basename($f->getClientOriginalName())), '.');
        File::ensureDirectoryExists($rag->folderSumber());
        $f->move($rag->folderSumber(), $nama);

        return redirect()->route('pemecah.pindai', $nama)->with('sukses', "$nama diunggah. Periksa halaman yang akan diekstrak.");
    }

    public function pindai(Rag $rag, Ekstraksi $ekstraksi, string $nama)
    {
        abort_unless($rag->pathSumber($nama), 404);
        $slug = Rag::slug(pathinfo($nama, PATHINFO_FILENAME));

        return view('pemecah.pindai', [
            'nama' => $nama,
            'peta' => $ekstraksi->pindai($nama),
            'slug' => $slug,
            'adaHasil' => (bool) $ekstraksi->muat($slug),
        ]);
    }

    public function hasil(Rag $rag, Ekstraksi $ekstraksi, string $slug)
    {
        $h = $ekstraksi->muat($slug);
        abort_unless($h, 404, 'Hasil ekstraksi belum ada.');

        return view('pemecah.hasil', [
            'slug' => $slug,
            'h' => $h,
            'peringatan' => $ekstraksi->validasi($h),
            'sumberAda' => (bool) $rag->pathSumber($h['sumber']),
            'acuan' => $rag->daftarDokumen('acuan'),
            'namaAcuan' => Ekstraksi::namaAcuan($slug),
            'namaRag' => Ekstraksi::namaRag($slug),
            'mkTerlepas' => $ekstraksi->mkTerlepas($h),
            'adaCpl' => $rag->adaHasil('1_cpl'),
            'adaPemetaan' => $rag->adaHasil('2_pemetaan'),
            // acuan ikut di SETIAP prompt, jadi ukurannya ditampilkan sebelum diterapkan
            'tokenAcuan' => intdiv(mb_strlen($ekstraksi->markdownAcuan($h)), 4),
            'tokenAcuanLain' => intdiv(collect($rag->daftarDokumen('acuan'))
                ->reject(fn ($d) => $d['nama'] === Ekstraksi::namaAcuan($slug))->sum('ukuran'), 4),
        ]);
    }

    public function edit(Ekstraksi $ekstraksi, string $slug)
    {
        $teks = $ekstraksi->teks($slug);
        abort_if($teks === null, 404);

        return view('hasil.edit', [
            'nama' => "ekstraksi/$slug",
            'teks' => $teks,
            'aksi' => route('pemecah.update', $slug),
            'kembali' => route('pemecah.hasil', $slug),
        ]);
    }

    public function update(Request $request, Ekstraksi $ekstraksi, string $slug)
    {
        abort_unless($ekstraksi->muat($slug), 404);
        $request->validate(['isi' => 'required|string']);
        if ($error = $ekstraksi->simpanTeks($slug, $request->isi)) {
            return back()->withInput()->withErrors(['isi' => $error]);
        }

        return redirect()->route('pemecah.hasil', $slug)->with('sukses', 'Revisi hasil ekstraksi tersimpan.');
    }

    public function unduh(Ekstraksi $ekstraksi, string $slug)
    {
        abort_unless($ekstraksi->muat($slug), 404);

        return response()->download($ekstraksi->path($slug));
    }

    public function terapkan(Request $request, Ekstraksi $ekstraksi, string $slug)
    {
        $h = $ekstraksi->muat($slug);
        abort_unless($h, 404);
        $pilih = $request->validate([
            'acuan' => 'nullable|boolean', 'rag' => 'nullable|boolean',
            'cpl' => 'nullable|boolean', 'pemetaan' => 'nullable|boolean',
        ]);
        if (! array_filter($pilih)) {
            return back()->withErrors(['terapkan' => 'Pilih minimal satu cara menerapkan hasil.']);
        }
        if (Run::aktif()->where('dry_run', false)->exists()) {
            return back()->withErrors(['terapkan' => 'Masih ada tahap yang berjalan. Tunggu sampai selesai agar berkas tidak bentrok.']);
        }

        $pesan = [];
        if (! empty($pilih['acuan'])) {
            $ekstraksi->keAcuan($h, $slug);
            $pesan[] = 'Acuan disimpan ke dokumen/acuan/'.Ekstraksi::namaAcuan($slug).'.';
        }
        if (! empty($pilih['rag'])) {
            if ($h['cpmk']) {
                $ekstraksi->keRag($h, $slug);
                $pesan[] = 'CPMK disimpan ke dokumen/rps_lama/'.Ekstraksi::namaRag($slug).'. Jalankan index ulang agar ikut diambil RAG.';
            } else {
                $pesan[] = 'CPMK dilewati karena hasil ekstraksi tidak memuat CPMK.';
            }
        }
        if (! empty($pilih['cpl'])) {
            if ($h['cpl']) {
                $cadangan = $ekstraksi->keCpl($h);
                $pesan[] = 'CPL dipakai sebagai hasil Tahap 1'.($cadangan ? " (yang lama dicadangkan ke output/riwayat/$cadangan)" : '').'.';
            } else {
                $pesan[] = 'Tahap 1 dilewati karena hasil ekstraksi tidak memuat CPL.';
            }
        }
        if (! empty($pilih['pemetaan'])) {
            if ($h['mata_kuliah']) {
                $cadangan = $ekstraksi->kePemetaan($h);
                $pesan[] = 'Susunan MK dipakai sebagai hasil Tahap 2'.($cadangan ? " (yang lama dicadangkan ke output/riwayat/$cadangan)" : '').'.';
            } else {
                $pesan[] = 'Tahap 2 dilewati karena hasil ekstraksi tidak memuat mata kuliah.';
            }
        }

        return back()->with('sukses', implode(' ', $pesan));
    }
}
