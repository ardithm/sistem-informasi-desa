---
title: Alur pengajuan publik
type: concept
tags: [alur, publik, layanan, session, keamanan]
sources:
  - routes/web.php
  - app/Http/Controllers/PublicController.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - app/Support/AksesPengajuan.php
  - app/Providers/AppServiceProvider.php
  - resources/views/public/layanan/domisili/form.blade.php
  - tests/Feature/AksesPengajuanPublikTest.php
updated: 2026-12-18 21:40
---

# Alur pengajuan publik

Keempat layanan surat memakai pola lima langkah yang sama, diimplementasikan sebagai method
terpisah per layanan di `PublicController` (kode diduplikasi, bukan diabstraksi). Warga tidak
login; identitas dibuktikan dengan NIK yang terdaftar dan `aktif` di [penduduk](../entities/penduduk.md).
Model keamanannya dijelaskan di [ADR 0002](../decisions/0002-akses-pengajuan-publik-berbasis-session.md).

## Pola route

Untuk `{slug}` ∈ `domisili`, `pengantar-ktp`, `pengantar-kk`, `sktm`:

| # | Method & URL | Nama route | Middleware | Fungsi |
|---|---|---|---|---|
| 1 | `GET /layanan/{slug}` | `layanan.{slug}` | — | Halaman info + form NIK & no HP |
| 2 | `POST /layanan/{slug}/verifikasi` | `layanan.{slug}.verifikasi` | `throttle:verifikasi-publik` | Cari penduduk aktif by NIK, simpan ke session |
| 3 | `GET /layanan/{slug}/form` | `layanan.{slug}.form` | — | Form isian + unggah dokumen (butuh session dari langkah 2) |
| 4 | `POST /layanan/{slug}/store` | `layanan.{slug}.store` | — | Ambil identitas dari session, validasi, `DB::transaction`: pengajuan + detail + dokumen |
| 5 | `GET /layanan/{slug}/berhasil/{pengajuan}` | `layanan.{slug}.berhasil` | `akses.pengajuan` | Tampilkan nomor pengajuan |

```mermaid
sequenceDiagram
    actor W as Warga
    participant C as PublicController
    participant S as Session
    participant DB
    W->>C: POST verifikasi (nik, no_hp)
    C->>DB: Penduduk aktif dengan NIK?
    C->>S: simpan {slug}.penduduk_id, layanan_id, no_hp
    W->>C: GET form
    C->>S: baca session (kosong → kembali ke langkah 1)
    W->>C: POST store (field isian + file saja)
    C->>S: pendudukTerverifikasi(): penduduk_id + no_hp dari session, penduduk harus aktif
    C->>DB: transaction: Pengajuan + Detail* + Dokumen*
    C->>S: selesaikanPengajuan(): hapus {slug}.*, izinkan akses ke pengajuan baru
    C-->>W: redirect berhasil/{pengajuan id}
```

## Detail penting

- Key session per layanan: `domisili.*`, `pengantar_ktp.*`, `pengantar_kk.*`, `sktm.*`
  (SKTM tidak menyimpan `layanan_id`; `store*` tidak membutuhkannya karena layanan dicari by kode).
- **Identitas hanya dari session.** `store*` memanggil `pendudukTerverifikasi($sesi)`; jika session
  kosong atau penduduk sudah `tidak_aktif`, warga diarahkan kembali ke langkah 1 dengan error
  `nik` "Sesi verifikasi telah berakhir...". Form tidak lagi mengirim hidden `nik`, `penduduk_id`,
  `layanan_id`, atau `no_hp`; jika dikirim pun diabaikan.
- Setelah sukses, `selesaikanPengajuan()` menghapus session verifikasi (tidak bisa dipakai ulang
  untuk pengajuan kedua tanpa verifikasi lagi) dan memberi session akses ke pengajuan baru.
- [Nomor pengajuan](../entities/pengajuan.md#nomor-pengajuan) dibuat di `store*`.
- Dokumen disimpan di disk privat `pengajuan` (aturan: [dokumen](../entities/dokumen.md)).
- Pesan validasi ditulis manual dalam Bahasa Indonesia di tiap `validate()`.
- Status awal pengajuan selalu `menunggu` (lihat [status pengajuan](status-pengajuan.md)).

## Cek status & unduh surat

| Method & URL | Nama route | Middleware | Fungsi |
|---|---|---|---|
| `GET /status-pengajuan` | `status` | — | Form nomor pengajuan |
| `POST /status-pengajuan/cek` | `status.cek` | `throttle:verifikasi-publik` | Cari by `nomor_pengajuan`, beri akses, redirect ke hasil |
| `GET /status-pengajuan/{pengajuan}/hasil` | `status.hasil` | `akses.pengajuan` | Detail status, dokumen, catatan |
| `GET /status-pengajuan/{pengajuan}/revisi/{dokumen}` + `POST` | `status.revisi`, `status.revisi.store` | `akses.pengajuan` | Unggah ulang dokumen bermasalah |
| `GET /status-pengajuan/{pengajuan}/surat` | `status.surat` | `akses.pengajuan` | Unduh PDF surat |

## Hak akses ke halaman pengajuan

- `App\Support\AksesPengajuan` menyimpan daftar ID pengajuan yang boleh dibuka di session
  `akses_pengajuan` (maksimal 20 terakhir). Izin diberikan oleh `selesaikanPengajuan()` dan
  `cekStatus()`.
- Middleware `akses.pengajuan` (`PengajuanAccessMiddleware`) menolak ID yang tidak ada di daftar:
  redirect ke `status` dengan flash `error` "Silakan masukkan nomor pengajuan Anda...".
- Rate limiter `verifikasi-publik` (`AppServiceProvider`): 10 percobaan/menit per IP, bersama
  untuk keempat route verifikasi dan `status.cek`. Saat terlampaui: redirect back dengan error
  "Terlalu banyak percobaan...".
- Diuji oleh `tests/Feature/AksesPengajuanPublikTest.php`.

## Menambah layanan baru

Ikuti pola di atas, lalu lihat checklist di [layanan](../entities/layanan.md#menambah-layanan-baru).
Wajib: `store*` memakai `pendudukTerverifikasi()` + `selesaikanPengajuan()`, route verifikasi
memakai `throttle:verifikasi-publik`, route ber-`{pengajuan}` memakai `akses.pengajuan`.
Pertimbangkan mengekstrak pola bersama (service class/FormRequest per layanan) daripada
menyalin method kelima kalinya.
