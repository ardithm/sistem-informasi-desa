---
title: Surat
type: entity
tags: [domain, pdf, output]
sources:
  - app/Models/Surat.php
  - database/migrations/2026_08_22_053253_create_surats_table.php
  - app/Http/Controllers/AdminPengajuanController.php
  - config/filesystems.php
updated: 2026-12-18 21:40
---

# Surat

Surat resmi yang diterbitkan untuk sebuah [pengajuan](pengajuan.md). Satu pengajuan maksimal
satu surat (`pengajuan_id` unique). Proses pembuatannya:
[penerbitan surat](../concepts/penerbitan-surat.md).

## Field (`surats`)

| Field | Tipe | Catatan |
|---|---|---|
| `pengajuan_id` | FK unique, cascade delete | |
| `nomor_surat` | string(50), unique | Format `470/{pengajuan_id}/{KODE}/{tahun}` |
| `tanggal_terbit` | date | |
| `file_pdf` | string(255) | Path di disk privat `pengajuan`: `pengajuan/{nama-layanan}/{pengajuan_id}/surat-{nama-layanan}-{pengajuan_id}.pdf` |
| `diterbitkan_oleh` | FK `users`, **restrict on delete** | User penerbit tidak bisa dihapus (admin user controller juga menolaknya) |

Relasi: `pengajuan()`, `diterbitkanOleh()`.
