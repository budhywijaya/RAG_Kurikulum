@php($kelas = ['antri' => '', 'berjalan' => 'warn', 'selesai' => 'ok', 'gagal' => 'bad'][$run->status] ?? '')
<span class="lencana {{ $kelas }}" data-status>{{ $run->status }}</span>
@if ($run->status === 'selesai' && count($run->peringatan))
    <span class="lencana warn">{{ count($run->peringatan) }} peringatan</span>
@endif
