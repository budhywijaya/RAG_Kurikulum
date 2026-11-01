<?php

namespace App\Jobs;

use App\Models\Run;
use App\Services\Pengaturan;
use App\Services\Rag;
use App\Services\ReviewHasil;
use App\Services\Sandbox;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Menjalankan satu tahap rag_kurikulum.py dan mengalirkan output-nya ke kolom runs.log
 * supaya bisa dipantau langsung dari browser.
 */
class JalankanTahap implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public Run $run)
    {
        $this->timeout = config('rag.timeout') + 60;
    }

    public function handle(Rag $rag, Pengaturan $pengaturan, Sandbox $sandbox): void
    {
        $run = $this->run;
        $run->update(['status' => 'berjalan', 'mulai_at' => now(), 'log' => '']);

        // Dry-run menulis jawaban contoh ke output/ dan index tiruan ke index/, jadi jalankan di salinan
        // uji coba agar hasil asli tidak tertimpa. Run sungguhan mencadangkan hasil lama ke output/riwayat/.
        if ($run->dry_run) {
            $folderKerja = $sandbox->siapkan();
            if ($run->berkas) {
                $sandbox->salinSumber($run->berkas);
            }
            $catatan = "[uji coba] dijalankan di salinan uji coba: $folderKerja\n"
                ."[uji coba] Gemini tidak dipanggil; hasil asli di output/ dan index/ tidak diubah.\n";
        } else {
            $folderKerja = $rag->base();
            if (! in_array($run->tahap, ['index', 'ekstrak'])) {
                (new ReviewHasil($rag))->sebelumPerubahan();
            }
            $catatan = $this->cadangkanHasil($rag);
        }

        // skrip memakai Path(__file__).parent sebagai basis folder, jadi jalankan salinan yang ada di folder kerja
        $perintah = [config('rag.python'), '-u', $folderKerja.DIRECTORY_SEPARATOR.config('rag.script'), $run->tahap];
        if ($run->mk) {
            array_push($perintah, '--mk', $run->mk);
        }
        if ($run->berkas) {
            array_push($perintah, '--berkas', Rag::berkasRelatif($run->berkas));
        }
        if ($run->halaman) {
            array_push($perintah, '--halaman', $run->halaman);
        }
        if ($run->dry_run) {
            $perintah[] = '--dry-run';
        }

        $log = $catatan.'$ '.implode(' ', array_map(fn ($a) => str_contains($a, ' ') ? "\"$a\"" : $a, $perintah))."\n\n";
        $terakhirSimpan = 0;
        $tulis = function (bool $paksa = false) use ($run, &$log, &$terakhirSimpan) {
            if ($paksa || microtime(true) - $terakhirSimpan > 0.5) {
                $run->forceFill(['log' => $log])->saveQuietly();
                $terakhirSimpan = microtime(true);
            }
        };

        $hasil = Process::path($folderKerja)
            ->env($pengaturan->envProses() + ['RAG_RUN_ID' => (string) $run->id])  // dicatat bersama pemakaian token
            ->timeout(config('rag.timeout'))
            ->run($perintah, function (string $tipe, string $keluaran) use (&$log, $tulis) {
                $log .= $keluaran;
                $tulis();
            });

        if ($hasil->successful() && ! $run->dry_run && ! in_array($run->tahap, ['index', 'ekstrak'])) {
            (new ReviewHasil($rag))->catatDraf(Rag::namaHasil($run->tahap, $run->mk));
        }
        $log .= "\n[proses selesai dengan kode {$hasil->exitCode()}]\n";
        $run->forceFill([
            'log' => $log,
            'prompt' => $this->bacaPrompt($folderKerja),
            'exit_code' => $hasil->exitCode(),
            'status' => $hasil->successful() ? 'selesai' : 'gagal',
            'selesai_at' => now(),
        ])->save();
    }

    /** Prompt yang ditulis skrip ke output/prompt_<tahap>.txt selama proses ini (bukan sisa proses lama). */
    private function bacaPrompt(string $folderKerja): ?string
    {
        $path = $folderKerja.DIRECTORY_SEPARATOR.'output'.DIRECTORY_SEPARATOR.'prompt_'.$this->run->tahap.'.txt';
        if ($this->run->tahap === 'index' || ! File::exists($path)
            || File::lastModified($path) < $this->run->mulai_at->getTimestamp() - 1) {
            return null;
        }

        return File::get($path);
    }

    /** Salin hasil yang akan ditimpa tahap ini ke output/riwayat/<nama>_<waktu>.json. */
    private function cadangkanHasil(Rag $rag): string
    {
        $run = $this->run;
        if ($run->tahap === 'index') {
            return '';
        }
        if ($run->tahap === 'ekstrak') {
            $slug = Rag::slug(pathinfo($run->berkas, PATHINFO_FILENAME));
            $cadangan = $rag->cadangkan($rag->base("output/ekstraksi/$slug.json"), "ekstraksi_$slug");
        } else {
            $nama = Rag::namaHasil($run->tahap, $run->mk);
            $cadangan = $rag->cadangkan($rag->pathHasil($nama), $nama);
        }

        return $cadangan ? "[cadangan] hasil sebelumnya disalin ke output/riwayat/$cadangan\n" : '';
    }

    public function failed(Throwable $e): void
    {
        $this->run->refresh();
        $this->run->update([
            'status' => 'gagal',
            'selesai_at' => now(),
            'log' => $this->run->log."\n[ERROR] ".$e->getMessage()."\n",
        ]);
    }
}
