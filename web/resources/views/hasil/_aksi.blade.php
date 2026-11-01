{{-- Tombol revisi/unduh/ekspor untuk satu berkas hasil. Parameter: $nama --}}
<span class="baris">
    <a class="btn kecil" href="{{ route('hasil.edit', $nama) }}">Revisi hasil</a>
    <a class="btn kecil" href="{{ route('hasil.unduh', $nama) }}">.json</a>
    <a class="btn kecil" href="{{ route('ekspor', [$nama, 'docx']) }}">Word</a>
    <a class="btn kecil" href="{{ route('ekspor', [$nama, 'pdf']) }}" target="_blank">PDF</a>
</span>
