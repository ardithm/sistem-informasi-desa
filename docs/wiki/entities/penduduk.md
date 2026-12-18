---
title: Penduduk
type: entity
tags: [domain, master-data]
sources:
  - app/Models/Penduduk.php
  - database/migrations/2026_08_22_045858_create_penduduks_table.php
  - app/Http/Controllers/Admin/PendudukController.php
  - app/Http/Requests/StorePendudukRequest.php
  - app/Http/Requests/UpdatePendudukRequest.php
updated: 2026-12-18
---

# Penduduk

Data warga desa yang dikelola admin. Warga **tidak punya akun**: identitas di alur publik
dibuktikan dengan mencocokkan NIK ke tabel ini (lihat
[alur pengajuan publik](../concepts/alur-pengajuan-publik.md)).

## Field (`penduduks`)

| Field | Tipe | Catatan |
|---|---|---|
| `nik` | string(16), unique | Kunci verifikasi di alur publik |
| `nama_lengkap` | string(150) | |
| `tempat_lahir`, `tanggal_lahir` | string(100), date | `tanggal_lahir` di-cast `date` |
| `jenis_kelamin` | enum `L`, `P` | |
| `status_perkawinan` | enum `belum_kawin`, `kawin`, `cerai_hidup`, `cerai_mati` | |
| `pekerjaan` | string(100) | |
| `alamat`, `rt`, `rw` | text, string(3), string(3) | |
| `status_penduduk` | enum `aktif`, `tidak_aktif` | default `aktif` |

## Aturan bisnis

- Hanya penduduk `aktif` yang lolos verifikasi NIK di alur publik.
- Hapus (`PendudukController::destroy`) ditolak jika penduduk sudah punya pengajuan;
  gunakan **nonaktifkan** (`PATCH admin/penduduks/{penduduk}/deactivate`) sebagai gantinya.
  FK `pengajuans.penduduk_id` juga `restrictOnDelete`.
- Validasi admin memakai `StorePendudukRequest` / `UpdatePendudukRequest`.

Terkait: [Pengajuan](pengajuan.md).
