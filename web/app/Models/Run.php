<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Run extends Model
{
    protected $fillable = ['tahap', 'mk', 'berkas', 'halaman', 'dry_run', 'status', 'log', 'prompt', 'exit_code', 'mulai_at', 'selesai_at'];

    protected $casts = [
        'dry_run' => 'boolean',
        'mulai_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function scopeAktif($query)
    {
        return $query->whereIn('status', ['antri', 'berjalan']);
    }

    public function getLabelAttribute(): string
    {
        $label = config("rag.tahap.{$this->tahap}.label", $this->tahap);

        $objek = $this->mk ?? $this->berkas;

        return $objek ? "$label — $objek" : $label;
    }

    public function getSelesaiAttribute(): bool
    {
        return in_array($this->status, ['selesai', 'gagal']);
    }

    public function getDurasiAttribute(): ?string
    {
        if (! $this->mulai_at) {
            return null;
        }
        $detik = ($this->selesai_at ?? now())->diffInSeconds($this->mulai_at);

        return $detik >= 60 ? intdiv($detik, 60).'m '.($detik % 60).'d' : $detik.'d';
    }

    /** Baris "PERINGATAN VALIDASI" yang dicetak skrip Python. */
    public function getPeringatanAttribute(): array
    {
        if (! preg_match('/PERINGATAN VALIDASI:\R(.*?)(\R\s*\R|\RTersimpan:|$)/s', (string) $this->log, $m)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($b) => trim(preg_replace('/^\s*-\s*/', '', $b)),
            preg_split('/\R/', $m[1])
        )));
    }
}
