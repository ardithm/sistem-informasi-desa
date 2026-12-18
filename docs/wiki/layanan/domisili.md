---
title: Surat Keterangan Domisili (SKD)
type: layanan
tags: [layanan, SKD]
sources:
  - app/Http/Controllers/PublicController.php
  - app/Models/DetailDomisili.php
  - database/migrations/2026_08_22_052226_create_detail_domisili_table.php
  - resources/views/admin/surat/domisili.blade.php
  - tests/Feature/DomisiliFlowTest.php
  - tests/Feature/AksesPengajuanPublikTest.php
updated: 2026-12-18 21:40
---

# Surat Keterangan Domisili (SKD)

Surat yang menerangkan warga berdomisili di alamat tertentu. Mengikuti
[alur pengajuan publik](../concepts/alur-pengajuan-publik.md); ini alur pertama yang dibuat
dan yang paling ketat validasinya.

| Aspek | Nilai |
|---|---|
| Kode layanan / prefix nomor | `SKD` |
| Route | `layanan.domisili*` (`/layanan/domisili`) |
| Method controller | `domisili`, `verifikasiDomisili`, `formDomisili`, `storeDomisili`, `domisiliBerhasil` |
| Key session | `domisili.penduduk_id`, `domisili.layanan_id`, `domisili.no_hp` |
| Tabel detail | `detail_domisili`: `alamat_domisili` (text), `keperluan` (text) |
| Field form | `alamat_domisili` ≤1000, `keperluan` ≤1000 |
| Dokumen | `ktp` wajib, `kk` wajib, `surat_rt_rw` opsional |
| Folder file | `pengajuan/domisili/{id}/` di disk privat `pengajuan` |
| View | `resources/views/public/layanan/domisili/{domisili,form,berhasil}.blade.php` |
| Template surat | `admin.surat.domisili` |
| Test | `DomisiliFlowTest`, `AksesPengajuanPublikTest` |

Seperti layanan lain sejak `9382c85`, `storeDomisili` mengambil penduduk dan no HP dari session
`domisili.*` (bukan dari form), mewajibkan penduduk `aktif`, lalu menghapus session itu.
