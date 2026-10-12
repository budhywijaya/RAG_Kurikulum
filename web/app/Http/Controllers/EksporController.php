<?php

namespace App\Http\Controllers;

use App\Services\Ekspor\Dokumen;
use App\Services\Ekspor\PenulisWord;
use Barryvdh\DomPDF\Facade\Pdf;

class EksporController extends Controller
{
    public function __invoke(Dokumen $dokumen, PenulisWord $word, string $nama, string $format)
    {
        $dok = $dokumen->buat($nama);
        abort_unless($dok, 404, 'Hasil belum ada, jadi belum bisa diekspor.');

        if ($format === 'docx') {
            return response()->download($word->tulis($dok), $dok['nama_berkas'].'.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend();
        }

        $pdf = Pdf::loadView('ekspor.pdf', ['dok' => $dok])
            ->setPaper('a4', $dok['orientasi'])
            ->setOption(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true]);

        // Nomor halaman di kaki setiap halaman. Teks ini ditambahkan setelah render, jadi hanya pakai
        // karakter yang pasti ada di subset font (tanda pisah panjang tidak ikut, maka pakai "-").
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $kanvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $kaki = $dok['judul'].($dok['subjudul'] ? ' - '.$dok['subjudul'] : '').'   |   Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        // lebar diukur dengan angka contoh, bukan teks placeholder yang lebih panjang
        $contoh = str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], '99', $kaki);
        $lebarTeks = $dompdf->getFontMetrics()->getTextWidth($contoh, $font, 7);
        $kanvas->page_text($kanvas->get_width() - $lebarTeks - 51, $kanvas->get_height() - 34, $kaki, $font, 7, [0.42, 0.46, 0.53]);

        return $pdf->stream($dok['nama_berkas'].'.pdf');
    }
}
