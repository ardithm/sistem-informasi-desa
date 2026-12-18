<?php

namespace App\Http\Middleware;

use App\Models\Pengajuan;
use App\Support\AksesPengajuan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lindungi route publik ber-parameter {pengajuan} dari akses dengan menebak ID (IDOR).
 * Akses diberikan lewat AksesPengajuan::izinkan().
 */
class PengajuanAccessMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $pengajuan = $request->route('pengajuan');
        $id = $pengajuan instanceof Pengajuan
            ? (int) $pengajuan->getKey()
            : (int) $pengajuan;

        if (! AksesPengajuan::diizinkan($id)) {
            return redirect()
                ->route('status')
                ->with(
                    'error',
                    'Silakan masukkan nomor pengajuan Anda untuk melihat detail pengajuan.'
                );
        }

        return $next($request);
    }
}
