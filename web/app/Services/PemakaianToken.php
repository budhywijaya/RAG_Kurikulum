<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * Membaca output/pemakaian_token.jsonl yang ditulis rag_kurikulum.py (satu baris per panggilan API),
 * baik dari proses web maupun CLI.
 */
class PemakaianToken
{
    private ?Collection $cache = null;

    public function __construct(private Rag $rag, private Pengaturan $pengaturan)
    {
    }

    public function path(): string
    {
        return $this->rag->base('output/pemakaian_token.jsonl');
    }

    /** Semua catatan, terbaru di akhir. Dibaca sekali per request. */
    public function semua(): Collection
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $path = $this->path();
        if (! File::exists($path)) {
            return $this->cache = collect();
        }

        return $this->cache = collect(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn ($baris) => json_decode($baris, true))
            ->filter(fn ($r) => is_array($r) && isset($r['waktu'], $r['penyedia']))
            ->map(fn ($r) => $r + ['waktu_c' => Carbon::parse($r['waktu'])->timezone(config('app.timezone'))])
            ->values();
    }

    /** Catatan dalam periode berjalan: harian | bulanan | total. */
    public function dalamPeriode(string $periode): Collection
    {
        $sekarang = now();

        return $this->semua()->filter(fn ($r) => match ($periode) {
            'harian' => $r['waktu_c']->isSameDay($sekarang),
            'bulanan' => $r['waktu_c']->isSameMonth($sekarang),
            default => true,
        });
    }

    /**
     * Ringkasan per penyedia untuk bar token: pemakaian pada periode batasnya (bawaan: hari ini).
     * Penyedia ditampilkan jika punya API key atau pernah dipakai.
     */
    public function bar(): array
    {
        $s = $this->pengaturan->semua();
        $hasil = [];
        foreach (Pengaturan::PENYEDIA as $p => $info) {
            $periode = $s["periode_$p"] ?: 'harian';
            $dipakai = (int) $this->dalamPeriode($periode)->where('penyedia', $p)->sum('total');
            if (! $this->pengaturan->apiKey($p) && ! $this->semua()->contains('penyedia', $p)) {
                continue;
            }
            $batas = (int) ($s["batas_$p"] ?? 0);
            $hasil[] = [
                'penyedia' => $p,
                'label' => $info['label'],
                'dipakai' => $dipakai,
                'batas' => $batas ?: null,
                'persen' => $batas ? min(100, round($dipakai / $batas * 100, 1)) : null,
                'periode' => Pengaturan::PERIODE[$periode] ?? $periode,
                'ada_key' => (bool) $this->pengaturan->apiKey($p),
            ];
        }

        return $hasil;
    }

    public function totalHariIni(): int
    {
        return (int) $this->dalamPeriode('harian')->sum('total');
    }

    /** Total per hari per penyedia untuk $hari hari terakhir (termasuk hari ini). */
    public function perHari(int $hari = 14): array
    {
        $awal = now()->startOfDay()->subDays($hari - 1);
        $kelompok = $this->semua()->filter(fn ($r) => $r['waktu_c']->gte($awal))
            ->groupBy(fn ($r) => $r['waktu_c']->format('Y-m-d'));

        return collect(range(0, $hari - 1))->map(function ($i) use ($awal, $kelompok) {
            $tanggal = $awal->copy()->addDays($i);
            $isi = $kelompok->get($tanggal->format('Y-m-d'), collect());

            return [
                'tanggal' => $tanggal,
                'per_penyedia' => collect(array_keys(Pengaturan::PENYEDIA))
                    ->mapWithKeys(fn ($p) => [$p => (int) $isi->where('penyedia', $p)->sum('total')])->all(),
                'total' => (int) $isi->sum('total'),
            ];
        })->all();
    }

    /** Total per tahap (dan per penyedia/model) sepanjang waktu. */
    public function perTahap(): Collection
    {
        return $this->semua()->groupBy(fn ($r) => $r['tahap'] ?? '-')
            ->map(fn ($isi, $tahap) => [
                'tahap' => $tahap,
                'label' => config("rag.tahap.$tahap.label", $tahap),
                'panggilan' => $isi->count(),
                'input' => (int) $isi->sum('input'),
                'output' => (int) $isi->sum('output'),
                'berpikir' => (int) $isi->sum('berpikir'),
                'total' => (int) $isi->sum('total'),
            ])
            ->sortByDesc('total')->values();
    }

    public function perModel(): Collection
    {
        return $this->semua()->groupBy(fn ($r) => $r['penyedia'].'/'.$r['model'])
            ->map(fn ($isi, $kunci) => [
                'penyedia' => $isi->first()['penyedia'],
                'model' => $isi->first()['model'],
                'panggilan' => $isi->count(),
                'total' => (int) $isi->sum('total'),
            ])
            ->sortByDesc('total')->values();
    }

    public function untukRun(int $runId): Collection
    {
        return $this->semua()->filter(fn ($r) => (string) ($r['run_id'] ?? '') === (string) $runId)->values();
    }

    public function terbaru(int $jumlah = 30): Collection
    {
        return $this->semua()->reverse()->take($jumlah)->values();
    }

    /** Angka ringkas: 1.284 · 12,9 rb · 4,2 jt · 1,1 M */
    public static function ringkas(int|float $n): string
    {
        foreach ([1e9 => 'M', 1e6 => 'jt', 1e4 => 'rb'] as $batas => $satuan) {
            if (abs($n) >= $batas) {
                $nilai = $n / ($satuan === 'rb' ? 1e3 : $batas);

                return rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',')." $satuan";
            }
        }

        return number_format($n, 0, ',', '.');
    }

    /** Tingkat meter dari persen pemakaian terhadap batas. */
    public static function tingkat(?float $persen): array
    {
        return match (true) {
            $persen === null => ['kelas' => '', 'label' => 'tanpa batas'],
            $persen >= 100 => ['kelas' => 'kritis', 'label' => '⛔ batas tercapai, dilewati'],
            $persen >= 80 => ['kelas' => 'waspada', 'label' => '⚠ hampir habis'],
            default => ['kelas' => 'normal', 'label' => '✓ aman'],
        };
    }
}
