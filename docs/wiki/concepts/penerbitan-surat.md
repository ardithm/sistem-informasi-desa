---
title: Penerbitan surat (PDF)
type: concept
tags: [alur, pdf, admin, surat]
sources:
  - app/Http/Controllers/AdminPengajuanController.php
  - app/Http/Controllers/PublicController.php
  - resources/views/admin/surat/domisili.blade.php
  - resources/views/admin/surat/pengantar-ktp.blade.php
  - resources/views/admin/surat/pengantar-kk.blade.php
  - resources/views/admin/surat/sktm.blade.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - config/filesystems.php
updated: 2026-12-18 21:40
---

# Penerbitan surat

Langkah terakhir alur admin: membuat [surat](../entities/surat.md) resmi dalam PDF dan
menyelesaikan [pengajuan](../entities/pengajuan.md).

## Alur `AdminPengajuanController::terbitkanSurat()`

`PATCH /admin/pengajuan/{pengajuan}/terbitkan-surat`. Syarat: status `diproses` dan belum ada surat.
Semua langkah dalam satu `DB::transaction`:

1. Petakan `layanan.kode` → nama template:

   | Kode | Template Blade | Folder file |
   |---|---|---|
   | `SKD` | `admin.surat.domisili` | `pengajuan/domisili/{id}/` |
   | `SKTP` | `admin.surat.pengantar-ktp` | `pengajuan/pengantar-ktp/{id}/` |
   | `SKKK` | `admin.surat.pengantar-kk` | `pengajuan/pengantar-kk/{id}/` |
   | `SKTM` | `admin.surat.sktm` | `pengajuan/sktm/{id}/` |

2. Nomor surat: `470/{pengajuan_id}/{KODE}/{tahun}`.
3. Buat baris `surats` (`file_pdf` kosong dulu).
4. Render template dengan `Pdf::loadView()` (dompdf), data: `$surat`, `$pengajuan`.
5. Simpan ke disk privat `pengajuan` sebagai `surat-{nama}-{id}.pdf`, isi `file_pdf`.
6. Pengajuan → `selesai`, `tanggal_selesai = now()`.

Jika gagal, exception ditangkap dan pesannya ditampilkan ke admin
(`'Surat gagal diterbitkan: ' . $e->getMessage()`). File PDF yang sudah ditulis tidak
di-rollback oleh transaksi DB.

## Template surat

`resources/views/admin/surat/*.blade.php` adalah HTML untuk dompdf (CSS terbatas, tanpa
Tailwind/Vite). Identitas desa **masih placeholder** di template:
`[NAMA DESA]`, `[NAMA KEPALA DESA]`, `[NAMA KECAMATAN]`, `[NAMA KABUPATEN]`,
`[ALAMAT KANTOR DESA]`. Kandidat: pindahkan ke `config/desa.php` + `.env`.

## Mengunduh surat

- Admin: `GET /admin/pengajuan/{pengajuan}/surat` (`admin.pengajuan.surat`).
- Warga: `GET /status-pengajuan/{pengajuan}/surat` (`status.surat`), dilindungi middleware
  `akses.pengajuan` (session harus sudah membuka pengajuan itu lewat cek status atau saat
  mengajukan). Lihat [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md).
- Keduanya `$disk->response()` (inline, `application/pdf`, `nosniff`) dari disk privat `pengajuan`;
  tidak ada URL `/storage/...` ([ADR 0003](../decisions/0003-berkas-pengajuan-di-disk-privat.md)).

## Pertanyaan terbuka

- Apakah format nomor surat `470/...` sesuai aturan penomoran desa? Perlu sumber di `docs/raw/`.
- Apakah surat perlu tanda tangan elektronik/QR verifikasi?
