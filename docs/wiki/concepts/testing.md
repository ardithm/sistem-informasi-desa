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
updated: 2026-12-18 21:25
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

Status 2026-12-18 (SQLite): 38 lulus, 22 gagal. Semua yang gagal adalah scaffold Breeze dan
`ExampleTest` (lihat di bawah); semua test alur layanan, admin, dan keamanan lulus.

## Pola test yang ada

| File | Cakupan |
|---|---|
| `DomisiliFlowTest`, `PengantarKtpFlowTest`, `SktmSubmissionTest` | Alur publik per [layanan](../entities/layanan.md) |
| `PengantarKkFlowTest` | Hanya cek halaman `/layanan/pengantar-kk` bisa dibuka (alur submit dites di `AksesPengajuanPublikTest`) |
| `AksesPengajuanPublikTest` | Keamanan alur publik untuk keempat layanan (data provider): identitas dari session, penolakan tanpa session/penduduk nonaktif, middleware `akses.pengajuan`, rate limit. Lihat [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md) |
| `AdminPengajuanFlowTest` | Proses + terbitkan surat |
| `AdminPengajuanStatusTest` | Kunci verifikasi dokumen setelah `diproses`/`selesai`, hitung ulang status sebelum itu, route `selesai` tidak terdaftar |
| `DatabaseSeederTest` | `migrate --seed` menghasilkan super admin yang bisa membuka `/admin/users`; seed ulang tidak menurunkan role |
| `Auth/*`, `ProfileTest` | Scaffold Breeze |

Pola yang dipakai: `use RefreshDatabase`, buat data langsung dengan `Model::create()` (belum ada
factory selain `UserFactory`), `Storage::fake('public')`, `UploadedFile::fake()`, lalu
`assertDatabaseHas`. Alur publik yang butuh verifikasi NIK memakai
`withSession(['{sesi}.penduduk_id' => ..., '{sesi}.no_hp' => ...])`.

**Jangan pakai `WithoutMiddleware`**: middleware `ShareErrorsFromSession` ikut mati (view gagal
dengan "Undefined variable $errors") dan middleware keamanan tidak teruji. CSRF sudah otomatis
dilewati saat test.

## Masalah yang diketahui

- `SktmSubmissionTest` memakai `Storage::fake('local')`, padahal kode menyimpan ke disk
  `public` → file test bisa tertulis ke `storage/app/public` asli.
- Test scaffold Breeze gagal: tabel `users` tidak punya `email` (dipakai `UserFactory`), dan tidak
  ada route `register` maupun `profile`. Perlu disesuaikan ke login username atau dihapus.
- `ExampleTest` tidak memakai `RefreshDatabase`, sehingga beranda gagal karena tabel `beritas` tidak ada.

## Aturan untuk perubahan baru

- Setiap perubahan perilaku di alur layanan/status/surat → tambah atau ubah Feature test.
- Untuk bug: tulis test yang gagal dulu, lalu perbaiki.
- Selalu `Storage::fake('public')` untuk test yang mengunggah atau membuat PDF.
