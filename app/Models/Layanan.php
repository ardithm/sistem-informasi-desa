<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    use HasFactory;

    /**
     * Nama folder berkas per kode layanan: `pengajuan/{folder}/{pengajuan_id}/`.
     * Sama dengan nama template surat di `resources/views/admin/surat/`.
     */
    public const FOLDER_BERKAS = [
        'SKD' => 'domisili',
        'SKTP' => 'pengantar-ktp',
        'SKKK' => 'pengantar-kk',
        'SKTM' => 'sktm',
    ];

    protected $fillable = [
        'kode',
        'nama_layanan',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function pengajuans()
    {
        return $this->hasMany(Pengajuan::class);
    }
}
