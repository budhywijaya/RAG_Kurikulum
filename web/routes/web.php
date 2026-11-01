<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\PemecahController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\UjiCobaController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen.index');
Route::post('/dokumen', [DokumenController::class, 'store'])->name('dokumen.store');
Route::get('/dokumen/{folder}/{nama}', [DokumenController::class, 'show'])->name('dokumen.show')->where('folder', 'landasan_kurikulum|referensi_pendukung|acuan|rps_lama');
Route::delete('/dokumen/{folder}/{nama}', [DokumenController::class, 'destroy'])->name('dokumen.destroy')->where('folder', 'landasan_kurikulum|referensi_pendukung|acuan|rps_lama');

Route::get('/proses', [RunController::class, 'index'])->name('runs.index');
Route::post('/proses', [RunController::class, 'store'])->name('runs.store');
Route::get('/proses/{run}', [RunController::class, 'show'])->name('runs.show');
Route::get('/proses/{run}/status', [RunController::class, 'status'])->name('runs.status');
Route::post('/proses/{run}/batal', [RunController::class, 'cancel'])->name('runs.cancel');

Route::get('/pemecah', [PemecahController::class, 'index'])->name('pemecah.index');
Route::post('/pemecah', [PemecahController::class, 'store'])->name('pemecah.store');
Route::get('/pemecah/sumber/{nama}', [PemecahController::class, 'pindai'])->name('pemecah.pindai');
Route::get('/pemecah/sumber/{nama}/lihat', [PemecahController::class, 'sumber'])->name('pemecah.sumber');
Route::get('/pemecah/hasil/{slug}', [PemecahController::class, 'hasil'])->name('pemecah.hasil');
Route::get('/pemecah/hasil/{slug}/edit', [PemecahController::class, 'edit'])->name('pemecah.edit');
Route::put('/pemecah/hasil/{slug}', [PemecahController::class, 'update'])->name('pemecah.update');
Route::get('/pemecah/hasil/{slug}/unduh', [PemecahController::class, 'unduh'])->name('pemecah.unduh');
Route::get('/pemecah/hasil/{slug}/pratinjau', [PemecahController::class, 'pratinjau'])->name('pemecah.pratinjau');
Route::post('/pemecah/hasil/{slug}/terapkan', [PemecahController::class, 'terapkan'])->name('pemecah.terapkan');

Route::get('/uji-coba', [UjiCobaController::class, 'index'])->name('uji-coba');
Route::post('/uji-coba/salin-ulang', [UjiCobaController::class, 'reset'])->name('uji-coba.reset');

Route::get('/hasil/cpl', [HasilController::class, 'cpl'])->name('hasil.cpl');
Route::get('/hasil/pemetaan', [HasilController::class, 'pemetaan'])->name('hasil.pemetaan');
Route::get('/hasil/mk/{slug}', [HasilController::class, 'mk'])->name('hasil.mk');
Route::get('/hasil/{nama}/edit', [HasilController::class, 'edit'])->name('hasil.edit')->where('nama', '[1-5]_[a-z0-9_]+');
Route::put('/hasil/{nama}', [HasilController::class, 'update'])->name('hasil.update')->where('nama', '[1-5]_[a-z0-9_]+');
Route::get('/hasil/{nama}/unduh', [HasilController::class, 'unduh'])->name('hasil.unduh')->where('nama', '[1-5]_[a-z0-9_]+');

Route::get('/ekspor/{nama}/{format}', EksporController::class)->name('ekspor')
    ->where(['nama' => 'kurikulum|[1-5]_[a-z0-9_]+', 'format' => 'docx|pdf']);

Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
Route::post('/pengaturan/uji/{penyedia}', [PengaturanController::class, 'uji'])->name('pengaturan.uji');

Route::get('/token', TokenController::class)->name('token');

require __DIR__.'/review.php';
