---
title: Gambaran besar sistem
type: overview
tags: [arsitektur, ringkasan]
sources:
  - README.md
  - routes/web.php
  - bootstrap/app.php
  - composer.json
  - package.json
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - app/Support/AksesPengajuan.php
  - app/Providers/AppServiceProvider.php
  - config/filesystems.php
  - routes/auth.php
updated: 2026-12-18 21:50
---

# Gambaran besar sistem

**Pelayanan Desa** adalah aplikasi Laravel untuk layanan administrasi surat desa. Warga
(tanpa akun) mengajukan surat secara online dengan memverifikasi NIK, mengunggah dokumen,
lalu memantau status memakai nomor pengajuan. Admin desa memverifikasi dokumen, memproses
pengajuan, dan menerbitkan surat resmi dalam bentuk PDF.

## Aktor

| Aktor | Autentikasi | Yang bisa dilakukan |
|---|---|---|
| Warga | Tidak ada akun; identitas lewat NIK + no HP | Lihat info desa & berita, ajukan surat, cek status, unggah ulang dokumen, unduh surat |
| Admin (`admin`) | Login username/password | Kelola penduduk, layanan, berita, pengajuan, laporan |
| Super admin (`super_admin`) | Login | Semua hak admin + kelola akun admin |
| Petugas (`petugas`) | Login | Ada di enum, tetapi **tidak** punya akses ke panel admin saat ini |

Detail peran: [User & peran](entities/user.md).

## Modul

- **Publik** — beranda, profil, sejarah, visi-misi, berita, kontak (`PublicController`).
- **Layanan surat** — empat alur dengan pola sama: [alur pengajuan publik](concepts/alur-pengajuan-publik.md).
  - [Surat Keterangan Domisili (SKD)](layanan/domisili.md)
  - [Surat Pengantar KTP (SKTP)](layanan/pengantar-ktp.md)
  - [Surat Pengantar KK (SKKK)](layanan/pengantar-kk.md)
  - [Surat Keterangan Tidak Mampu (SKTM)](layanan/sktm.md)
- **Status & revisi** — cek status dengan nomor pengajuan, unggah ulang dokumen bermasalah:
  [verifikasi & revisi dokumen](concepts/verifikasi-dan-revisi-dokumen.md).
- **Admin pengajuan** — verifikasi, proses, terbitkan surat (`AdminPengajuanController`):
  [status pengajuan](concepts/status-pengajuan.md), [penerbitan surat](concepts/penerbitan-surat.md).
- **Admin master data** — CRUD [penduduk](entities/penduduk.md), [layanan](entities/layanan.md),
  [berita](entities/berita.md), akun admin, dashboard, laporan (`app/Http/Controllers/Admin/`).

## Stack

- PHP ^8.2, Laravel 11 (struktur ringkas: `bootstrap/app.php`, tanpa `Kernel`).
- Auth: scaffolding Laravel Breeze (Blade), diubah ke login **username**, tanpa registrasi publik
  dan tanpa fitur berbasis email (tabel `users` tidak punya `email`).
- DB: MySQL (ada migrasi raw SQL khusus MySQL). Disk file: `pengajuan` (privat, dokumen warga +
  PDF surat) dan `public` (gambar berita).
- PDF: `barryvdh/laravel-dompdf`.
- Frontend: Blade, Tailwind CSS 3 (+ forms), Alpine.js, Vite 5. Lihat [design system](concepts/design-system.md).
- Test: PHPUnit 11. Lihat [testing](concepts/testing.md).

## Peta kode

| Lokasi | Isi |
|---|---|
| `routes/web.php` | Semua route publik + grup `admin` (middleware `auth`, `admin`; sub-grup `super_admin`) |
| `routes/auth.php` | Login/logout saja (Breeze, tanpa email dan tanpa reset kata sandi mandiri). Ubah kata sandi: `admin.password.*` di `routes/web.php` |
| `app/Http/Controllers/PublicController.php` | ±1.250 baris: halaman publik, 4 alur layanan, status, revisi, unduh surat |
| `app/Http/Controllers/AdminPengajuanController.php` | Daftar/detail pengajuan, verifikasi dokumen, proses, terbitkan surat |
| `app/Http/Controllers/Admin/` | Dashboard, Penduduk, Layanan, Berita, Laporan, AdminUser |
| `app/Http/Requests/` | FormRequest untuk Berita, Layanan, Penduduk (pola validasi yang disarankan) |
| `app/Http/Middleware/` | `AdminMiddleware`, `SuperAdminMiddleware`, `PengajuanAccessMiddleware` (`akses.pengajuan`) |
| `app/Support/` | `AksesPengajuan` — daftar pengajuan yang boleh dibuka session warga |
| `app/Providers/AppServiceProvider.php` | Rate limiter `verifikasi-publik` |
| `app/Models/` | 13 model Eloquent, nama Bahasa Indonesia |
| `resources/views/public/` | Halaman publik + `layanan/{domisili,pengantar-kk,pengantar-ktp,sktm}/` |
| `resources/views/admin/` | Panel admin; `admin/surat/*.blade.php` = template PDF surat |
| `database/seeders/` | Admin default + 4 layanan + data dummy |

## Model data

```mermaid
erDiagram
    PENDUDUK ||--o{ PENGAJUAN : mengajukan
    LAYANAN ||--o{ PENGAJUAN : jenis
    PENGAJUAN ||--o{ DOKUMEN : lampiran
    PENGAJUAN ||--o| SURAT : menghasilkan
    PENGAJUAN ||--o| DETAIL_LAYANAN : "detail_domisili / detail_pengantar_ktp / detail_pengantar_kk / detail_sktm"
    PENGAJUAN ||--o{ RIWAYAT_PENGAJUAN : "(belum dipakai)"
    USER ||--o{ PENGAJUAN : diproses_oleh
    USER ||--o{ SURAT : diterbitkan_oleh
    USER ||--o{ BERITA : menulis
```

Halaman entitas: [pengajuan](entities/pengajuan.md), [penduduk](entities/penduduk.md),
[layanan](entities/layanan.md), [dokumen](entities/dokumen.md), [surat](entities/surat.md),
[user](entities/user.md), [berita](entities/berita.md).

## Kondisi saat ini

Audit awal 2026-12-18 menemukan celah keamanan dan bug pada alur publik. Dua temuan keamanan
tinggi (IDOR dan bypass verifikasi NIK) sudah diperbaiki
([ADR 0002](decisions/0002-akses-pengajuan-publik-berbasis-session.md)); sisanya masih terbuka.
Baca [temuan audit awal](analyses/2026-12-18-audit-awal.md) sebelum mengubah alur layanan atau status.
