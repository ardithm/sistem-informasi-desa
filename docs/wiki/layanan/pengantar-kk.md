---
title: Surat Pengantar KK (SKKK)
type: layanan
tags: [layanan, SKKK]
sources:
  - app/Http/Controllers/PublicController.php
  - app/Models/DetailPengantarKk.php
  - database/migrations/2026_08_22_052624_create_detail_pengantar_kk_table.php
  - resources/views/admin/surat/pengantar-kk.blade.php
  - tests/Feature/PengantarKkFlowTest.php
  - tests/Feature/AksesPengajuanPublikTest.php
updated: 2026-12-18 21:40
---

# Surat Pengantar KK (SKKK)

Surat pengantar dari desa untuk mengurus Kartu Keluarga. Mengikuti
[alur pengajuan publik](../concepts/alur-pengajuan-publik.md).

| Aspek | Nilai |
|---|---|
| Kode layanan / prefix nomor | `SKKK` |
| Route | `layanan.pengantar-kk*` (`/layanan/pengantar-kk`) |
| Method controller | `pengantarKk`, `verifikasiPengantarKk`, `formPengantarKk`, `storePengantarKk`, `pengantarKkBerhasil` |
| Key session | `pengantar_kk.penduduk_id`, `pengantar_kk.layanan_id`, `pengantar_kk.no_hp` |
| Tabel detail | `detail_pengantar_kk`: `nomor_kk` string(16) **nullable**, `keperluan` text |
| Field form | `nomor_kk` **wajib** ≤16 (beda dengan DB yang nullable), `keperluan` ≤1000 |
| Dokumen | `ktp` wajib, `kk` wajib, `surat_rt_rw` opsional |
| Folder file | `pengajuan/pengantar-kk/{id}/` di disk privat `pengajuan` |
| View | `resources/views/public/layanan/pengantar-kk/{pengantar-kk,form,berhasil}.blade.php` |
| Template surat | `admin.surat.pengantar-kk` |
| Test | `PengantarKkFlowTest` (halaman awal), `AksesPengajuanPublikTest` (submit) |

Catatan:

- Tabel `anggota_pengajuan` dan relasi `DetailPengantarKk::anggotaPengajuan()` sudah ada, tetapi
  form tidak mengumpulkan anggota keluarga (lihat [pengajuan](../entities/pengajuan.md)).
- `nomor_kk` hanya dibatasi `max:16`, tidak `digits:16`.
- `storePengantarKk` mengambil penduduk dan no HP dari session `pengantar_kk.*`, mewajibkan
  penduduk `aktif`, lalu menghapus session itu (sejak `9382c85`).
