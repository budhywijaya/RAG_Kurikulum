{{-- Hasil validasi keselarasan. Parameter: $peringatan (array) --}}
@if (count($peringatan))
    <div class="alert warn">
        <strong>Peringatan validasi ({{ count($peringatan) }})</strong>
        <ul>@foreach ($peringatan as $p)<li>{{ $p }}</li>@endforeach</ul>
    </div>
@else
    <div class="alert ok">Validasi keselarasan: tidak ada masalah ditemukan.</div>
@endif
