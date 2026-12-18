<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batasi percobaan verifikasi NIK dan cek nomor pengajuan agar tidak bisa
        // di-brute force untuk menebak NIK atau nomor pengajuan warga.
        RateLimiter::for('verifikasi-publik', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function () {
                    $pesan = 'Terlalu banyak percobaan. Silakan tunggu 1 menit lalu coba lagi.';

                    return back()
                        ->withInput()
                        ->withErrors(['nik' => $pesan])
                        ->with('error', $pesan);
                });
        });
    }
}
