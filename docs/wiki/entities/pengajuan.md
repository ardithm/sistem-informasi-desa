---
title: Pengajuan
type: entity
tags: [domain, pengajuan, inti]
sources:
  - app/Models/Pengajuan.php
  - app/Models/RiwayatPengajuan.php
  - app/Models/AnggotaPengajuan.php
  - database/migrations/2026_08_22_050929_create_pengajuans_table.php
  - database/migrations/2026_08_22_053218_create_riwayat_pengajuans_table.php
  - database/migrations/2026_08_22_052818_create_anggota_pengajuan_table.php
  - database/migrations/2026_08_29_095809_rename_nomor_pengjuan_to_nomor_pengajuan_in_pengajuans_table.php
  - app/Http/Controllers/PublicController.php
updated: 2026-12-18 21:40
---

# Pengajuan

Entitas inti: satu permohonan surat dari satu [penduduk](penduduk.md) untuk satu
[layanan](layanan.md). Semua alur publik dan admin berputar di sekitar tabel `pengajuans`.
Konteks sistem: [gambaran besar](../overview.md).

## Field (`pengajuans`)

| Field | Tipe | Catatan |
|---|---|---|
| `nomor_pengajuan` | string(30), unique | Dipakai warga untuk cek status. Format di bawah. Awalnya salah eja `nomor_pengjuan`, di-rename oleh migrasi 2026_08_29. |
| `penduduk_id` | FK `penduduks`, restrict on delete | |
| `layanan_id` | FK `layanans`, restrict on delete | |
| `no_hp` | string(20) | Diisi warga saat verifikasi NIK |
| `status` | enum | `menunggu`, `diverifikasi`, `perlu_perbaikan`, `diproses`, `selesai`, `ditolak` (default `menunggu`). Transisi: [status pengajuan](../concepts/status-pengajuan.md). Konstanta `STATUS_DOKUMEN_BISA_DIVERIFIKASI` + helper `dokumenBisaDiverifikasi()` menentukan kapan dokumen masih bisa diubah admin |
| `catatan_admin` | text, null | Belum diisi oleh alur mana pun |
| `diproses_oleh` | FK `users`, null on delete | Diisi saat `proses` |
| `tanggal_diproses`, `tanggal_selesai` | datetime, null | Diisi saat `proses` / `terbitkanSurat` |

Berkas pengajuan (dokumen + PDF surat) ada di disk privat `Pengajuan::DISK_BERKAS` (`pengajuan`),
folder `folderBerkas()` = `pengajuan/{folder-layanan}/{id}` ([ADR 0003](../decisions/0003-berkas-pengajuan-di-disk-privat.md)).

## Nomor pengajuan

Format: `{KODE}-{YmdHis}-{4 huruf/angka acak uppercase}`, contoh `SKD-20261218093000-A1B2`.
`KODE` = [kode layanan](layanan.md) (`SKD`, `SKTP`, `SKKK`, `SKTM`). Dibuat di masing-masing
method `store*` pada `PublicController` (logika diduplikasi empat kali).

Nomor pengajuan juga berfungsi sebagai **kunci akses warga**: memasukkannya di `/status-pengajuan`
memberi session hak membuka halaman hasil, revisi, dan unduh surat pengajuan itu
([ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md)). Perlakukan sebagai
rahasia milik pemohon; jangan tampilkan di halaman publik lain.

## Relasi

- `penduduk()`, `layanan()`, `diprosesOleh()` — belongsTo.
- `dokumens()` — hasMany [Dokumen](dokumen.md).
- `surat()` — hasOne [Surat](surat.md).
- Detail per layanan (hasOne, `pengajuan_id` unique, cascade delete):
  `detailDomisili()`, `detailPengantarKtp()`, `detailPengantarKk()`, `detailSktm()`.
  Field masing-masing ada di halaman [layanan](../layanan/domisili.md) terkait.
- `anggotaPengajuan()` — hasMany `AnggotaPengajuan` (`nik`, `nama_lengkap`, `hubungan`).
  **Tabel ada tetapi tidak pernah diisi**; alur Pengantar KK tidak mengumpulkan anggota.
- `riwayatPengajuans()` — hasMany `RiwayatPengajuan` (`status`, `catatan`, `user_id`,
  hanya `created_at`). **Tabel ada tetapi tidak pernah ditulis**; perubahan status tidak
  tercatat sebagai riwayat/audit trail.

## Pertanyaan terbuka

- Apakah riwayat status (`riwayat_pengajuans`) memang ingin dipakai untuk timeline di halaman status warga?
- Apakah Pengantar KK perlu mendata anggota keluarga (`anggota_pengajuan`)?
