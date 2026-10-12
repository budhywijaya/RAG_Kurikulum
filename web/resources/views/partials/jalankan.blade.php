{{-- Tombol menjalankan satu tahap dengan Gemini. Uji coba tanpa Gemini ada di menu Uji coba (dry-run).
     Parameter: $tahap, $mkNama (opsional), $teks, $nonaktif (opsional), $utama (opsional), $ulang (opsional) --}}
<form class="inline" method="post" action="{{ route('runs.store') }}"
      onsubmit="return {{ ($ulang ?? false) ? 'confirm(\'Hasil lama akan ditimpa (salinannya disimpan di output/riwayat/). Lanjutkan?\')' : 'true' }}">
    @csrf
    <input type="hidden" name="tahap" value="{{ $tahap }}">
    @if ($mkNama ?? null)<input type="hidden" name="mk" value="{{ $mkNama }}">@endif
    <button class="btn kecil {{ ($utama ?? false) ? 'utama' : '' }}"
            @disabled(($nonaktif ?? false) || $runAktif || ! $adaKey)
            @unless ($adaKey) title="Isi API key (Gemini, Groq, atau Qwen) di Pengaturan dulu, atau coba lewat menu Uji coba" @endunless>{{ $teks }}</button>
</form>
