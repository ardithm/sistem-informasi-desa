---
title: Surat Keterangan Tidak Mampu (SKTM)
type: layanan
tags: [layanan, SKTM]
sources:
  - app/Http/Controllers/PublicController.php
  - app/Models/DetailSktm.php
  - database/migrations/2026_08_22_053026_create_detail_sktm_table.php
  - resources/views/admin/surat/sktm.blade.php
  - tests/Feature/SktmSubmissionTest.php
  - tests/Feature/AksesPengajuanPublikTest.php
updated: 2026-12-18 21:40
---

# Surat Keterangan Tidak Mampu (SKTM)

Surat yang menerangkan kondisi ekonomi warga, biasanya untuk keringanan biaya sekolah atau
kesehatan. Mengikuti [alur pengajuan publik](../concepts/alur-pengajuan-publik.md).

| Aspek | Nilai |
|---|---|
| Kode layanan / prefix nomor | `SKTM` |
| Route | `layanan.sktm*` (`/layanan/sktm`) |
| Method controller | `sktm`, `verifikasiSktm`, `formSktm`, `storeSktm`, `sktmBerhasil` |
| Key session | `sktm.penduduk_id`, `sktm.no_hp` (tanpa `layanan_id`) |
| Tabel detail | `detail_sktm`: `jumlah_anggota_keluarga` unsigned int, `penghasilan_per_bulan` decimal(15,2), `keperluan` text |
| Field form | `jumlah_anggota_keluarga` integer ≥1, `penghasilan_per_bulan` numeric ≥0, `keperluan` |
| Dokumen | `ktp` wajib, `kk` wajib, `surat_rt_rw` opsional |
| Folder file | `pengajuan/sktm/{id}/` di disk privat `pengajuan` |
| View | `resources/views/public/layanan/sktm/{sktm,form,berhasil}.blade.php` |
| Template surat | `admin.surat.sktm` |
| Test | `SktmSubmissionTest`, `AksesPengajuanPublikTest` |

Catatan:

- `formSktm` membersihkan session `sktm.*` jika penduduk tidak valid. `storeSktm` mengambil
  penduduk dan no HP dari session, mewajibkan penduduk `aktif`, dan menghapus session setelah
  sukses (sejak `9382c85`, sama seperti layanan lain).
- Kode SKTM memakai FQCN inline (`\App\Models\Layanan`) di beberapa tempat, beda gaya dengan
  method lain.
- `SktmSubmissionTest` memalsukan disk `local`, bukan `public` (lihat [testing](../concepts/testing.md)).

## Pertanyaan terbuka

- Apakah ada batas penghasilan untuk SKTM, atau keputusan sepenuhnya di tangan admin?
