---
title: Temuan audit awal (bootstrap wiki)
type: analysis
tags: [audit, keamanan, bug, tech-debt]
sources:
  - app/Http/Controllers/PublicController.php
  - app/Http/Controllers/AdminPengajuanController.php
  - routes/web.php
  - routes/auth.php
  - database/seeders/DatabaseSeeder.php
  - database/migrations/2026_09_09_000001_add_super_admin_to_users_role_table.php
  - tests/Feature/SktmSubmissionTest.php
  - phpunit.xml
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - app/Models/Pengajuan.php
  - config/filesystems.php
  - app/Http/Controllers/Auth/PasswordController.php
updated: 2026-12-18 21:50
---

# Temuan audit awal

Ditemukan saat membaca codebase untuk menyusun wiki (2026-12-18). Saat memperbaiki satu temuan, ubah statusnya di sini menjadi
`selesai (YYYY-MM-DD, commit)` dan jalankan `/wiki-sync`.

Severity: **Tinggi** = data warga bocor/dimanipulasi; **Sedang** = alur rusak atau data salah;
**Rendah** = kerapian/tech debt.

## Keamanan

| # | Severity | Temuan | Lokasi | Status |
|---|---|---|---|---|
| S1 | Tinggi | **IDOR di route status publik.** `status.hasil`, `status.surat`, `status.revisi*`, dan `layanan.*.berhasil` menerima ID pengajuan numerik tanpa cek kepemilikan. Siapa pun bisa menebak ID untuk melihat nama/status, mengunduh PDF surat (berisi data pribadi), atau mengganti dokumen orang lain. | `PublicController::hasilStatus`, `lihatSurat`, `formRevisiDokumen`, `revisiDokumen`, `*Berhasil` | selesai (2026-12-18, `9382c85`): middleware `akses.pengajuan` + rate limit, lihat [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md) |
| S2 | Tinggi | **Bypass verifikasi NIK.** `store*` memakai `penduduk_id` dari hidden input, tidak dicocokkan dengan session hasil verifikasi. Pengajuan bisa dibuat atas nama penduduk mana pun (termasuk `tidak_aktif`, kecuali domisili). | `PublicController::storePengantarKtp`, `storePengantarKk`, `storeSktm`, `storeDomisili` | selesai (2026-12-18, `9382c85`): identitas dari session, penduduk wajib aktif, session dihapus setelah sukses |
| S3 | Sedang | Dokumen identitas (KTP/KK) disimpan di disk `public` → bisa diakses lewat `/storage/...` bila path bocor. Nama file acak mengurangi risiko, tetapi dokumen sensitif sebaiknya di disk privat dan dilayani lewat route berotorisasi. | `store*`, `revisiDokumen` | selesai (2026-12-18, `032ef23`): disk privat `pengajuan` + route berotorisasi, perintah `pengajuan:pindahkan-berkas`; ternyata path PDF surat bisa ditebak sehingga dampaknya lebih tinggi. Lihat [ADR 0003](../decisions/0003-berkas-pengajuan-di-disk-privat.md) |
| S4 | Rendah | Pesan exception mentah ditampilkan ke admin saat penerbitan surat gagal. | `AdminPengajuanController::terbitkanSurat` | terbuka |
| S5 | Rendah | Kredensial seeder `admin` / `admin12345` — pastikan tidak dipakai di produksi. Seeder memakai `updateOrCreate`, jadi `db:seed` di produksi mereset password admin ke nilai itu. | `DatabaseSeeder` | terbuka |
| S6 | Tinggi | **Pengambilalihan akun lewat "Lupa kata sandi".** Tamu cukup mengisi username + nama lengkap akun, lalu kata sandi langsung diganti tanpa email/token/rate limit. Akun bawaan `admin` bernama "Administrator Desa", dan nama admin lain sering diketahui warga. Ditemukan 2026-12-18 saat merapikan auth (T2). Opsi: hapus fitur (reset oleh super admin lewat manajemen user), atau tambah faktor rahasia + rate limit. | `PasswordResetLinkController::store`, `routes/auth.php` | selesai (2026-12-18, `5edf043`): fitur dihapus atas keputusan pemilik; reset oleh super admin, halaman baru Ubah Kata Sandi untuk akun sendiri |

