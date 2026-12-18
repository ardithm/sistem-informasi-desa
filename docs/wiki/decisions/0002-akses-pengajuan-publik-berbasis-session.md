---
title: "ADR 0002: Akses pengajuan publik berbasis session"
type: decision
tags: [adr, keamanan, publik, session]
sources:
  - app/Support/AksesPengajuan.php
  - app/Http/Middleware/PengajuanAccessMiddleware.php
  - app/Http/Controllers/PublicController.php
  - app/Providers/AppServiceProvider.php
  - routes/web.php
updated: 2026-12-18 21:40
---

# ADR 0002: Akses pengajuan publik berbasis session

- **Status:** diterima
- **Tanggal:** 2026-12-18
- **Memperbaiki:** temuan S1 (IDOR) dan S2 (bypass verifikasi NIK) di
  [audit awal](../analyses/2026-12-18-audit-awal.md)

## Konteks

Warga tidak punya akun. Sebelumnya:

- Halaman `status.hasil`, `status.surat`, `status.revisi*`, dan `layanan.*.berhasil` menerima ID
  pengajuan numerik tanpa cek apa pun, sehingga siapa pun bisa menebak ID untuk melihat data,
  mengunduh surat, atau mengganti dokumen orang lain.
- `store*` memakai `penduduk_id` dari hidden input, sehingga verifikasi NIK bisa dilewati.

Opsi yang dipertimbangkan:

1. **Signed URL** (`URL::signedRoute`) — link bisa dibagikan/di-bookmark, tetapi link yang bocor
   berlaku selamanya dan semua link di view harus diubah.
2. **Nomor pengajuan sebagai route key** — bagian acaknya hanya 4 karakter dan timestamp mudah
   ditebak; bukan pengganti otorisasi.
3. **Hak akses per session** — session diberi izin atas pengajuan tertentu setelah membuktikan
   pengetahuan (membuat pengajuan, atau memasukkan nomor pengajuan yang benar).

## Keputusan

Opsi 3, ditambah rate limit:

- `App\Support\AksesPengajuan::izinkan()` menyimpan ID pengajuan di session `akses_pengajuan`
  (maksimal 20 terakhir). Dipanggil setelah `store*` sukses dan di `cekStatus()`.
- Middleware `akses.pengajuan` (`PengajuanAccessMiddleware`) memasang cek di semua route publik
  ber-parameter `{pengajuan}`. Tanpa izin → redirect ke `status` dengan pesan error.
- `store*` mengambil penduduk (wajib `aktif`) dan no HP hanya dari session verifikasi NIK, lalu
  menghapus session itu (`selesaikanPengajuan()`), sehingga tidak bisa dipakai ulang.
- Rate limiter `verifikasi-publik` (10/menit per IP, di `AppServiceProvider`) untuk verifikasi NIK
  dan cek status, agar NIK dan nomor pengajuan tidak bisa di-brute force.

## Konsekuensi

- Link halaman hasil/berhasil tidak bisa dibagikan ke perangkat lain; warga memasukkan ulang nomor
  pengajuan di `/status-pengajuan`. Ini perilaku yang disengaja.
- Keamanan akses status tetap bergantung pada kerahasiaan nomor pengajuan (desain lama). Jika
  ingin lebih kuat, tambahkan verifikasi kedua (mis. 4 digit akhir no HP) di `cekStatus()`.
- **Route publik baru** yang menerima `{pengajuan}` wajib memakai middleware `akses.pengajuan`.
  Alur layanan baru wajib memakai `pendudukTerverifikasi()` dan `selesaikanPengajuan()`.
- Rate limit dihitung per IP; banyak warga di satu jaringan (mis. wifi kantor desa) berbagi kuota.
