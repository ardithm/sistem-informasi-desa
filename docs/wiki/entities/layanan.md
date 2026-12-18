---
title: Layanan
type: entity
tags: [domain, master-data]
sources:
  - app/Models/Layanan.php
  - database/migrations/2026_08_22_050608_create_layanans_table.php
  - database/seeders/DatabaseSeeder.php
  - app/Http/Controllers/Admin/LayananController.php
  - app/Http/Requests/StoreLayananRequest.php
updated: 2026-12-18 21:40
---

# Layanan

Jenis surat yang bisa diajukan warga. Tabel `layanans` bisa dikelola admin, **tetapi alur
pengajuan dan penerbitan surat di-hardcode per kode**, sehingga menambah baris layanan baru
dari panel admin tidak otomatis membuat alur baru.

## Field (`layanans`)

| Field | Tipe | Catatan |
|---|---|---|
| `kode` | string(20), unique | Dipakai di kode program (lihat tabel di bawah) |
| `nama_layanan` | string(150) | |
| `deskripsi` | text, null | |
| `aktif` | boolean, default true | Layanan nonaktif menolak pengajuan baru (`firstOrFail` → 404) |

## Kode yang dikenal kode program

| Kode | Layanan | Halaman |
|---|---|---|
| `SKD` | Surat Keterangan Domisili | [domisili](../layanan/domisili.md) |
| `SKTP` | Surat Pengantar KTP | [pengantar-ktp](../layanan/pengantar-ktp.md) |
| `SKKK` | Surat Pengantar KK | [pengantar-kk](../layanan/pengantar-kk.md) |
| `SKTM` | Surat Keterangan Tidak Mampu | [sktm](../layanan/sktm.md) |

Keempatnya dibuat oleh `DatabaseSeeder` (`firstOrCreate` per `kode`). Kode yang sama dipakai:

- `PublicController` — cari layanan aktif per alur (`Layanan::where('kode', 'SKD')`, dst.).
- `AdminPengajuanController::terbitkanSurat()` — memetakan kode ke template PDF; kode lain
  melempar exception "Jenis layanan belum memiliki template surat".
- `Layanan::FOLDER_BERKAS` — peta kode → folder berkas (`SKD` → `domisili`, dst.), dipakai
  `Pengajuan::folderBerkas()` untuk revisi dokumen.

**Jangan mengubah `kode` layanan yang sudah ada dari panel admin** — alurnya akan rusak.

## Menambah layanan baru

Butuh perubahan kode di beberapa tempat: route + method di `PublicController`, view di
`resources/views/public/layanan/<nama>/`, tabel detail + model, mapping di `terbitkanSurat()` dan `Layanan::FOLDER_BERKAS`,
template `resources/views/admin/surat/<nama>.blade.php`, seeder, Feature test, dan halaman wiki
di `layanan/`. Pola lengkap: [alur pengajuan publik](../concepts/alur-pengajuan-publik.md).

## Admin

- Hapus vs nonaktifkan: `PATCH admin/layanans/{layanan}/deactivate` untuk menonaktifkan.
  FK `pengajuans.layanan_id` `restrictOnDelete`.
- Validasi: `StoreLayananRequest` / `UpdateLayananRequest`.
