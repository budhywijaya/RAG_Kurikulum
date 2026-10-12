<?php

namespace App\Services\Ekspor;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Style\Section as GayaSection;

/** Merender struktur dari Dokumen menjadi berkas .docx. */
class PenulisWord
{
    private const WARNA_GARIS = '9AA5B4';
    private const WARNA_KEPALA = 'E8F0F9';
    private const WARNA_SOROT = 'F2F5F9';
    private const WARNA_AKSEN = '1F5F9E';
    private const MARGIN_CM = 2;

    private float $lebarTwip;

    /** Menulis dokumen ke berkas sementara dan mengembalikan path-nya. */
    public function tulis(array $dok): string
    {
        Settings::setOutputEscapingEnabled(true);

        $word = new PhpWord();
        $word->getDocInfo()->setTitle($dok['judul'].($dok['subjudul'] ? ' — '.$dok['subjudul'] : ''));
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(10);
        $word->setDefaultParagraphStyle(['spaceAfter' => 60, 'spacing' => 0]);
        $word->addTitleStyle(1, ['size' => 14, 'bold' => true, 'color' => self::WARNA_AKSEN], ['spaceBefore' => 240, 'spaceAfter' => 120, 'keepNext' => true]);
        $word->addTitleStyle(2, ['size' => 12, 'bold' => true, 'color' => self::WARNA_AKSEN], ['spaceBefore' => 200, 'spaceAfter' => 80, 'keepNext' => true]);
        $word->addTitleStyle(3, ['size' => 11, 'bold' => true], ['spaceBefore' => 160, 'spaceAfter' => 60, 'keepNext' => true]);
        $word->addNumberingStyle('bernomor', ['type' => 'multilevel', 'levels' => [
            ['format' => 'decimal', 'text' => '%1.', 'left' => 360, 'hanging' => 360, 'tabPos' => 360],
        ]]);

        $landscape = $dok['orientasi'] === 'landscape';
        $margin = Converter::cmToTwip(self::MARGIN_CM);
        $section = $word->addSection([
            'orientation' => $landscape ? GayaSection::ORIENTATION_LANDSCAPE : GayaSection::ORIENTATION_PORTRAIT,
            'pageSizeW' => Converter::cmToTwip($landscape ? 29.7 : 21),
            'pageSizeH' => Converter::cmToTwip($landscape ? 21 : 29.7),
            'marginLeft' => $margin, 'marginRight' => $margin, 'marginTop' => $margin, 'marginBottom' => $margin,
        ]);
        $this->lebarTwip = Converter::cmToTwip(($landscape ? 29.7 : 21) - 2 * self::MARGIN_CM);

        $footer = $section->addFooter();
        $footer->addPreserveText(
            $dok['judul'].($dok['subjudul'] ? ' — '.$dok['subjudul'] : '').'    |    Halaman {PAGE} dari {NUMPAGES}',
            ['size' => 8, 'color' => '6B7686'], ['alignment' => 'right']
        );

        $this->sampul($section, $dok);
        foreach ($dok['isi'] as $blok) {
            $this->blok($section, $blok);
        }

        $path = tempnam(sys_get_temp_dir(), 'docx');
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }

    private function sampul($section, array $dok): void
    {
        if ($dok['kop']) {
            $section->addText($dok['kop'], ['size' => 9, 'bold' => true, 'color' => '6B7686'], ['alignment' => 'center', 'spaceAfter' => 120]);
        }
        $section->addText(mb_strtoupper($dok['judul']), ['size' => 16, 'bold' => true], ['alignment' => 'center', 'spaceAfter' => 40]);
        if ($dok['subjudul']) {
            $section->addText($dok['subjudul'], ['size' => 13], ['alignment' => 'center', 'spaceAfter' => 40]);
        }
        $section->addText('Tanggal: '.$dok['tanggal'], ['size' => 9, 'color' => '6B7686'], [
            'alignment' => 'center', 'spaceAfter' => 240,
            'borderBottomSize' => 6, 'borderBottomColor' => self::WARNA_GARIS,
        ]);
    }

