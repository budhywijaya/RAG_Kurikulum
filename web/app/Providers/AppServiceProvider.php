<?php

namespace App\Providers;

use App\Models\Run;
use App\Services\PemakaianToken;
use App\Services\Pengaturan;
use App\Services\Rag;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Rag::class);
        $this->app->singleton(Pengaturan::class);
        $this->app->singleton(PemakaianToken::class);
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $view->with('navMk', app(Rag::class)->daftarMk());
            $token = app(PemakaianToken::class);
            $view->with('tokenBar', $token->bar());
            $view->with('tokenHariIni', $token->totalHariIni());
        });

        // partials.jalankan bisa dirender puluhan kali per halaman, jadi hitung sekali per request
        View::composer(['layouts.app', 'partials.jalankan', 'partials.langkah-berikutnya', 'uji-coba', 'pemecah.pindai'], function ($view) {
            static $status;
            $status ??= [
                'runAktif' => Run::aktif()->latest()->first(),
                'adaKey' => app(Pengaturan::class)->adaKeyLlm(),
            ];
            $view->with($status);
        });
    }
}
