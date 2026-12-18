<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

// Akun admin login dengan username (tabel users tidak punya kolom email). Tidak ada
// registrasi, verifikasi email, atau reset kata sandi mandiri: akun yang lupa kata sandi
// direset oleh super admin lewat Kelola Akun. Ubah kata sandi sendiri ada di
// routes/web.php (admin.password.*).

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
