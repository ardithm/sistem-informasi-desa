---
title: User & peran
type: entity
tags: [auth, otorisasi, admin]
sources:
  - app/Models/User.php
  - database/migrations/0001_01_01_000000_create_users_table.php
  - database/migrations/2026_09_09_000001_add_super_admin_to_users_role_table.php
  - app/Http/Middleware/AdminMiddleware.php
  - app/Http/Middleware/SuperAdminMiddleware.php
  - app/Http/Controllers/Admin/AdminUserController.php
  - bootstrap/app.php
  - database/seeders/DatabaseSeeder.php
  - tests/Feature/DatabaseSeederTest.php
  - app/Http/Requests/Auth/LoginRequest.php
  - routes/auth.php
  - database/factories/UserFactory.php
  - app/Http/Controllers/Auth/PasswordController.php
  - app/Http/Requests/Auth/UpdatePasswordRequest.php
  - resources/views/admin/password/edit.blade.php
updated: 2026-12-18 21:50
---

# User & peran

Akun hanya untuk petugas desa. Warga tidak punya akun. Login memakai **username** (bukan
email); tabel `users` tidak punya kolom email.

## Field (`users`)

| Field | Tipe | Catatan |
|---|---|---|
| `name` | string(100) | |
| `username` | string(50), unique | Disimpan lowercase oleh `AdminUserController` |
| `password` | string, cast `hashed` | |
| `role` | enum `super_admin`, `admin`, `petugas` | Enum awal `admin`, `petugas`; `super_admin` ditambah migrasi 2026_09_09 (raw SQL di MySQL/MariaDB, schema builder `->change()` di driver lain) |
| `is_active` | boolean | |

Helper model: `isAdmin()` (admin atau super_admin), `isSuperAdmin()`.

## Otorisasi

| Middleware (alias) | Lokasi | Syarat |
|---|---|---|
| `auth` | Laravel | Sudah login |
| `admin` | `AdminMiddleware` | `role` ∈ {`admin`, `super_admin`}, selain itu 403 |
| `super_admin` | `SuperAdminMiddleware` | `role` = `super_admin` |

Alias didaftarkan di `bootstrap/app.php`. Semua route `/admin/*` memakai `auth` + `admin`;
manajemen user (`/admin/users*`) tambahan `super_admin`. Alias lain di file itu,
`akses.pengajuan`, bukan untuk user login melainkan untuk halaman pengajuan warga (lihat
[alur pengajuan publik](../concepts/alur-pengajuan-publik.md#hak-akses-ke-halaman-pengajuan)).

Catatan:

- Role `petugas` tidak lolos `admin` sehingga tidak bisa masuk panel mana pun.
- `is_active` dicek saat login (`LoginRequest::authenticate()` menyertakan `is_active => true`
  pada kredensial), tetapi **tidak** dicek middleware: user yang dinonaktifkan saat sedang
  login tetap punya sesi aktif sampai logout/kedaluwarsa.
- Login dibatasi rate limit 5 percobaan per `username|ip` (bawaan Breeze). Setelah login diarahkan ke
  `admin.dashboard`.
- **Tidak ada reset kata sandi mandiri.** Fitur "Lupa kata sandi" lama (cukup username + nama
  lengkap) dihapus karena memungkinkan pengambilalihan akun (temuan S6,
  [audit](../analyses/2026-12-18-audit-awal.md)). Halaman login meminta pengguna menghubungi
  Super Administrator.
- **Ubah kata sandi sendiri:** `GET|PUT /admin/kata-sandi` (`admin.password.edit` / `.update`,
  `Auth\PasswordController`, validasi `UpdatePasswordRequest`): wajib kata sandi saat ini, baru
  minimal 8 karakter dan berbeda. Tautan "Ubah Kata Sandi" di sidebar, untuk admin dan super admin.
- Fitur Breeze berbasis email (verifikasi email, reset via token, konfirmasi password, registrasi,
  profil) sudah dihapus karena `users` tidak punya kolom `email`.
- Tidak ada Policy/Gate; otorisasi hanya di level route.

## Manajemen akun (super admin)

`AdminUserController`: hanya akun ber-role `admin` yang bisa diedit; tidak bisa
menonaktifkan/menghapus diri sendiri; super admin terakhir tidak bisa dihapus; user yang
sudah menerbitkan surat tidak bisa dihapus.

Mengatur ulang kata sandi admin yang lupa: super admin lewat Kelola Akun (field password baru,
minimal 6 karakter). Super admin yang lupa kata sandinya sendiri **tidak bisa** dipulihkan lewat UI
(akun `super_admin` tidak bisa diedit dari Kelola Akun); pulihkan lewat `php artisan tinker` di
server.

## Seeder & super admin

`DatabaseSeeder` membuat `admin` / `admin12345` dengan role **`super_admin`** (kredensial dev
saja), sehingga instalasi baru (`migrate --seed`) langsung bisa mengelola user. Seeder memakai
`updateOrCreate`, jadi menjalankannya ulang juga **mereset password** `admin` ke `admin12345`.
Migrasi 2026_09_09 yang mempromosikan username `admin` tetap ada untuk database lama yang
di-seed sebelum perbaikan ini (`8bea41e`, temuan B2 di
[audit](../analyses/2026-12-18-audit-awal.md)).
