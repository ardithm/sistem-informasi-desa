---
title: Status pengajuan (state machine)
type: concept
tags: [alur, status, admin]
sources:
  - database/migrations/2026_08_22_050929_create_pengajuans_table.php
  - app/Http/Controllers/AdminPengajuanController.php
  - app/Http/Controllers/PublicController.php
  - routes/web.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
updated: 2026-12-18
---

# Status pengajuan

Kolom `pengajuans.status` adalah state machine implisit: tidak ada class/enum PHP yang
menjaganya, transisi tersebar di controller. Saat mengubah alur, perbarui diagram ini.

```mermaid
stateDiagram-v2
    [*] --> menunggu: warga store*
    menunggu --> ditolak: admin set ≥1 dokumen ditolak
    menunggu --> perlu_perbaikan: admin set ≥1 dokumen tidak_valid
    menunggu --> diverifikasi: semua dokumen valid
    perlu_perbaikan --> menunggu: warga unggah ulang dokumen
    ditolak --> menunggu: warga unggah ulang dokumen
    diverifikasi --> diproses: admin "proses"
    diproses --> selesai: admin "terbitkan surat"
    selesai --> [*]
```

## Transisi

| Pemicu | Kode | Syarat | Efek |
|---|---|---|---|
| Warga mengajukan | `PublicController::store*()` | — | `status = menunggu` |
| Admin memverifikasi satu dokumen | `AdminPengajuanController::verifikasiDokumen()` | **tidak ada cek status pengajuan** | Hitung ulang dari semua dokumen: ada `ditolak` → `ditolak`; else ada `tidak_valid` → `perlu_perbaikan`; else semua `valid` → `diverifikasi`; else tidak berubah |
| Warga unggah ulang | `PublicController::revisiDokumen()` | dokumen `tidak_valid`/`ditolak`, session punya akses ke pengajuan (`akses.pengajuan`) | dokumen → `menunggu`, pengajuan → `menunggu` |
| Admin proses | `AdminPengajuanController::proses()` | status `diverifikasi` | `diproses`, isi `diproses_oleh`, `tanggal_diproses` |
| Admin terbitkan surat | `AdminPengajuanController::terbitkanSurat()` | status `diproses`, belum ada surat | buat [surat](../entities/surat.md) + PDF, `selesai`, `tanggal_selesai` |

## Catatan

- `ditolak` **bukan** status final: warga masih bisa mengunggah ulang dokumen yang ditolak
  sehingga pengajuan kembali `menunggu`. Pastikan ini memang diinginkan.
- Karena `verifikasiDokumen()` tidak mengecek status pengajuan, mengubah status dokumen pada
  pengajuan `diproses`/`selesai` bisa memundurkan status pengajuan.
- Route `PATCH admin/pengajuan/{pengajuan}/selesai` (`admin.pengajuan.selesai`) terdaftar tetapi
  method `selesai()` **tidak ada** di controller → 500 jika dipanggil. Tidak dipakai view mana pun.
- Tidak ada pencatatan ke `riwayat_pengajuans` pada transisi mana pun (lihat [pengajuan](../entities/pengajuan.md)).
- Daftar nilai status juga di-hardcode di filter `AdminPengajuanController::index()`,
  `LaporanController`, dan `DashboardController`. Kandidat refactor: PHP backed enum.
