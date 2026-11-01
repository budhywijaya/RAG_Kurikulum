<section class="panel review-panel" aria-label="Review hasil">
    <div class="baris spasi">
        <div>
            <h2>Status review <span class="lencana {{ in_array($review['status'], ['direview', 'final']) ? 'ok' : 'warn' }}">{{ $review['label'] }}</span></h2>
            <p class="muted kecil">Validasi otomatis bukan persetujuan akademik. Tandai hanya setelah memeriksa isi dan sumbernya.</p>
            @if ($review['waktu'])<p class="muted kecil">Review terakhir: {{ $review['waktu'] }}</p>@endif
            @if (in_array($review['status'], ['usang', 'revisi']))
                <a class="btn kecil" href="{{ route('hasil.perubahan', $namaReview) }}">Bandingkan perubahan</a>
            @endif
        </div>
        <form method="post" action="{{ route('hasil.review', $namaReview) }}" class="baris">
            @csrf
            <input type="hidden" name="token" value="{{ $review['token'] }}">
            <button class="btn kecil" name="status" value="revisi">Perlu revisi</button>
            <button class="btn kecil utama" name="status" value="direview">Tandai sudah direview</button>
            <button class="btn kecil" name="status" value="final">Tetapkan final</button>
        </form>
    </div>
</section>
