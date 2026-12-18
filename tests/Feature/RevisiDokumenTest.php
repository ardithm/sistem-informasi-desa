<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Penduduk;
use App\Models\Pengajuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RevisiDokumenTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('layanan')]
    public function test_revisi_disimpan_di_folder_layanan_dan_file_lama_dihapus(string $kode, string $folder): void
    {
        Storage::fake(Pengajuan::DISK_BERKAS);

        [$pengajuan, $dokumen] = $this->buatPengajuanDenganDokumenBermasalah($kode, $folder);
        $pathLama = $dokumen->path_file;

        $this->post(route('status.cek'), ['nomor_pengajuan' => $pengajuan->nomor_pengajuan]);

        $this->post(route('status.revisi.store', [$pengajuan, $dokumen]), [
            'dokumen' => UploadedFile::fake()->create('ktp-baru.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('status'))->assertSessionHas('success');

        $dokumen->refresh();

        $this->assertStringStartsWith("pengajuan/{$folder}/{$pengajuan->id}/", $dokumen->path_file);
        $this->assertNotSame($pathLama, $dokumen->path_file);
        Storage::disk(Pengajuan::DISK_BERKAS)->assertExists($dokumen->path_file);
        Storage::disk(Pengajuan::DISK_BERKAS)->assertMissing($pathLama);

        $this->assertSame('ktp-baru.jpg', $dokumen->nama_file);
        $this->assertSame('menunggu', $dokumen->status_verifikasi);
        $this->assertNull($dokumen->catatan);
        $this->assertSame('menunggu', $pengajuan->fresh()->status);
    }

    public static function layanan(): array
    {
        return [
            'domisili' => ['SKD', 'domisili'],
            'pengantar ktp' => ['SKTP', 'pengantar-ktp'],
            'pengantar kk' => ['SKKK', 'pengantar-kk'],
            'sktm' => ['SKTM', 'sktm'],
        ];
    }

    public function test_revisi_tidak_valid_tidak_menghapus_file_lama(): void
    {
        Storage::fake(Pengajuan::DISK_BERKAS);

        [$pengajuan, $dokumen] = $this->buatPengajuanDenganDokumenBermasalah('SKTM', 'sktm');
        $pathLama = $dokumen->path_file;

        $this->post(route('status.cek'), ['nomor_pengajuan' => $pengajuan->nomor_pengajuan]);

        $this->post(route('status.revisi.store', [$pengajuan, $dokumen]), [
            'dokumen' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors('dokumen');

        $this->assertSame($pathLama, $dokumen->fresh()->path_file);
        Storage::disk(Pengajuan::DISK_BERKAS)->assertExists($pathLama);
        $this->assertSame('perlu_perbaikan', $pengajuan->fresh()->status);
    }

    /**
     * @return array{0: Pengajuan, 1: Dokumen}
     */
    private function buatPengajuanDenganDokumenBermasalah(string $kode, string $folder): array
    {
        $layanan = Layanan::create([
            'kode' => $kode,
            'nama_layanan' => 'Layanan '.$kode,
            'deskripsi' => 'Test',
            'aktif' => true,
        ]);

        $penduduk = Penduduk::create([
            'nik' => '3201010101010009',
            'nama_lengkap' => 'Sari Wulandari',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '1991-05-10',
            'jenis_kelamin' => 'P',
            'status_perkawinan' => 'kawin',
            'pekerjaan' => 'Pedagang',
            'alamat' => 'Jl. Revisi No. 1',
            'rt' => '01',
            'rw' => '01',
            'status_penduduk' => 'aktif',
        ]);

        $pengajuan = Pengajuan::create([
            'nomor_pengajuan' => $kode.'-TEST-0001',
            'penduduk_id' => $penduduk->id,
            'layanan_id' => $layanan->id,
            'no_hp' => '081234567890',
            'status' => 'perlu_perbaikan',
        ]);

        $pathLama = "pengajuan/{$folder}/{$pengajuan->id}/ktp-lama.jpg";
        Storage::disk(Pengajuan::DISK_BERKAS)->put($pathLama, 'isi lama');

        $dokumen = Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'KTP',
            'nama_file' => 'ktp-lama.jpg',
            'path_file' => $pathLama,
            'mime_type' => 'image/jpeg',
            'ukuran_file' => 8,
            'status_verifikasi' => 'tidak_valid',
            'catatan' => 'Foto buram',
        ]);

        return [$pengajuan, $dokumen];
    }
}
