---
title: "ADR 0003: Berkas pengajuan di disk privat"
type: decision
tags: [adr, keamanan, storage, dokumen, surat]
sources:
  - config/filesystems.php
  - app/Models/Pengajuan.php
  - app/Http/Controllers/PublicController.php
  - app/Http/Controllers/AdminPengajuanController.php
  - app/Console/Commands/PindahkanBerkasPengajuan.php
  - resources/views/admin/pengajuan/show.blade.php
  - routes/web.php
updated: 2026-12-18 21:50
---

# ADR 0003: Berkas pengajuan di disk privat

- **Status:** diterima
- **Tanggal:** 2026-12-18
- **Memperbaiki:** temuan S3 (dokumen di disk `public`) dan T3 di
  [audit awal](../analyses/2026-12-18-audit-awal.md)

## Konteks

Dokumen identitas warga (KTP, KK, surat pengantar RT/RW) dan PDF surat disimpan di disk `public`.
Setelah `storage:link`, semuanya bisa diunduh lewat `/storage/...` tanpa login:

- Nama file dokumen acak, tetapi tetap terbuka bila path bocor (log, riwayat browser, cache).
- Path PDF surat **bisa ditebak**: `pengajuan/{layanan}/{id}/surat-{layanan}-{id}.pdf`. Ini
  melewati middleware `akses.pengajuan` dari [ADR 0002](0002-akses-pengajuan-publik-berbasis-session.md).

Opsi yang dipertimbangkan:

1. Tetap di `public`, nama file PDF diacak. Menutup tebakan, tetapi file tetap publik.
2. Disk privat + route berotorisasi untuk setiap tampilan berkas. **Dipilih.**
3. URL bertanda tangan (`temporaryUrl`). Tidak didukung driver `local` tanpa kerja tambahan,
   dan tautan tetap bisa dibagikan selama berlaku.

## Keputusan

- Disk baru **`pengajuan`** (`config/filesystems.php`): driver `local`, root `storage/app/private`,
  tanpa `url`. Nama disk dipakai lewat konstanta `Pengajuan::DISK_BERKAS`.
- Folder tetap `pengajuan/{layanan}/{pengajuan_id}/` (helper `Pengajuan::folderBerkas()`,
  peta kode → folder di `Layanan::FOLDER_BERKAS`). Path relatif di DB tidak berubah.
- Berkas hanya keluar lewat controller:
  - Admin: `GET /admin/pengajuan/dokumen/{dokumen}/berkas` (`admin.pengajuan.dokumen.berkas`,
    middleware `auth` + `admin`) dan `admin.pengajuan.surat`.
  - Warga: `status.surat` (middleware `akses.pengajuan`).
  - Semua memakai `$disk->response()` (inline) dengan `X-Content-Type-Options: nosniff`; dokumen
    juga `Cache-Control: private, no-store`.
- Berkas lama dipindahkan dengan `php artisan pengajuan:pindahkan-berkas [--dry-run]`: menyalin
  semua file di `public/pengajuan/` ke disk `pengajuan`, mencocokkan ukuran, lalu menghapus
  salinan publik. Aman dijalankan ulang. Gambar [berita](../entities/berita.md) tetap di `public`.

## Konsekuensi

- **Langkah deploy wajib:** jalankan `php artisan pengajuan:pindahkan-berkas` setelah deploy
  (mesin dev: sudah dijalankan 2026-12-18, 16 berkas dipindahkan, 0 gagal).
  Sebelum itu, pratinjau dokumen lama di admin dan unduh surat lama menghasilkan 404 / "file
  tidak ditemukan".
- Kode baru tidak boleh menyimpan berkas warga ke disk `public` atau memakai `Storage::url()`
  untuk berkas itu. Test memakai `Storage::fake(Pengajuan::DISK_BERKAS)`.
- Backup server harus menyertakan `storage/app/private`.
- Iframe pratinjau di halaman detail admin memuat route admin (same-origin), jadi tetap jalan.
