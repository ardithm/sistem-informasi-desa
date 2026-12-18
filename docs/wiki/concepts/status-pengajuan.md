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
  - app/Models/Pengajuan.php
  - resources/views/admin/pengajuan/show.blade.php
updated: 2026-12-18 21:40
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
| Admin memverifikasi satu dokumen | `AdminPengajuanController::verifikasiDokumen()` | status pengajuan ∈ `Pengajuan::STATUS_DOKUMEN_BISA_DIVERIFIKASI` (`menunggu`, `perlu_perbaikan`, `diverifikasi`, `ditolak`); `diproses`/`selesai` ditolak dengan flash `error` | Hitung ulang dari semua dokumen: ada `ditolak` → `ditolak`; else ada `tidak_valid` → `perlu_perbaikan`; else semua `valid` → `diverifikasi`; else tidak berubah |
| Warga unggah ulang | `PublicController::revisiDokumen()` | dokumen `tidak_valid`/`ditolak`, session punya akses ke pengajuan (`akses.pengajuan`) | dokumen → `menunggu`, pengajuan → `menunggu` |
| Admin proses | `AdminPengajuanController::proses()` | status `diverifikasi` | `diproses`, isi `diproses_oleh`, `tanggal_diproses` |
| Admin terbitkan surat | `AdminPengajuanController::terbitkanSurat()` | status `diproses`, belum ada surat | buat [surat](../entities/surat.md) + PDF, `selesai`, `tanggal_selesai` |

## Catatan

- `ditolak` **bukan** status final: warga masih bisa mengunggah ulang dokumen yang ditolak
  sehingga pengajuan kembali `menunggu`. Pastikan ini memang diinginkan.
- Dokumen **terkunci** setelah pengajuan `diproses`: `verifikasiDokumen()` menolak perubahan dan
  halaman detail admin menyembunyikan form verifikasi (sejak `2f368d0`). Selama belum diproses,
  admin tetap bisa mengoreksi dokumen sehingga `diverifikasi`/`perlu_perbaikan`/`ditolak` bisa
  saling berpindah lewat hitung ulang. Cek status dipusatkan di `Pengajuan::dokumenBisaDiverifikasi()`.
- `selesai` hanya bisa dicapai lewat `terbitkanSurat()`, jadi setiap pengajuan `selesai` punya surat.
  Route `admin.pengajuan.selesai` (tanpa method) sudah dihapus (`2f368d0`).
- Tidak ada pencatatan ke `riwayat_pengajuans` pada transisi mana pun (lihat [pengajuan](../entities/pengajuan.md)).
- Daftar nilai status juga di-hardcode di filter `AdminPengajuanController::index()`,
  `LaporanController`, dan `DashboardController`. Kandidat refactor: PHP backed enum.
