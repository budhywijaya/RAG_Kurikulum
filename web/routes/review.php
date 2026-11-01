<?php

use App\Http\Controllers\HasilController;
use Illuminate\Support\Facades\Route;

Route::post('/hasil/{nama}/review', [HasilController::class, 'review'])
    ->name('hasil.review')->where('nama', '[1-5]_[a-z0-9_]+');
Route::get('/hasil/{nama}/perubahan', [HasilController::class, 'perubahan'])
    ->name('hasil.perubahan')->where('nama', '[1-5]_[a-z0-9_]+');
