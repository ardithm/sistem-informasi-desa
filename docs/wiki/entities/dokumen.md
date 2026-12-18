---
title: Dokumen
type: entity
tags: [domain, upload, verifikasi]
sources:
  - app/Models/Dokumen.php
  - database/migrations/2026_08_22_051802_create_dokumens_table.php
  - database/migrations/2026_08_29_095828_rename_staus_verifikasi_to_status_verifikasi_in_dokumens_table.php
  - app/Http/Controllers/PublicController.php
  - app/Http/Controllers/AdminPengajuanController.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - config/filesystems.php
  - app/Models/Pengajuan.php
  - app/Models/Layanan.php
updated: 2026-12-18 21:40
---

# Dokumen

Berkas lampiran yang diunggah warga untuk sebuah [pengajuan](pengajuan.md), diverifikasi satu
per satu oleh admin. Status dokumen menentukan status pengajuan (lihat
[verifikasi & revisi dokumen](../concepts/verifikasi-dan-revisi-dokumen.md)).

## Field (`dokumens`)

| Field | Tipe | Catatan |
|---|---|---|
| `pengajuan_id` | FK, cascade delete | |
| `jenis_dokumen` | string(100) | Nilai yang dipakai: `KTP`, `KK`, `Surat Pengantar RT/RW` |
| `nama_file` | string(255) | Nama asli dari klien |
| `path_file` | string(500) | Path relatif di disk privat `pengajuan` (`Pengajuan::DISK_BERKAS`) |
| `mime_type`, `ukuran_file` | string, unsigned bigint (byte) | |
| `status_verifikasi` | enum `menunggu`, `valid`, `tidak_valid`, `ditolak` | default `menunggu`. Awalnya salah eja `staus_verifikasi`, di-rename migrasi 2026_08_29. |
| `catatan` | text, null | Catatan admin untuk warga |

Admin hanya bisa mengubah `status_verifikasi` selama pengajuan belum `diproses`
(`Pengajuan::dokumenBisaDiverifikasi()`); setelah itu dokumen terkunci.

## Aturan unggah

- Semua alur: `mimes:jpg,jpeg,png,pdf`, `max:2048` (2 MB).
- KTP dan KK wajib; Surat Pengantar RT/RW opsional (keempat layanan).
- Disimpan di disk privat `pengajuan` (`storage/app/private`), folder
  `Pengajuan::folderBerkas()` = `pengajuan/{domisili|pengantar-ktp|pengantar-kk|sktm}/{pengajuan_id}/`,
  dengan nama acak dari `UploadedFile::store()`. Tidak ada URL publik; admin membuka berkas lewat
  `admin.pengajuan.dokumen.berkas` ([ADR 0003](../decisions/0003-berkas-pengajuan-di-disk-privat.md)).
- Unggah ulang (revisi) hanya bisa dari session yang punya akses ke pengajuannya
  ([alur pengajuan publik](../concepts/alur-pengajuan-publik.md#hak-akses-ke-halaman-pengajuan)),
  disimpan di folder layanan yang sama, dan file lama dihapus setelah berhasil.
