@if (count($runs))
    <div class="tabel-wrap">
        <table>
            <thead><tr><th>#</th><th>Tahap</th><th>Status</th><th>Mode</th><th>Durasi</th><th>Waktu</th><th></th></tr></thead>
            <tbody>
            @foreach ($runs as $r)
                <tr>
                    <td class="muted">{{ $r->id }}</td>
                    <td>{{ $r->label }}</td>
                    <td>@include('runs._status', ['run' => $r])</td>
                    <td>@if ($r->dry_run)<span class="lencana">uji coba</span>@else<span class="lencana info">Gemini</span>@endif</td>
                    <td class="muted">{{ $r->durasi ?? '–' }}</td>
                    <td class="muted kecil">{{ $r->created_at->format('d M Y H:i') }}</td>
                    <td><a class="btn kecil" href="{{ route('runs.show', $r) }}">Log</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="kosong">Belum ada proses.</div>
@endif
