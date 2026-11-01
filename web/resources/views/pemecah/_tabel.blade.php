{{-- Tabel sederhana untuk hasil ekstraksi. Parameter: $kolom (judul), $baris (array sel) --}}
@if (count($baris))
    <div class="tabel-wrap">
        <table>
            <thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($baris as $b)
                <tr>
                    @foreach ($b as $i => $sel)
                        <td @class(['kode' => $i === 0 && $kolom[0] === 'Kode', 'muted kecil' => $kolom[$i] === 'Hal.'])>
                            @if ($kolom[$i] === 'Hal.' && $sumberAda && filter_var($sel, FILTER_VALIDATE_INT) !== false && (int) $sel > 0)
                                <a class="tautan-sumber" data-halaman="{{ (int) $sel }}" href="{{ route('pemecah.sumber', $h['sumber']) }}{{ $sumberPdf ? '#page='.(int) $sel : '' }}" target="_blank" rel="noopener">Lihat sumber halaman {{ (int) $sel }}</a>
                            @else
                                {{ $sel ?: '–' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="kosong">Tidak ditemukan di halaman yang diekstrak.</div>
@endif
