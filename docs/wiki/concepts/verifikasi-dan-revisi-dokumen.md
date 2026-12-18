---
title: Verifikasi & revisi dokumen
type: concept
tags: [alur, dokumen, admin, publik]
sources:
  - app/Http/Controllers/AdminPengajuanController.php
  - app/Http/Controllers/PublicController.php
  - resources/views/public/revisi.blade.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - app/Models/Pengajuan.php
  - resources/views/admin/pengajuan/show.blade.php
updated: 2026-12-18 21:40
---

# Verifikasi & revisi dokumen

Siklus antara admin dan warga untuk memastikan setiap [dokumen](../entities/dokumen.md) layak
sebelum pengajuan diproses.

## Sisi admin

Admin melihat berkas lewat `GET /admin/pengajuan/dokumen/{dokumen}/berkas`
(`AdminPengajuanController::lihatDokumen()`, dari disk privat), lalu
`PATCH /admin/pengajuan/dokumen/{dokumen}/verifikasi` → `AdminPengajuanController::verifikasiDokumen()`.

- Hanya bila `$pengajuan->dokumenBisaDiverifikasi()` (status `menunggu`, `perlu_perbaikan`,
  `diverifikasi`, `ditolak`). Setelah `diproses`/`selesai` dokumen terkunci: request ditolak dengan
  flash `error` dan halaman detail hanya menampilkan keterangan terkunci beserta catatan.
- Input: `status_verifikasi` ∈ {`valid`, `tidak_valid`, `ditolak`}, `catatan` (opsional, ≤1000).
- Setelah dokumen diperbarui, status pengajuan dihitung ulang dari seluruh dokumennya
  (aturan di [status pengajuan](status-pengajuan.md)).
- `tidak_valid` = perlu diperbaiki; `ditolak` = dokumen tidak diterima. Keduanya membuka
  form revisi untuk warga.

## Sisi warga

Dari halaman hasil status (`status.hasil`), dokumen berstatus `tidak_valid`/`ditolak`
menampilkan tautan ke `GET /status-pengajuan/{pengajuan}/revisi/{dokumen}`.

`PublicController::revisiDokumen()`:

1. Pastikan `dokumen.pengajuan_id` = pengajuan di URL (selain itu 404).
2. Pastikan status dokumen `tidak_valid`/`ditolak`.
3. Validasi file (`jpg,jpeg,png,pdf`, ≤2 MB), simpan ke `$pengajuan->folderBerkas()` di disk
   privat `pengajuan` (folder sesuai layanan).
4. Dalam `DB::transaction`: timpa metadata dokumen, reset `status_verifikasi = menunggu`,
   `catatan = null`, set pengajuan `menunggu`. Jika gagal, file baru dihapus.
5. Hapus file lama dari disk.

## Catatan keamanan

Route revisi (GET dan POST) memakai middleware `akses.pengajuan`: hanya session yang sudah membuat
pengajuan itu atau memasukkan nomor pengajuannya di cek status yang boleh mengunggah ulang
(sejak `9382c85`, lihat [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md)).
Cek `dokumen.pengajuan_id` di controller tetap diperlukan agar dokumen pengajuan lain tidak bisa
disisipkan lewat URL.
