---
title: Surat Pengantar KTP (SKTP)
type: layanan
tags: [layanan, SKTP]
sources:
  - app/Http/Controllers/PublicController.php
  - app/Models/DetailPengantarKtp.php
  - database/migrations/2026_08_22_052429_create_detail_pengantar_ktp_table.php
  - resources/views/admin/surat/pengantar-ktp.blade.php
  - tests/Feature/PengantarKtpFlowTest.php
  - tests/Feature/AksesPengajuanPublikTest.php
updated: 2026-12-18 21:40
---

# Surat Pengantar KTP (SKTP)

Surat pengantar dari desa untuk mengurus KTP di Disdukcapil. Mengikuti
[alur pengajuan publik](../concepts/alur-pengajuan-publik.md).

| Aspek | Nilai |
|---|---|
| Kode layanan / prefix nomor | `SKTP` |
| Route | `layanan.pengantar-ktp*` (`/layanan/pengantar-ktp`) |
| Method controller | `pengantarKtp`, `verifikasiPengantarKtp`, `formPengantarKtp`, `storePengantarKtp`, `pengantarKtpBerhasil` |
| Key session | `pengantar_ktp.penduduk_id`, `pengantar_ktp.layanan_id`, `pengantar_ktp.no_hp` |
| Tabel detail | `detail_pengantar_ktp`: `keperluan_ktp` enum |
| Field form | `keperluan_ktp` ∈ `pembuatan_baru`, `hilang`, `rusak`, `perubahan_data` |
| Dokumen | `ktp` wajib, `kk` wajib, `surat_rt_rw` opsional |
| Folder file | `pengajuan/pengantar-ktp/{id}/` di disk privat `pengajuan` |
| View | `resources/views/public/layanan/pengantar-ktp/{pengantar-ktp,form,berhasil}.blade.php` |
| Template surat | `admin.surat.pengantar-ktp` |
| Test | `PengantarKtpFlowTest`, `AdminPengajuanFlowTest`, `AksesPengajuanPublikTest` |

Catatan:

- `storePengantarKtp` mengambil penduduk dan no HP dari session `pengantar_ktp.*`, mewajibkan
  penduduk `aktif`, lalu menghapus session itu (sejak `9382c85`).
- `AdminPengajuanController::show()` tidak eager-load `detailPengantarKtp` (detail lain di-load);
  masih jalan lewat lazy loading.

## Pertanyaan terbuka

- Untuk `keperluan_ktp = pembuatan_baru`, warga belum punya KTP tetapi unggahan `ktp` tetap
  wajib. Apakah ini disengaja?
