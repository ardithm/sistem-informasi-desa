---
title: Berita
type: entity
tags: [konten, publik, admin]
sources:
  - app/Models/Berita.php
  - database/migrations/2026_08_22_053306_create_beritas_table.php
  - app/Http/Controllers/Admin/BeritaController.php
  - app/Http/Controllers/PublicController.php
updated: 2026-12-18 21:40
---

# Berita

Artikel berita desa yang ditulis admin dan tampil di halaman publik `/berita`.

## Field (`beritas`)

| Field | Tipe | Catatan |
|---|---|---|
| `user_id` | FK `users`, cascade delete | Penulis |
| `judul` | string(200) | |
| `slug` | string(220), unique | Dibuat otomatis dari judul (`generateUniqueSlug`, akhiran `-1`, `-2`, ... jika bentrok) |
| `isi` | longText | |
| `gambar` | string, null | Disk `public`, folder `berita/` |
| `status` | enum `draft`, `published` | |
| `published_at` | datetime, null | Otomatis `now()` saat `published` tanpa tanggal; dikosongkan saat `draft` |

## Aturan tampil publik

Hanya `status = published` **dan** `published_at` tidak null yang tampil di daftar dan detail
(`PublicController::berita()`, `beritaShow()` → 404 jika tidak memenuhi). Route detail memakai
binding slug: `/berita/{berita:slug}`.

Validasi admin: `StoreBeritaRequest`, `UpdateBeritaRequest`. Gambar lama dihapus dari disk saat
diganti atau saat berita dihapus.