S1/S2 diperbaiki dengan akses per session; alasan dan alternatif di
[ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md). Sisa risiko: akses status
tetap cukup dengan nomor pengajuan (desain lama), kini dibatasi 10 percobaan/menit per IP.

## Bug / alur

| # | Severity | Temuan | Lokasi | Status |
|---|---|---|---|---|
| B1 | Sedang | Route `admin.pengajuan.selesai` mengarah ke method `selesai()` yang tidak ada → 500. | `routes/web.php` | selesai (2026-12-18, `2f368d0`): route dihapus; `selesai` hanya lewat `terbitkanSurat()` |
| B2 | Sedang | Instalasi baru tidak punya super admin: migrasi promosi `admin` → `super_admin` jalan sebelum seeder, seeder membuat role `admin`. Manajemen user tidak bisa diakses. | `DatabaseSeeder`, migrasi 2026_09_09 | selesai (2026-12-18, `8bea41e`): seeder membuat `admin` sebagai `super_admin` dan tidak lagi menurunkannya saat di-seed ulang |
| B3 | Sedang | `verifikasiDokumen()` tidak mengecek status pengajuan; bisa memundurkan pengajuan `diproses`/`selesai`. | `AdminPengajuanController::verifikasiDokumen` | selesai (2026-12-18, `2f368d0`): dokumen terkunci setelah `diproses` (`Pengajuan::dokumenBisaDiverifikasi()`), form disembunyikan |
| B4 | Rendah | Revisi dokumen selalu disimpan ke `pengajuan/domisili/{id}/` apa pun layanannya; file lama tidak dihapus. | `PublicController::revisiDokumen` | selesai (2026-12-18, `fb463a8`): folder dari `Pengajuan::folderBerkas()`, update dalam transaksi, file lama dihapus |
| B5 | Rendah | PDF yang sudah ditulis ke disk tidak terhapus bila transaksi penerbitan gagal. | `AdminPengajuanController::terbitkanSurat` | terbuka |
| B6 | Rendah | `riwayat_pengajuans` dan `anggota_pengajuan` tidak pernah diisi. | lihat [pengajuan](../entities/pengajuan.md) | terbuka |
| B7 | Rendah | Template surat masih berisi placeholder `[NAMA DESA]` dkk. | `resources/views/admin/surat/` | terbuka |

## Lingkungan & tooling

| # | Severity | Temuan | Status |
|---|---|---|---|
| T1 | Sedang | Test butuh MySQL + `pdo_mysql`; di mesin dev saat ini 31/32 test gagal `could not find driver`. | sebagian (2026-12-18, `f06fb5b`): migrasi role kini portabel, test bisa jalan dengan SQLite in-memory (lihat [testing](../concepts/testing.md)); `phpunit.xml` tetap MySQL |
| T2 | Rendah | Test scaffold Breeze (register, profile, email) tidak cocok dengan app; `routes/auth.php` meng-import controller yang tidak ada. | selesai (2026-12-18, `b7045d2`): `UserFactory` ikut skema, test auth ditulis ulang untuk username, fitur/test Breeze berbasis email dihapus; seluruh suite lulus |
| T3 | Rendah | `SktmSubmissionTest` memalsukan disk `local`, bukan `public`. | selesai (2026-12-18, `032ef23`): semua test memalsukan `Pengajuan::DISK_BERKAS` |
| T4 | Rendah | ±30 file belum sesuai Laravel Pint. | selesai (2026-12-18, `08a38de`) |
| T5 | Rendah | Tidak ada `.env.example` di repo awal (ditambahkan saat bootstrap wiki). | selesai (2026-12-18) |

## Tech debt

- Empat alur layanan disalin-tempel di `PublicController` (±1.250 baris). Kandidat: service class
  per layanan + FormRequest, atau satu controller generik berbasis konfigurasi layanan.
- Nilai status di-hardcode di banyak tempat; kandidat PHP backed enum `StatusPengajuan`.
- Kode layanan (`SKD`, dst.) di-hardcode; kandidat enum atau konstanta di model `Layanan`.

Terkait: [alur pengajuan publik](../concepts/alur-pengajuan-publik.md),
[status pengajuan](../concepts/status-pengajuan.md), [testing](../concepts/testing.md).
