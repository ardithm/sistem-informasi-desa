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

/**
 * Keamanan alur publik:
 * - identitas pemohon hanya dari session verifikasi NIK, bukan dari input form;
 * - halaman pengajuan (hasil, surat, revisi, berhasil) hanya untuk session yang diberi akses.
 */
class AksesPengajuanPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Pengajuan::DISK_BERKAS);
    }

    /**
     * @return array<string, array{string, string, string, array<string, mixed>}>
     */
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
    public function test_store_memakai_penduduk_dari_session_bukan_dari_form(
        string $kode,
        string $slug,
        string $sesi,
        array $field,
    ): void {
        $layanan = $this->buatLayanan($kode);
        $pemohon = $this->buatPenduduk('3201010101010001');
        $korban = $this->buatPenduduk('3201010101010002');

        $response = $this->withSession([
            "{$sesi}.penduduk_id" => $pemohon->id,
            "{$sesi}.layanan_id" => $layanan->id,
            "{$sesi}.no_hp" => '081234567890',
        ])->post("/layanan/{$slug}/store", $field + $this->berkasWajib() + [
            'nik' => $korban->nik,
            'penduduk_id' => $korban->id,
            'no_hp' => '089999999999',
        ]);

        $response->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::sole();
        $this->assertSame($pemohon->id, $pengajuan->penduduk_id);
        $this->assertSame('081234567890', $pengajuan->no_hp);
        $response->assertRedirect(route("layanan.{$slug}.berhasil", $pengajuan));
        $this->assertNull(session($sesi), 'Session verifikasi harus dibersihkan setelah pengajuan dibuat.');
    }

    #[DataProvider('layananProvider')]
    public function test_store_tanpa_session_verifikasi_ditolak(
        string $kode,
        string $slug,
        string $sesi,
        array $field,
    ): void {
        $this->buatLayanan($kode);
        $penduduk = $this->buatPenduduk('3201010101010001');

        $response = $this->post("/layanan/{$slug}/store", $field + $this->berkasWajib() + [
            'nik' => $penduduk->nik,
            'penduduk_id' => $penduduk->id,
            'no_hp' => '081234567890',
        ]);

        $response->assertRedirect(route("layanan.{$slug}"));
        $response->assertSessionHasErrors('nik');
        $this->assertSame(0, Pengajuan::count());
    }

    #[DataProvider('layananProvider')]
    public function test_store_menolak_penduduk_tidak_aktif(
        string $kode,
        string $slug,
        string $sesi,
        array $field,
    ): void {
        $layanan = $this->buatLayanan($kode);
        $penduduk = $this->buatPenduduk('3201010101010001', 'tidak_aktif');

        $response = $this->withSession([
            "{$sesi}.penduduk_id" => $penduduk->id,
            "{$sesi}.layanan_id" => $layanan->id,
            "{$sesi}.no_hp" => '081234567890',
        ])->post("/layanan/{$slug}/store", $field + $this->berkasWajib());

        $response->assertRedirect(route("layanan.{$slug}"));
        $this->assertSame(0, Pengajuan::count());
    }

    public function test_halaman_pengajuan_tanpa_akses_dialihkan_ke_cek_status(): void
    {
        $pengajuan = $this->buatPengajuan();
        $dokumen = $pengajuan->dokumens()->first();

        $urls = [
            route('status.hasil', $pengajuan),
            route('status.surat', $pengajuan),
            route('status.revisi', [$pengajuan, $dokumen]),
            route('layanan.domisili.berhasil', $pengajuan),
            route('layanan.pengantar-ktp.berhasil', $pengajuan),
            route('layanan.pengantar-kk.berhasil', $pengajuan),
            route('layanan.sktm.berhasil', $pengajuan),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('status'));
        }
    }

    public function test_revisi_dokumen_tanpa_akses_tidak_mengubah_dokumen(): void
    {
        $pengajuan = $this->buatPengajuan();
        $dokumen = $pengajuan->dokumens()->first();

        $this->post(route('status.revisi.store', [$pengajuan, $dokumen]), [
            'dokumen' => UploadedFile::fake()->create('ktp-baru.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('status'));

        $dokumen->refresh();
        $this->assertSame('tidak_valid', $dokumen->status_verifikasi);
        $this->assertSame('ktp.jpg', $dokumen->nama_file);
    }

    public function test_cek_status_dengan_nomor_pengajuan_memberi_akses(): void
    {
        $pengajuan = $this->buatPengajuan();

        $this->post(route('status.cek'), ['nomor_pengajuan' => $pengajuan->nomor_pengajuan])
            ->assertRedirect(route('status.hasil', $pengajuan));

        $this->get(route('status.hasil', $pengajuan))
            ->assertOk()
            ->assertSee($pengajuan->nomor_pengajuan);

        $dokumen = $pengajuan->dokumens()->first();
        $this->get(route('status.revisi', [$pengajuan, $dokumen]))->assertOk();
    }

    public function test_akses_satu_pengajuan_tidak_membuka_pengajuan_lain(): void
    {
        $milikSendiri = $this->buatPengajuan('SKD-TEST-0001');
        $milikOrangLain = $this->buatPengajuan('SKD-TEST-0002');

        $this->post(route('status.cek'), ['nomor_pengajuan' => $milikSendiri->nomor_pengajuan]);

        $this->get(route('status.hasil', $milikSendiri))->assertOk();
        $this->get(route('status.hasil', $milikOrangLain))->assertRedirect(route('status'));
    }

    public function test_cek_status_dibatasi_rate_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('status.cek'), ['nomor_pengajuan' => "TEBAK-{$i}"])
                ->assertSessionHas('error', 'Nomor pengajuan tidak ditemukan.');
        }

        $this->post(route('status.cek'), ['nomor_pengajuan' => 'TEBAK-10'])
            ->assertSessionHas('error', 'Terlalu banyak percobaan. Silakan tunggu 1 menit lalu coba lagi.');
    }

    public function test_pemohon_bisa_membuka_halaman_berhasil_setelah_mengajukan(): void
    {
        $layanan = $this->buatLayanan('SKD');
        $penduduk = $this->buatPenduduk('3201010101010001');

        $response = $this->withSession([
            'domisili.penduduk_id' => $penduduk->id,
            'domisili.layanan_id' => $layanan->id,
            'domisili.no_hp' => '081234567890',
        ])->post('/layanan/domisili/store', [
            'alamat_domisili' => 'Jl. Merdeka No. 10',
            'keperluan' => 'Administrasi kerja',
        ] + $this->berkasWajib());

        $pengajuan = Pengajuan::sole();
        $response->assertRedirect(route('layanan.domisili.berhasil', $pengajuan));

        $this->get(route('layanan.domisili.berhasil', $pengajuan))
            ->assertOk()
            ->assertSee($pengajuan->nomor_pengajuan);
        $this->get(route('status.hasil', $pengajuan))->assertOk();
    }

    /**
     * @return array<string, UploadedFile>
     */
    private function berkasWajib(): array
    {
        return [
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 100, 'image/jpeg'),
            'kk' => UploadedFile::fake()->create('kk.jpg', 100, 'image/jpeg'),
        ];
    }

    private function buatLayanan(string $kode): Layanan
    {
        return Layanan::create([
            'kode' => $kode,
            'nama_layanan' => "Layanan {$kode}",
            'deskripsi' => 'Test',
            'aktif' => true,
        ]);
    }

    private function buatPenduduk(string $nik, string $status = 'aktif'): Penduduk
    {
        return Penduduk::create([
            'nik' => $nik,
            'nama_lengkap' => "Warga {$nik}",
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1990-01-15',
            'jenis_kelamin' => 'L',
            'status_perkawinan' => 'kawin',
            'pekerjaan' => 'Karyawan',
            'alamat' => 'Jl. Contoh No. 1',
            'rt' => '01',
            'rw' => '02',
            'status_penduduk' => $status,
        ]);
    }

    private function buatPengajuan(string $nomor = 'SKD-TEST-0001'): Pengajuan
    {
        $layanan = Layanan::firstWhere('kode', 'SKD') ?? $this->buatLayanan('SKD');
        $penduduk = $this->buatPenduduk(str_pad((string) (Penduduk::count() + 1), 16, '3', STR_PAD_LEFT));

        $pengajuan = Pengajuan::create([
            'nomor_pengajuan' => $nomor,
            'penduduk_id' => $penduduk->id,
            'layanan_id' => $layanan->id,
            'no_hp' => '081234567890',
            'status' => 'perlu_perbaikan',
        ]);

        $pengajuan->detailDomisili()->create([
            'alamat_domisili' => 'Jl. Merdeka No. 10',
            'keperluan' => 'Administrasi kerja',
        ]);

        Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'KTP',
            'nama_file' => 'ktp.jpg',
            'path_file' => "pengajuan/domisili/{$pengajuan->id}/ktp.jpg",
            'mime_type' => 'image/jpeg',
            'ukuran_file' => 100,
            'status_verifikasi' => 'tidak_valid',
        ]);

        return $pengajuan;
    }
}
