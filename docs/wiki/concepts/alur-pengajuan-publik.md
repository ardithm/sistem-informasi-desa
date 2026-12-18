---
title: Alur pengajuan publik
type: concept
tags: [alur, publik, layanan, session]
sources:
  - routes/web.php
  - app/Http/Controllers/PublicController.php
  - resources/views/public/layanan/domisili/form.blade.php
updated: 2026-12-18
---

# Alur pengajuan publik

Keempat layanan surat memakai pola lima langkah yang sama, diimplementasikan sebagai method
terpisah per layanan di `PublicController` (kode diduplikasi, bukan diabstraksi). Warga tidak
login; identitas dibuktikan dengan NIK yang terdaftar dan `aktif` di [penduduk](../entities/penduduk.md).

## Pola route

Untuk `{slug}` ∈ `domisili`, `pengantar-ktp`, `pengantar-kk`, `sktm`:

| # | Method & URL | Nama route | Fungsi |
|---|---|---|---|
| 1 | `GET /layanan/{slug}` | `layanan.{slug}` | Halaman info + form NIK & no HP |
| 2 | `POST /layanan/{slug}/verifikasi` | `layanan.{slug}.verifikasi` | Cari penduduk aktif by NIK, simpan ke session |
| 3 | `GET /layanan/{slug}/form` | `layanan.{slug}.form` | Form isian + unggah dokumen (butuh session dari langkah 2) |
| 4 | `POST /layanan/{slug}/store` | `layanan.{slug}.store` | Validasi, `DB::transaction`: buat pengajuan + detail + dokumen |
| 5 | `GET /layanan/{slug}/berhasil/{pengajuan}` | `layanan.{slug}.berhasil` | Tampilkan nomor pengajuan |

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
    W->>C: POST store (penduduk_id hidden, field, file)
    C->>DB: transaction: Pengajuan + Detail* + Dokumen*
    C-->>W: redirect berhasil/{pengajuan id}
```

## Detail penting

- Key session per layanan: `domisili.*`, `pengantar_ktp.*`, `pengantar_kk.*`, `sktm.*`
  (SKTM tidak menyimpan `layanan_id`). Session tidak dibersihkan setelah `store` berhasil.
- `store*` mengambil `penduduk_id` dari **hidden input form**, bukan dari session, dan tidak
  mencocokkannya dengan hasil verifikasi NIK. Hanya domisili yang mengecek ulang
  `status_penduduk = aktif` saat store. Ini celah keamanan — lihat
  [temuan audit](../analyses/2026-12-18-audit-awal.md).
- [Nomor pengajuan](../entities/pengajuan.md#nomor-pengajuan) dibuat di `store*`.
- Dokumen disimpan di disk `public` (aturan: [dokumen](../entities/dokumen.md)).
- Pesan validasi ditulis manual dalam Bahasa Indonesia di tiap `validate()`.
- Status awal pengajuan selalu `menunggu` (lihat [status pengajuan](status-pengajuan.md)).

## Cek status & unduh surat

| Method & URL | Nama route | Fungsi |
|---|---|---|
| `GET /status-pengajuan` | `status` | Form nomor pengajuan |
| `POST /status-pengajuan/cek` | `status.cek` | Cari by `nomor_pengajuan`, redirect ke hasil |
| `GET /status-pengajuan/{pengajuan}/hasil` | `status.hasil` | Detail status, dokumen, catatan |
| `GET /status-pengajuan/{pengajuan}/revisi/{dokumen}` + `POST` | `status.revisi`, `status.revisi.store` | Unggah ulang dokumen bermasalah |
| `GET /status-pengajuan/{pengajuan}/surat` | `status.surat` | Unduh PDF surat |

Semua route `{pengajuan}` di atas memakai **ID numerik** tanpa pemeriksaan kepemilikan, jadi
siapa pun bisa menebak ID (IDOR). Nomor pengajuan hanya dipakai di langkah `cek`.

## Menambah layanan baru

Ikuti pola di atas, lalu lihat checklist di [layanan](../entities/layanan.md#menambah-layanan-baru).
Pertimbangkan mengekstrak pola bersama (service class/FormRequest per layanan) daripada
menyalin method kelima kalinya.
