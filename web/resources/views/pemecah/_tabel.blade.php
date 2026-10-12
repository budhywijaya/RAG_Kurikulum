{{-- Tabel sederhana untuk hasil ekstraksi. Parameter: $kolom (judul), $baris (array sel) --}}
@if (count($baris))
    <div class="tabel-wrap">
        <table>
            <thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($baris as $b)
                <tr>
                    @foreach ($b as $i => $sel)
                        <td @class(['kode' => $i === 0 && $kolom[0] === 'Kode', 'muted kecil' => $kolom[$i] === 'Hal.'])>{{ $sel }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="kosong">Tidak ditemukan di halaman yang diekstrak.</div>
@endif
