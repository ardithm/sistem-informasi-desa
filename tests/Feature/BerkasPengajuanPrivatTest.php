<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Penduduk;
use App\Models\Pengajuan;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dokumen identitas warga (KTP/KK) dan PDF surat disimpan di disk privat `pengajuan`
 * dan hanya bisa dibuka lewat route berotorisasi (audit S3).
 */
class BerkasPengajuanPrivatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake(Pengajuan::DISK_BERKAS);
    }

    public static function layananProvider(): array
    {
        return [
            'domisili' => ['SKD', 'domisili', 'domisili', [
                'alamat_domisili' => 'Jl. Merdeka No. 10',
                'keperluan' => 'Administrasi kerja',
            ]],
            'pengantar ktp' => ['SKTP', 'pengantar-ktp', 'pengantar_ktp', [
                'keperluan_ktp' => 'hilang',
            ]],
            'pengantar kk' => ['SKKK', 'pengantar-kk', 'pengantar_kk', [
                'nomor_kk' => '3201010101010099',
                'keperluan' => 'Perubahan data KK',
            ]],
            'sktm' => ['SKTM', 'sktm', 'sktm', [
                'jumlah_anggota_keluarga' => 4,
                'penghasilan_per_bulan' => 1500000,
                'keperluan' => 'Keringanan biaya sekolah',
            ]],
        ];
    }

    #[DataProvider('layananProvider')]
    public function test_unggahan_warga_disimpan_di_disk_privat(
        string $kode,
        string $slug,
        string $sesi,
        array $field,
    ): void {
        $layanan = $this->buatLayanan($kode);
        $penduduk = $this->buatPenduduk();

        $this->withSession([
            "{$sesi}.penduduk_id" => $penduduk->id,
            "{$sesi}.layanan_id" => $layanan->id,
            "{$sesi}.no_hp" => '081234567890',
        ])->post("/layanan/{$slug}/store", $field + [
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 100, 'image/jpeg'),
            'kk' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::sole();
        $this->assertCount(2, $pengajuan->dokumens);

        foreach ($pengajuan->dokumens as $dokumen) {
            $this->assertStringStartsWith($pengajuan->folderBerkas().'/', $dokumen->path_file);
            Storage::disk(Pengajuan::DISK_BERKAS)->assertExists($dokumen->path_file);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_bisa_membuka_dokumen_lewat_route_berotorisasi(): void
    {
        $dokumen = $this->buatDokumen();

        $response = $this->actingAs($this->buatUser('admin'))
            ->get(route('admin.pengajuan.dokumen.berkas', $dokumen));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame('isi ktp', $response->streamedContent());
    }

    public function test_tamu_tidak_bisa_membuka_dokumen(): void
    {
        $dokumen = $this->buatDokumen();

        $this->get(route('admin.pengajuan.dokumen.berkas', $dokumen))
            ->assertRedirect(route('login'));
    }

    public function test_petugas_tidak_bisa_membuka_dokumen(): void
    {
        $dokumen = $this->buatDokumen();

        $this->actingAs($this->buatUser('petugas'))
            ->get(route('admin.pengajuan.dokumen.berkas', $dokumen))
            ->assertForbidden();
    }

    public function test_dokumen_yang_tidak_ada_di_disk_menghasilkan_404(): void
    {
        $dokumen = $this->buatDokumen();
        Storage::disk(Pengajuan::DISK_BERKAS)->delete($dokumen->path_file);

        $this->actingAs($this->buatUser('admin'))
            ->get(route('admin.pengajuan.dokumen.berkas', $dokumen))
            ->assertNotFound();
    }

    public function test_halaman_detail_admin_tidak_memakai_url_storage_publik(): void
    {
        $dokumen = $this->buatDokumen();

        $this->actingAs($this->buatUser('admin'))
            ->get(route('admin.pengajuan.show', $dokumen->pengajuan_id))
            ->assertOk()
            ->assertSee(route('admin.pengajuan.dokumen.berkas', $dokumen), false)
            ->assertDontSee('/storage/'.$dokumen->path_file, false);
    }

    public function test_surat_diterbitkan_ke_disk_privat_dan_bisa_dibuka_admin(): void
    {
        $admin = $this->buatUser('admin');
        $dokumen = $this->buatDokumen(status: 'diproses', statusDokumen: 'valid');
        $pengajuan = $dokumen->pengajuan;

        $this->actingAs($admin)
            ->patch(route('admin.pengajuan.terbitkan-surat', $pengajuan))
            ->assertSessionHas('success');

        $surat = Surat::sole();
        $this->assertStringStartsWith($pengajuan->folderBerkas().'/', $surat->file_pdf);
        Storage::disk(Pengajuan::DISK_BERKAS)->assertExists($surat->file_pdf);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $response = $this->actingAs($admin)->get(route('admin.pengajuan.surat', $pengajuan));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_warga_dengan_akses_bisa_mengunduh_surat_dari_disk_privat(): void
    {
        $dokumen = $this->buatDokumen(status: 'selesai', statusDokumen: 'valid');
        $pengajuan = $dokumen->pengajuan;
        $path = $pengajuan->folderBerkas().'/surat-pengantar-ktp-'.$pengajuan->id.'.pdf';
        Storage::disk(Pengajuan::DISK_BERKAS)->put($path, '%PDF-1.4 surat');

        Surat::create([
            'pengajuan_id' => $pengajuan->id,
            'nomor_surat' => '470/'.$pengajuan->id.'/SKTP/2026',
            'tanggal_terbit' => now(),
            'file_pdf' => $path,
            'diterbitkan_oleh' => $this->buatUser('admin')->id,
        ]);

        $this->get(route('status.surat', $pengajuan))
            ->assertRedirect(route('status'));

        $this->post(route('status.cek'), ['nomor_pengajuan' => $pengajuan->nomor_pengajuan]);

        $response = $this->get(route('status.surat', $pengajuan));
        $response->assertOk();
        $this->assertSame('%PDF-1.4 surat', $response->streamedContent());
    }

    public function test_perintah_memindahkan_berkas_lama_dari_disk_public(): void
    {
        $publik = Storage::disk('public');
        $privat = Storage::disk(Pengajuan::DISK_BERKAS);

        $publik->put('pengajuan/sktm/1/ktp.jpg', 'ktp');
        $publik->put('pengajuan/domisili/2/surat-domisili-2.pdf', 'pdf');
        $publik->put('berita/foto.jpg', 'berita');

        $this->artisan('pengajuan:pindahkan-berkas', ['--dry-run' => true])
            ->expectsOutputToContain('2 berkas')
            ->assertSuccessful();

        $publik->assertExists('pengajuan/sktm/1/ktp.jpg');
        $privat->assertMissing('pengajuan/sktm/1/ktp.jpg');

        $this->artisan('pengajuan:pindahkan-berkas')->assertSuccessful();

        $this->assertSame('ktp', $privat->get('pengajuan/sktm/1/ktp.jpg'));
        $this->assertSame('pdf', $privat->get('pengajuan/domisili/2/surat-domisili-2.pdf'));
        $publik->assertMissing('pengajuan/sktm/1/ktp.jpg');
        $publik->assertMissing('pengajuan/domisili/2/surat-domisili-2.pdf');
        $publik->assertExists('berita/foto.jpg');

        // Aman dijalankan ulang.
        $this->artisan('pengajuan:pindahkan-berkas')->assertSuccessful();
        $this->assertSame('ktp', $privat->get('pengajuan/sktm/1/ktp.jpg'));
    }

    private function buatLayanan(string $kode = 'SKTP'): Layanan
    {
        return Layanan::firstOrCreate(['kode' => $kode], [
            'nama_layanan' => 'Layanan '.$kode,
            'deskripsi' => 'Test',
            'aktif' => true,
        ]);
    }

    private function buatPenduduk(): Penduduk
    {
        return Penduduk::create([
            'nik' => '3201010101010007',
            'nama_lengkap' => 'Dewi Anggraini',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '1993-04-12',
            'jenis_kelamin' => 'P',
            'status_perkawinan' => 'kawin',
            'pekerjaan' => 'Guru',
            'alamat' => 'Jl. Privat No. 7',
            'rt' => '02',
            'rw' => '03',
            'status_penduduk' => 'aktif',
        ]);
    }

    private function buatDokumen(string $status = 'menunggu', string $statusDokumen = 'menunggu'): Dokumen
    {
        $pengajuan = Pengajuan::create([
            'nomor_pengajuan' => 'SKTP-TEST-0001',
            'penduduk_id' => $this->buatPenduduk()->id,
            'layanan_id' => $this->buatLayanan()->id,
            'no_hp' => '081234567890',
            'status' => $status,
        ]);

        $pengajuan->detailPengantarKtp()->create(['keperluan_ktp' => 'hilang']);

        $path = $pengajuan->folderBerkas().'/ktp.jpg';
        Storage::disk(Pengajuan::DISK_BERKAS)->put($path, 'isi ktp');

        return Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'KTP',
            'nama_file' => 'ktp.jpg',
            'path_file' => $path,
            'mime_type' => 'image/jpeg',
            'ukuran_file' => 7,
            'status_verifikasi' => $statusDokumen,
        ]);
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