    private function blok($section, array $b): void
    {
        switch ($b['tipe']) {
            case 'judul':
                $section->addTitle($b['teks'], $b['level']);
                break;

            case 'paragraf':
                $section->addText($b['teks'], null, ['alignment' => 'both', 'spaceAfter' => 120]);
                break;

            case 'halaman_baru':
                $section->addPageBreak();
                break;

            case 'daftar':
                foreach ($b['item'] as $item) {
                    $b['bernomor']
                        ? $section->addListItem($item, 0, null, 'bernomor')
                        : $section->addListItem($item, 0);
                }
                break;

            case 'info':
                $tabel = $section->addTable(['cellMargin' => 40]);
                foreach ($b['baris'] as [$label, $nilai]) {
                    $tabel->addRow();
                    $tabel->addCell((int) ($this->lebarTwip * .22))->addText($label, ['bold' => true]);
                    $tabel->addCell((int) ($this->lebarTwip * .78))->addText(': '.$nilai);
                }
                $section->addTextBreak(1, ['size' => 6]);
                break;

            case 'ttd':
                $n = count($b['jabatan']);
                $tabel = $section->addTable(['borderSize' => 6, 'borderColor' => self::WARNA_GARIS, 'cellMargin' => 80]);
                $tabel->addRow();
                foreach ($b['jabatan'] as $j) {
                    $tabel->addCell((int) ($this->lebarTwip / $n), ['bgColor' => self::WARNA_KEPALA])
                        ->addText($j, ['bold' => true], ['alignment' => 'center']);
                }
                $tabel->addRow(Converter::cmToTwip(2.2));
                foreach ($b['jabatan'] as $j) {
                    $sel = $tabel->addCell((int) ($this->lebarTwip / $n), ['valign' => 'bottom']);
                    $sel->addText('(.................................................)', ['color' => '6B7686'], ['alignment' => 'center']);
                }
                $section->addTextBreak(1, ['size' => 6]);
                break;

            case 'tabel':
                $this->tabel($section, $b);
                break;
        }
    }

    private function tabel($section, array $b): void
    {
        $totalBobot = array_sum(array_column($b['kolom'], 1)) ?: 1;
        $lebar = array_map(fn ($k) => (int) ($this->lebarTwip * $k[1] / $totalBobot), $b['kolom']);
        $rata = array_map(fn ($k) => ($k[2] ?? 'kiri') === 'tengah' ? 'center' : 'left', $b['kolom']);
        $paraf = fn ($i) => ['alignment' => $rata[$i], 'spaceAfter' => 0];

        $tabel = $section->addTable([
            'borderSize' => 6, 'borderColor' => self::WARNA_GARIS, 'cellMargin' => 60, 'layout' => 'fixed',
        ]);

        $tabel->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($b['kolom'] as $i => $k) {
            $tabel->addCell($lebar[$i], ['bgColor' => self::WARNA_KEPALA, 'valign' => 'center'])
                ->addText($k[0], ['bold' => true, 'size' => 9], ['alignment' => 'center', 'spaceAfter' => 0]);
        }

        foreach ($b['baris'] as $r => $baris) {
            $tabel->addRow(null, ['cantSplit' => true]);
            $gaya = in_array($r, $b['sorot'] ?? []) ? ['bgColor' => self::WARNA_SOROT] : [];
            $font = in_array($r, $b['sorot'] ?? []) ? ['bold' => true, 'size' => 9] : ['size' => 9];
            foreach ($baris as $i => $sel) {
                $c = $tabel->addCell($lebar[$i], $gaya);
                if (is_array($sel)) {
                    foreach ($sel as $butir) {
                        $c->addText('• '.$butir, $font, ['spaceAfter' => 20, 'indentation' => ['left' => 140, 'hanging' => 140]]);
                    }
                    if (! $sel) {
                        $c->addText('');
                    }
                } else {
                    $c->addText((string) $sel, $font, $paraf($i));
                }
            }
        }
        $section->addTextBreak(1, ['size' => 6]);
    }
}
