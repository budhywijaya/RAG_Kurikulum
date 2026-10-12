{{-- Dropdown model. Parameter: $id, $nama (nama field), $penyedia; memakai $daftarModel dan $nilai dari halaman Pengaturan --}}
@php
    // nilai kiriman yang ditolak validasi (tidak ada di daftar) jangan dipakai; kembali ke yang tersimpan
    $terpilih = in_array(old($nama), $daftarModel[$penyedia]['model'], true) ? old($nama) : $nilai[$nama];
@endphp
<select id="{{ $id }}" name="{{ $nama }}" data-model="{{ $penyedia }}">
    @foreach ($daftarModel[$penyedia]['model'] as $m)
        <option value="{{ $m }}" @selected($m === $terpilih)>{{ $m }}{{ $m === \App\Services\Pengaturan::BAWAAN[$nama] ? ' (bawaan)' : '' }}</option>
    @endforeach
</select>
