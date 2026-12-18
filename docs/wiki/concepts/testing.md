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
  - routes/auth.php
  - database/migrations/2026_09_09_000001_add_super_admin_to_users_role_table.php
updated: 2026-12-18
---

# Testing

PHPUnit 11 dengan suite `Unit` dan `Feature`. Perintah: `php artisan test`
(filter: `php artisan test --filter=DomisiliFlowTest`).

## Lingkungan

- `phpunit.xml` memaksa DB **MySQL** `pelayanan_desa_testing` (koneksi dari `.env`), cache/session
  `array`, queue `sync`, `BCRYPT_ROUNDS=4`.
- SQLite in-memory **tidak bisa** dipakai: migrasi 2026_09_09 menjalankan
  `ALTER TABLE ... MODIFY COLUMN` yang khusus MySQL.
- Butuh ekstensi PHP `pdo_mysql` dan database `pelayanan_desa_testing` yang sudah dibuat.

Status 2026-12-18 di mesin dev: PHP 8.5 CLI tanpa `pdo_mysql` → 31 dari 32 test gagal dengan
`could not find driver`. Ini masalah lingkungan, bukan kode.

## Pola test yang ada

| File | Cakupan |
|---|---|
| `DomisiliFlowTest`, `PengantarKtpFlowTest`, `SktmSubmissionTest` | Alur publik per [layanan](../entities/layanan.md) |
| `PengantarKkFlowTest` | Hanya cek halaman `/layanan/pengantar-kk` bisa dibuka (alur submit belum dites) |
| `AdminPengajuanFlowTest` | Proses + terbitkan surat |
| `Auth/*`, `ProfileTest` | Scaffold Breeze |

Pola yang dipakai: `use RefreshDatabase`, buat data langsung dengan `Model::create()` (belum ada
factory selain `UserFactory`), `Storage::fake('public')`, `UploadedFile::fake()`, lalu
`assertDatabaseHas`.

## Masalah yang diketahui

- `SktmSubmissionTest` memakai `Storage::fake('local')`, padahal kode menyimpan ke disk
  `public` → file test bisa tertulis ke `storage/app/public` asli.
- Test scaffold Breeze kemungkinan gagal walau driver tersedia: tidak ada route `register`
  maupun `profile`, dan tabel `users` tidak punya `email`.
- `routes/auth.php` meng-import `RegisteredUserController` yang file-nya tidak ada.

## Aturan untuk perubahan baru

- Setiap perubahan perilaku di alur layanan/status/surat → tambah atau ubah Feature test.
- Untuk bug: tulis test yang gagal dulu, lalu perbaiki.
- Selalu `Storage::fake('public')` untuk test yang mengunggah atau membuat PDF.
