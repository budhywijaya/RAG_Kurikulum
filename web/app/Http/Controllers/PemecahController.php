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

    /** Only registered source-directory files, never caller-provided filesystem paths. */
    public function sumber(Rag $rag, string $nama)
    {
        abort_if(preg_match('/[\\\\\\/:\x00-\x1f]/', $nama), 404);
        $path = $rag->pathSumber($nama);
        abort_unless($path, 404);
        $real = realpath($path);
        abort_unless($real && realpath(dirname($real)) === realpath($rag->folderSumber()), 404);

        return response()->file($real, [
            'Content-Type' => strtolower(pathinfo($nama, PATHINFO_EXTENSION)) === 'pdf'
                ? 'application/pdf' : 'text/plain; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            'Cache-Control' => 'private, no-store',
        ])->setContentDisposition('inline', $nama);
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
            'acuan' => $rag->daftarDokumen('landasan_kurikulum'),
            'folderLandasan' => $rag->folderDokumenRelatif('landasan_kurikulum'),
            'folderReferensi' => $rag->folderDokumenRelatif('referensi_pendukung'),
            'namaAcuan' => Ekstraksi::namaAcuan($slug),
            'namaRag' => Ekstraksi::namaRag($slug),
            'mkTerlepas' => $ekstraksi->mkTerlepas($h),
            'adaCpl' => $rag->adaHasil('1_cpl'),
            'adaPemetaan' => $rag->adaHasil('2_pemetaan'),
            // acuan ikut di SETIAP prompt, jadi ukurannya ditampilkan sebelum diterapkan
            'tokenAcuan' => intdiv(mb_strlen($ekstraksi->markdownAcuan($h)), 4),
            'tokenAcuanLain' => intdiv(collect($rag->daftarDokumen('landasan_kurikulum'))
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

    private function pilihan(Request $request): array
    {
        $data = $request->validate(array_fill_keys(['acuan', 'rag', 'cpl', 'pemetaan'], 'nullable|boolean'));

        return array_filter($data, fn ($value) => (bool) $value);
    }

    /** A read-only snapshot of every selected destination, including its current bytes. */
    private function ringkasan(Rag $rag, array $h, string $slug, array $pilih): array
    {
        $definisi = [
            'acuan' => [$rag->folderDokumenRelatif('landasan_kurikulum').'/'.Ekstraksi::namaAcuan($slug), count($h['profil_lulusan']) + count($h['cpl']) + count($h['bahan_kajian']) + count($h['mata_kuliah']), 'item Landasan Kurikulum'],
            'rag' => [$rag->folderDokumenRelatif('referensi_pendukung').'/'.Ekstraksi::namaRag($slug), count($h['cpmk']), 'CPMK'],
            'cpl' => ['output/1_cpl.json', count($h['cpl']), 'CPL'],
            'pemetaan' => ['output/2_pemetaan.json', count($h['mata_kuliah']), 'mata kuliah'],
        ];
        $tujuan = [];
        foreach ($definisi as $kunci => [$relatif, $jumlah, $label]) {
            if (empty($pilih[$kunci])) {
                continue;
            }
            $path = $rag->base($relatif);
            $lama = File::isFile($path) ? File::get($path) : null;
            $tujuan[$kunci] = [
                'path' => $relatif, 'jumlah' => $jumlah, 'label' => $label,
                'status' => $jumlah === 0 && $kunci !== 'acuan' ? 'Dilewati' : ($lama === null ? 'Ditambah' : 'Ditimpa'),
                'lama' => $lama, 'beda' => [],
            ];
            if (in_array($kunci, ['cpl', 'pemetaan'])) {
                $kolom = $kunci === 'cpl' ? ['kode', 'ranah', 'rumusan', 'profil_lulusan']
                    : ['mata_kuliah', 'sks', 'semester', 'cpl_dibebankan', 'bahan_kajian'];
                $baru = $kunci === 'cpl' ? $h['cpl'] : array_map(fn ($m) => [
                    'mata_kuliah' => $m['nama'], 'sks' => (int) $m['sks'], 'semester' => (int) $m['semester'],
                    'cpl_dibebankan' => $m['cpl'], 'bahan_kajian' => $m['bahan_kajian'],
                ], $h['mata_kuliah']);
                $dataLama = json_decode($lama ?? '{}', true);
                $barisLama = is_array($dataLama) && is_array($dataLama[$kunci] ?? null) ? $dataLama[$kunci] : [];
                $tujuan[$kunci]['beda'] = $this->perbedaan($barisLama, $baru, $kolom);
                $tujuan[$kunci]['bedaValid'] = $lama === null || (is_array($dataLama) && is_array($dataLama[$kunci] ?? null));
            }
        }

        return $tujuan;
    }

    private function perbedaan(array $lama, array $baru, array $kolom): array
    {
        $proyeksi = fn ($daftar) => collect($daftar)->filter(fn ($x) => is_array($x))
            ->map(fn ($x) => array_intersect_key($x, array_flip($kolom)))->keyBy($kolom[0])->all();
        $sebelum = $proyeksi($lama);
        $sesudah = $proyeksi($baru);
        $beda = [];
        foreach (array_unique(array_merge(array_keys($sebelum), array_keys($sesudah))) as $kode) {
            $old = $sebelum[$kode] ?? null;
            $new = $sesudah[$kode] ?? null;
            if ($old == $new) {
                continue;
            }
            $beda[] = ['kode' => $kode, 'aksi' => $old === null ? 'Ditambah' : ($new === null ? 'Dihapus' : 'Diubah'), 'lama' => $old, 'baru' => $new];
        }

        return $beda;
    }

    private function fingerprint(array $h, array $pilih, array $tujuan, array $mkTerlepas): string
    {
        return hash('sha256', serialize([$h, array_keys($pilih), $tujuan, $mkTerlepas]));
    }

    public function pratinjau(Request $request, Rag $rag, Ekstraksi $ekstraksi, string $slug)
    {
        $h = $ekstraksi->muat($slug);
        abort_unless($h, 404);
        $pilih = $this->pilihan($request);
        if (! $pilih) {
            return redirect()->route('pemecah.hasil', $slug)->withErrors(['terapkan' => 'Pilih minimal satu cara menerapkan hasil.']);
        }
        $tujuan = $this->ringkasan($rag, $h, $slug, $pilih);
        $mkTerlepas = ! empty($pilih['pemetaan']) ? $ekstraksi->mkTerlepas($h) : [];
        $fingerprint = $this->fingerprint($h, $pilih, $tujuan, $mkTerlepas);
        $request->session()->put("pemecah.pratinjau.$slug", compact('fingerprint', 'pilih'));

        return view('pemecah.pratinjau', compact('slug', 'h', 'pilih', 'tujuan', 'mkTerlepas', 'fingerprint'));
    }

    public function terapkan(Request $request, Rag $rag, Ekstraksi $ekstraksi, string $slug)
    {
        $h = $ekstraksi->muat($slug);
        abort_unless($h, 404);
        $pilih = $this->pilihan($request);
        if (! $pilih) {
            return redirect()->route('pemecah.hasil', $slug)->withErrors(['terapkan' => 'Pilih minimal satu cara menerapkan hasil.']);
        }
        $request->validate(['konfirmasi' => 'required|accepted', 'fingerprint' => 'required|string|size:64']);
        $preview = $request->session()->get("pemecah.pratinjau.$slug");
        $tujuan = $this->ringkasan($rag, $h, $slug, $pilih);
        $mkTerlepas = ! empty($pilih['pemetaan']) ? $ekstraksi->mkTerlepas($h) : [];
        $fingerprint = $this->fingerprint($h, $pilih, $tujuan, $mkTerlepas);
        if (! is_array($preview) || ! hash_equals($preview['fingerprint'], $request->fingerprint)
            || ! hash_equals($fingerprint, $request->fingerprint)) {
            return redirect()->route('pemecah.hasil', $slug)->withErrors([
                'terapkan' => 'Pratinjau tidak cocok atau data/pilihan telah berubah. Buka pratinjau kembali sebelum menerapkan.',
            ]);
        }
        if (Run::aktif()->where('dry_run', false)->exists()) {
            return back()->withErrors(['terapkan' => 'Masih ada tahap yang berjalan. Tunggu sampai selesai agar berkas tidak bentrok.']);
        }

        $pesan = [];
        if (! empty($pilih['acuan'])) {
            $ekstraksi->keAcuan($h, $slug);
            $pesan[] = 'Landasan Kurikulum disimpan ke '.$tujuan['acuan']['path'].'.';
        }
        if (! empty($pilih['rag'])) {
            if ($h['cpmk']) {
                $ekstraksi->keRag($h, $slug);
                $pesan[] = 'CPMK disimpan sebagai Referensi Pendukung ke '.$tujuan['rag']['path'].'. Jalankan index ulang agar ikut diambil RAG.';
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

        $request->session()->forget("pemecah.pratinjau.$slug");

        return redirect()->route('pemecah.hasil', $slug)
            ->with('sukses', implode(' ', $pesan))
            ->with('pemecahDiterapkan', ['slug' => $slug, 'tujuan' => array_keys(array_filter($tujuan, fn ($t) => $t['status'] !== 'Dilewati'))]);
    }
}
