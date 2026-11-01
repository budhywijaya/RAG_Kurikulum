<?php

namespace App\Http\Controllers;

use App\Services\Rag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DokumenController extends Controller
{
    public function index(Rag $rag)
    {
        $folder = collect(config('rag.folder_dokumen'))
            ->map(fn ($label, $kunci) => ['label' => $label, 'path' => $rag->folderDokumenRelatif($kunci), 'file' => $rag->daftarDokumen($kunci)]);

        return view('dokumen.index', ['folder' => $folder, 'index' => $rag->statusIndex()]);
    }

    public function store(Request $request, Rag $rag)
    {
        $request->validate([
            'folder' => 'required|in:'.implode(',', array_merge(array_keys(config('rag.folder_dokumen')), array_keys(Rag::ALIAS_FOLDER_DOKUMEN))),
            'file' => 'required|array|min:1',
            'file.*' => 'file|max:51200',
        ]);

        $folder = Rag::ALIAS_FOLDER_DOKUMEN[$request->folder] ?? $request->folder;
        $tujuan = $rag->folderDokumen($folder);
        File::ensureDirectoryExists($tujuan);

        foreach ($request->file('file') as $f) {
            if (! in_array(strtolower($f->getClientOriginalExtension()), Rag::EKSTENSI_DOKUMEN)) {
                return back()->withErrors(['file' => "{$f->getClientOriginalName()}: hanya .md, .txt, .pdf yang didukung."]);
            }
        }
        foreach ($request->file('file') as $f) {
            $bersih = ltrim(preg_replace('/[^\w\-. ()]+/u', '_', basename($f->getClientOriginalName())), '.');
            $f->move($tujuan, $bersih);
        }

        $pesan = count($request->file('file')).' dokumen diunggah ke '.config("rag.folder_dokumen.$folder").'.';
        if ($folder === 'referensi_pendukung') {
            $pesan .= ' Jalankan indexing ulang agar dokumen ikut diambil lewat RAG.';
        }

        return back()->with('sukses', $pesan);
    }

    public function show(Rag $rag, string $folder, string $nama)
    {
        $path = $rag->pathDokumen($folder, $nama);
        abort_unless(File::exists($path), 404);

        return str_ends_with(strtolower($nama), '.pdf')
            ? response()->file($path)
            : response(File::get($path), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function destroy(Rag $rag, string $folder, string $nama)
    {
        $path = $rag->pathDokumen($folder, $nama);
        abort_unless(File::exists($path), 404);
        File::delete($path);

        $folder = Rag::ALIAS_FOLDER_DOKUMEN[$folder] ?? $folder;

        return back()->with('sukses', "$nama dihapus dari ".config("rag.folder_dokumen.$folder").'.');
    }
}
