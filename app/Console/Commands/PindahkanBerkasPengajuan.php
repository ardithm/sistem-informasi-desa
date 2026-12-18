<?php

namespace App\Console\Commands;

use App\Models\Pengajuan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Memindahkan berkas pengajuan lama (dokumen warga + PDF surat) dari disk `public`
 * ke disk privat `pengajuan`. Path relatif tidak berubah, jadi data di database tetap
 * valid. Aman dijalankan ulang.
 */
class PindahkanBerkasPengajuan extends Command
{
    protected $signature = 'pengajuan:pindahkan-berkas
        {--dry-run : Hanya hitung berkas yang akan dipindahkan}';

    protected $description = 'Pindahkan dokumen warga dan PDF surat dari disk public ke disk privat pengajuan';

    public function handle(): int
    {
        $publik = Storage::disk('public');
        $privat = Storage::disk(Pengajuan::DISK_BERKAS);
        $berkas = $publik->allFiles('pengajuan');

        if ($this->option('dry-run')) {
            $this->info(count($berkas).' berkas akan dipindahkan dari disk public ke disk '.Pengajuan::DISK_BERKAS.'.');

            return self::SUCCESS;
        }

        $dipindahkan = 0;
        $gagal = 0;

        foreach ($berkas as $path) {
            if (! $privat->exists($path) && ! $this->salin($path)) {
                $this->error("Gagal menyalin {$path}.");
                $gagal++;

                continue;
            }

            if ($privat->size($path) !== $publik->size($path)) {
                $this->error("Ukuran {$path} di disk tujuan berbeda; berkas di disk public tidak dihapus.");
                $gagal++;

                continue;
            }

            $publik->delete($path);
            $dipindahkan++;
        }

        if ($gagal === 0 && $publik->directoryExists('pengajuan')) {
            $publik->deleteDirectory('pengajuan');
        }

        $this->info("{$dipindahkan} berkas dipindahkan, {$gagal} gagal.");

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function salin(string $path): bool
    {
        $stream = Storage::disk('public')->readStream($path);

        if (! is_resource($stream)) {
            return false;
        }

        try {
            return Storage::disk(Pengajuan::DISK_BERKAS)->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
