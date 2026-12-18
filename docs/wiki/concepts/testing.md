---
title: Testing
type: concept
tags: [test, phpunit, dev]
sources:
  - phpunit.xml
  - tests/TestCase.php
  - tests/Feature/DomisiliFlowTest.php
  - tests/Feature/AdminPengajuanFlowTest.php
  - tests/Feature/SktmSubmissionTest.php
  - tests/Feature/PengantarKkFlowTest.php
  - tests/Feature/AksesPengajuanPublikTest.php
  - tests/Feature/AdminPengajuanStatusTest.php
  - tests/Feature/DatabaseSeederTest.php
  - routes/auth.php
  - database/migrations/2026_09_09_000001_add_super_admin_to_users_role_table.php
  - tests/Feature/RevisiDokumenTest.php
  - tests/Feature/BerkasPengajuanPrivatTest.php
  - tests/Feature/Auth/AuthenticationTest.php
  - database/factories/UserFactory.php
  - tests/Feature/Auth/PasswordUpdateTest.php
  - tests/Feature/Auth/LupaKataSandiTest.php
updated: 2026-12-18 21:50
---

# Testing

PHPUnit 11 dengan suite `Unit` dan `Feature`. Perintah: `php artisan test`
(filter: `php artisan test --filter=DomisiliFlowTest`).

## Lingkungan

- `phpunit.xml` memakai DB **MySQL** `pelayanan_desa_testing` (koneksi dari `.env`), cache/session
  `array`, queue `sync`, `BCRYPT_ROUNDS=4`. Butuh ekstensi PHP `pdo_mysql` dan database itu.
- **Alternatif tanpa MySQL:** SQLite in-memory, cukup lewat environment (nilai `<env>` di
  `phpunit.xml` tidak menimpa variabel yang sudah diset):

  ```bash
  DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
  ```

  Ini bisa sejak migrasi 2026_09_09 dibuat portabel (`f06fb5b`): jalur MySQL tetap memakai
  `ALTER TABLE ... MODIFY COLUMN`, driver lain memakai schema builder `->change()`.
- Mesin dev (2026-12-18): PHP 8.5 CLI tanpa `pdo_mysql`, jadi pakai jalur SQLite.

Status 2026-12-18 (SQLite): **70 lulus, 0 gagal**. Tidak ada kegagalan yang dianggap wajar.

## Pola test yang ada

| File | Cakupan |
|---|---|
| `DomisiliFlowTest`, `PengantarKtpFlowTest`, `SktmSubmissionTest` | Alur publik per [layanan](../entities/layanan.md) |
| `PengantarKkFlowTest` | Hanya cek halaman `/layanan/pengantar-kk` bisa dibuka (alur submit dites di `AksesPengajuanPublikTest`) |
| `AksesPengajuanPublikTest` | Keamanan alur publik untuk keempat layanan (data provider): identitas dari session, penolakan tanpa session/penduduk nonaktif, middleware `akses.pengajuan`, rate limit. Lihat [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md) |
| `AdminPengajuanFlowTest` | Proses + terbitkan surat |
| `AdminPengajuanStatusTest` | Kunci verifikasi dokumen setelah `diproses`/`selesai`, hitung ulang status sebelum itu, route `selesai` tidak terdaftar |
| `DatabaseSeederTest` | `migrate --seed` menghasilkan super admin yang bisa membuka `/admin/users`; seed ulang tidak menurunkan role |
| `RevisiDokumenTest` | Revisi disimpan di folder layanan masing-masing, file lama dihapus, validasi gagal tidak mengubah apa pun |
| `BerkasPengajuanPrivatTest` | Unggahan dan PDF surat di disk privat `pengajuan`, route berkas admin (tamu/petugas ditolak, 404), unduh surat warga, perintah `pengajuan:pindahkan-berkas`. Lihat [ADR 0003](../decisions/0003-berkas-pengajuan-di-disk-privat.md) |
| `Auth/AuthenticationTest` | Login username, akun nonaktif ditolak, rate limit 5 percobaan, logout |
| `Auth/PasswordUpdateTest` | Halaman Ubah Kata Sandi (admin + super admin, tautan sidebar), validasi kata sandi lama/baru, tamu ditolak |
| `Auth/LupaKataSandiTest` | Reset mandiri tidak ada lagi: `/forgot-password` 404, tamu tidak bisa mengganti kata sandi admin |
| `ExampleTest` | Beranda bisa dibuka |

Pola yang dipakai: `use RefreshDatabase`, buat data langsung dengan `Model::create()` (belum ada
factory selain `UserFactory` dengan state `superAdmin()`/`nonaktif()`), `Storage::fake(Pengajuan::DISK_BERKAS)`,
`UploadedFile::fake()->create(nama, kb, mime)` (`->image()` butuh ekstensi GD yang tidak ada di mesin dev), lalu
`assertDatabaseHas`. Alur publik yang butuh verifikasi NIK memakai
`withSession(['{sesi}.penduduk_id' => ..., '{sesi}.no_hp' => ...])`.

**Jangan pakai `WithoutMiddleware`**: middleware `ShareErrorsFromSession` ikut mati (view gagal
dengan "Undefined variable $errors") dan middleware keamanan tidak teruji. CSRF sudah otomatis
dilewati saat test.

## Masalah yang diketahui

- Sebelum `032ef23`, `SktmSubmissionTest` memalsukan disk `local` sehingga setiap run menulis
  berkas uji sungguhan ke `storage/app/public/pengajuan/sktm/`.

## Aturan untuk perubahan baru

- Setiap perubahan perilaku di alur layanan/status/surat → tambah atau ubah Feature test.
- Untuk bug: tulis test yang gagal dulu, lalu perbaiki.
- Selalu `Storage::fake(Pengajuan::DISK_BERKAS)` untuk test yang mengunggah atau membuat PDF.
