<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Penduduk;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPengajuanStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_selesai_tanpa_method_tidak_terdaftar(): void
    {
        $pengajuan = $this->buatPengajuan('diproses');

        $this->assertFalse(Route::has('admin.pengajuan.selesai'));

        $this->actingAs($this->buatAdmin())
            ->patch("/admin/pengajuan/{$pengajuan->id}/selesai")
            ->assertNotFound();

        $this->assertSame('diproses', $pengajuan->fresh()->status);
    }

    #[DataProvider('statusTerkunci')]
    public function test_verifikasi_dokumen_ditolak_saat_pengajuan_terkunci(string $status): void
    {
        $pengajuan = $this->buatPengajuan($status);
        $dokumen = $pengajuan->dokumens()->first();

        $this->actingAs($this->buatAdmin())
            ->from(route('admin.pengajuan.show', $pengajuan))
            ->patch(route('admin.pengajuan.dokumen.verifikasi', $dokumen), [
                'status_verifikasi' => 'tidak_valid',
                'catatan' => 'Foto buram',
            ])
            ->assertRedirect(route('admin.pengajuan.show', $pengajuan))
            ->assertSessionHas('error');

        $this->assertSame($status, $pengajuan->fresh()->status);
        $this->assertSame('valid', $dokumen->fresh()->status_verifikasi);
        $this->assertNull($dokumen->fresh()->catatan);
    }

    public static function statusTerkunci(): array
    {
        return [
            'diproses' => ['diproses'],
            'selesai' => ['selesai'],
        ];
    }

    #[DataProvider('statusTerbuka')]
    public function test_verifikasi_dokumen_tetap_menghitung_ulang_status_saat_belum_diproses(string $status): void
    {
        $pengajuan = $this->buatPengajuan($status);
        $dokumen = $pengajuan->dokumens()->first();

        $this->actingAs($this->buatAdmin())
            ->patch(route('admin.pengajuan.dokumen.verifikasi', $dokumen), [
                'status_verifikasi' => 'tidak_valid',
                'catatan' => 'Foto buram',
            ])
            ->assertSessionHas('success');

        $this->assertSame('tidak_valid', $dokumen->fresh()->status_verifikasi);
        $this->assertSame('perlu_perbaikan', $pengajuan->fresh()->status);
    }

    public static function statusTerbuka(): array
    {
        return [
            'menunggu' => ['menunggu'],
            'perlu_perbaikan' => ['perlu_perbaikan'],
            'diverifikasi' => ['diverifikasi'],
            'ditolak' => ['ditolak'],
        ];
    }

    public function test_halaman_detail_menyembunyikan_form_verifikasi_saat_terkunci(): void
    {
        $admin = $this->buatAdmin();
        $terkunci = $this->buatPengajuan('diproses');
        $terbuka = $this->buatPengajuan('menunggu', 'SKTP-TEST-002', '3201010101010004');

        $dokumenTerkunci = $terkunci->dokumens()->first();
        $dokumenTerbuka = $terbuka->dokumens()->first();

        $this->actingAs($admin)
            ->get(route('admin.pengajuan.show', $terkunci))
            ->assertOk()
            ->assertDontSee(route('admin.pengajuan.dokumen.verifikasi', $dokumenTerkunci), false)
            ->assertSee('Dokumen terkunci', false);

        $this->actingAs($admin)
            ->get(route('admin.pengajuan.show', $terbuka))
            ->assertOk()
            ->assertSee(route('admin.pengajuan.dokumen.verifikasi', $dokumenTerbuka), false);
    }

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function buatPengajuan(
        string $status,
        string $nomor = 'SKTP-TEST-001',
        string $nik = '3201010101010003'
    ): Pengajuan {
        $layanan = Layanan::firstOrCreate(['kode' => 'SKTP'], [
            'nama_layanan' => 'Surat Pengantar KTP',
            'deskripsi' => 'Test',
            'aktif' => true,
        ]);

        $penduduk = Penduduk::create([
            'nik' => $nik,
            'nama_lengkap' => 'Rudi Hermawan',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1988-02-17',
            'jenis_kelamin' => 'L',
            'status_perkawinan' => 'kawin',
            'pekerjaan' => 'Pegawai',
            'alamat' => 'Jl. Admin No. 3',
            'rt' => '03',
            'rw' => '04',
            'status_penduduk' => 'aktif',
        ]);

        $pengajuan = Pengajuan::create([
            'nomor_pengajuan' => $nomor,
            'penduduk_id' => $penduduk->id,
            'layanan_id' => $layanan->id,
            'no_hp' => '081234567890',
            'status' => $status,
        ]);

        $pengajuan->detailPengantarKtp()->create([
            'keperluan_ktp' => 'perubahan_data',
        ]);

        foreach (['KTP', 'KK'] as $jenis) {
            Dokumen::create([
                'pengajuan_id' => $pengajuan->id,
                'jenis_dokumen' => $jenis,
                'nama_file' => strtolower($jenis).'.jpg',
                'path_file' => 'pengajuan/pengantar-ktp/'.$pengajuan->id.'/'.strtolower($jenis).'.jpg',
                'mime_type' => 'image/jpeg',
                'ukuran_file' => 200,
                'status_verifikasi' => 'valid',
            ]);
        }

        return $pengajuan;
    }
}
