<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $dok['judul'] }}{{ $dok['subjudul'] ? ' — '.$dok['subjudul'] : '' }}</title>
<style>
    @page { margin: 1.8cm 1.8cm 2cm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.6pt; line-height: 1.35; color: #1d2433; }
    .kop { text-align: center; font-size: 8pt; font-weight: bold; color: #6b7686; letter-spacing: .4pt; margin-bottom: 8pt; }
    .judul-dok { text-align: center; font-size: 15pt; font-weight: bold; margin: 0; }
    .subjudul-dok { text-align: center; font-size: 12pt; margin: 3pt 0 0; }
    .tanggal { text-align: center; font-size: 8pt; color: #6b7686; padding-bottom: 8pt; border-bottom: .8pt solid #9aa5b4; margin: 4pt 0 12pt; }
    h1, h2, h3 { color: #1f5f9e; page-break-after: avoid; margin: 12pt 0 5pt; }
    h1 { font-size: 13pt; }
    h2 { font-size: 11pt; }
    h3 { font-size: 10pt; color: #1d2433; }
    p { margin: 0 0 6pt; text-align: justify; }
    table { width: 100%; border-collapse: collapse; margin: 0 0 9pt; }
    table.data th, table.data td { border: .6pt solid #9aa5b4; padding: 3pt 4pt; vertical-align: top; }
    table.data th { background: #e8f0f9; font-weight: bold; text-align: center; vertical-align: middle; }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    table.data tr.sorot td { background: #f2f5f9; font-weight: bold; }
    td.tengah { text-align: center; }
    td ul { margin: 0; padding-left: 9pt; }
    td li { margin-bottom: 1pt; }
    table.info td { padding: 1.5pt 4pt 1.5pt 0; vertical-align: top; }
    table.info td.label { width: 22%; font-weight: bold; }
    table.ttd td { border: .6pt solid #9aa5b4; text-align: center; padding: 4pt; }
    table.ttd tr.kepala td { background: #e8f0f9; font-weight: bold; }
    table.ttd tr.ruang td { height: 58pt; vertical-align: bottom; color: #6b7686; }
    ol { margin: 0 0 6pt; padding-left: 16pt; }
    .halaman-baru { page-break-before: always; }
</style>
</head>
<body>
    @if ($dok['kop'])<div class="kop">{{ $dok['kop'] }}</div>@endif
    <div class="judul-dok">{{ mb_strtoupper($dok['judul']) }}</div>
    @if ($dok['subjudul'])<div class="subjudul-dok">{{ $dok['subjudul'] }}</div>@endif
    <div class="tanggal">Tanggal: {{ $dok['tanggal'] }}</div>

    @foreach ($dok['isi'] as $b)
        @switch ($b['tipe'])
            @case('judul')
                <h{{ $b['level'] }}>{{ $b['teks'] }}</h{{ $b['level'] }}>
                @break

            @case('paragraf')
                <p>{{ $b['teks'] }}</p>
                @break

            @case('halaman_baru')
                <div class="halaman-baru"></div>
                @break

            @case('daftar')
                @if ($b['bernomor'])
                    <ol>@foreach ($b['item'] as $i)<li>{{ $i }}</li>@endforeach</ol>
                @else
                    <ul>@foreach ($b['item'] as $i)<li>{{ $i }}</li>@endforeach</ul>
                @endif
                @break

            @case('info')
                <table class="info">
                    @foreach ($b['baris'] as [$label, $nilai])
                        <tr><td class="label">{{ $label }}</td><td>: {{ $nilai }}</td></tr>
                    @endforeach
                </table>
                @break

            @case('ttd')
                <table class="ttd">
                    <tr class="kepala">@foreach ($b['jabatan'] as $j)<td style="width: {{ 100 / count($b['jabatan']) }}%">{{ $j }}</td>@endforeach</tr>
                    <tr class="ruang">@foreach ($b['jabatan'] as $j)<td>(.................................................)</td>@endforeach</tr>
                </table>
                @break

            @case('tabel')
                @php($total = array_sum(array_column($b['kolom'], 1)) ?: 1)
                <table class="data">
                    <thead>
                        <tr>@foreach ($b['kolom'] as $k)<th style="width: {{ round($k[1] / $total * 100, 2) }}%">{{ $k[0] }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                    @foreach ($b['baris'] as $r => $baris)
                        <tr @class(['sorot' => in_array($r, $b['sorot'] ?? [])])>
                            @foreach ($baris as $i => $sel)
                                <td @class(['tengah' => ($b['kolom'][$i][2] ?? 'kiri') === 'tengah'])>
                                    @if (is_array($sel))
                                        <ul>@foreach ($sel as $butir)<li>{{ $butir }}</li>@endforeach</ul>
                                    @else
                                        {{ $sel }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @break
        @endswitch
    @endforeach
</body>
</html>
