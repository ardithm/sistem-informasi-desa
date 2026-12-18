<?php

namespace App\Support;

use App\Models\Pengajuan;

/**
 * Daftar pengajuan yang boleh dibuka oleh session warga saat ini.
 *
 * Warga tidak punya akun, jadi akses ke halaman detail pengajuan (hasil status, unduh surat,
 * revisi dokumen, halaman berhasil) diberikan per session: setelah warga membuat pengajuan
 * atau memasukkan nomor pengajuan yang benar di halaman cek status.
 */
class AksesPengajuan
{
    private const SESSION_KEY = 'akses_pengajuan';

    /** Batas jumlah pengajuan yang diingat per session. */
    private const MAKSIMAL = 20;

    public static function izinkan(Pengajuan $pengajuan): void
    {
        $ids = array_values(array_unique([
            ...self::daftar(),
            (int) $pengajuan->getKey(),
        ]));

        session([self::SESSION_KEY => array_slice($ids, -self::MAKSIMAL)]);
    }

    public static function diizinkan(int $pengajuanId): bool
    {
        return in_array($pengajuanId, self::daftar(), true);
    }

    /**
     * @return list<int>
     */
    private static function daftar(): array
    {
        return array_map('intval', (array) session(self::SESSION_KEY, []));
    }
}
