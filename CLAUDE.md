# Pelayanan Desa

Aplikasi layanan surat desa. Warga (tanpa akun) mengajukan surat online dengan verifikasi NIK,
admin desa memverifikasi dokumen dan menerbitkan surat PDF.
Laravel 11 · PHP ^8.2 · MySQL · Blade + Tailwind 3 + Alpine · Vite · dompdf · PHPUnit 11.

## Mulai dari wiki

Pengetahuan proyek sudah dikompilasi di `docs/wiki/` (pola LLM Wiki). Sebelum mengerjakan
fitur, bug, atau menjawab pertanyaan tentang sistem:

1. Baca `docs/wiki/index.md`, lalu buka halaman yang relevan.
2. **Kode menang.** Jika wiki bertentangan dengan kode, percaya kode dan perbaiki wiki.
3. Sebelum mengubah alur layanan, status, atau surat, baca
   `docs/wiki/analyses/2026-12-18-audit-awal.md` (ada celah keamanan yang diketahui).

Aturan lengkap wiki (struktur, frontmatter, workflow): `docs/wiki/SCHEMA.md`.
`docs/raw/` berisi sumber mentah: **jangan pernah diubah atau dihapus.**

## Perintah

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # lalu isi DB_* (MySQL)
php artisan migrate --seed                        # super admin dev: admin / admin12345
php artisan storage:link                          # untuk gambar berita (disk public)
php artisan pengajuan:pindahkan-berkas --dry-run  # sekali saat upgrade: berkas lama public -> privat
php artisan serve                                 # + `npm run dev` di terminal lain
php artisan test                                  # MySQL: butuh pdo_mysql + DB pelayanan_desa_testing
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test   # tanpa MySQL
php artisan test --filter=DomisiliFlowTest        # satu test
vendor/bin/pint --dirty                           # format file yang berubah saja
npm run build
npm run wiki:lint                                 # cek mekanis wiki
```

## Peta kode

- `routes/web.php` — semua route. Publik tanpa auth; `/admin/*` pakai `auth` + `admin`;
  `/admin/users*` tambah `super_admin`. Alias middleware di `bootstrap/app.php`.
- `app/Http/Controllers/PublicController.php` — halaman publik, 4 alur layanan
  (`SKD`, `SKTP`, `SKKK`, `SKTM`), cek status, revisi dokumen, unduh surat.
- `app/Http/Controllers/AdminPengajuanController.php` — verifikasi dokumen → proses → terbitkan surat.
- `app/Http/Controllers/Admin/` — CRUD penduduk, layanan, berita, user; dashboard; laporan.
- `resources/views/public/` (`@extends('layouts.public')`), `resources/views/admin/`
  (`<x-app-layout>`), `resources/views/admin/surat/` (template PDF dompdf).
- Dokumen warga & PDF surat: disk privat `pengajuan` (`Pengajuan::DISK_BERKAS`, `storage/app/private`),
  folder `$pengajuan->folderBerkas()` = `pengajuan/{layanan}/{pengajuan_id}/`. Gambar berita: disk `public`.

## Konvensi

- Domain berbahasa Indonesia: nama model, tabel, kolom, enum, pesan validasi, dan flash message.
  Ikuti, jangan terjemahkan. Enum `snake_case` (`menunggu`, `perlu_perbaikan`, `tidak_valid`).
- Validasi baru pakai **FormRequest** (`app/Http/Requests/`) dengan pesan Bahasa Indonesia.
  `validate()` inline di `PublicController` adalah pola lama, jangan ditiru.
- Tulis multi-tabel di dalam `DB::transaction`.
- Unggahan: `mimes:jpg,jpeg,png,pdf`, `max:2048`. Berkas warga **jangan** ke disk `public` dan jangan
  pakai `Storage::url()`; tampilkan lewat route berotorisasi (`admin.pengajuan.dokumen.berkas`).
- Kode layanan (`SKD`, dst.) dan nilai status di-hardcode di banyak tempat. Saat mengubahnya,
  grep seluruh `app/` dan `resources/views/`.
- Migrasi: jangan edit migrasi yang sudah ada, buat migrasi baru. Migrasi harus jalan di MySQL
  dan SQLite (test); raw SQL khusus MySQL wajib diberi cabang `DB::getDriverName()`.
- UI: pakai token Tailwind `adm-*`, jangan hex langsung. Script admin harus tahan di-init ulang
  karena `resources/js/admin-navigation.js` menukar konten tanpa reload.
- PHP style: Laravel Pint (seluruh kode sudah ter-format). Commit formatting murni pakai tipe
  `style:` agar diabaikan deteksi halaman basi di `wiki:lint`.

## Cara kerja

- Kerjakan bertahap: satu perubahan kecil, jalankan test terkait, lanjut.
- Perubahan perilaku (alur layanan, status, surat, otorisasi) wajib disertai Feature test di
  `tests/Feature/` (`RefreshDatabase`, `Storage::fake(Pengajuan::DISK_BERKAS)`, `UploadedFile::fake()->create(...)`;
  `->image()` butuh GD yang tidak ada di mesin dev).
  Untuk bug, tulis test yang gagal dulu.
- Input dari route publik adalah input tidak tepercaya: jangan percaya hidden field
  (mis. `penduduk_id`), ambil identitas dari session/server. Route publik ber-`{pengajuan}` wajib
  memakai middleware `akses.pengajuan`; alur layanan wajib memakai `pendudukTerverifikasi()` dan
  `selesaikanPengajuan()` (lihat `docs/wiki/decisions/0002-akses-pengajuan-publik-berbasis-session.md`).
- Jangan pakai `WithoutMiddleware` di test: `$errors` view dan middleware keamanan ikut mati.
- Jangan membaca atau menampilkan isi `.env`. Jangan menjalankan `migrate:fresh`, `db:wipe`,
  atau perintah yang menghapus data tanpa izin eksplisit.
- Jangan commit atau push kecuali diminta. Pesan commit: Conventional Commits
  (`feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `style:`, `chore:`).

## Definition of done

1. Seluruh test lulus (MySQL atau SQLite). Tidak ada kegagalan yang dianggap wajar.
2. `vendor/bin/pint --dirty` sudah dijalankan.
3. Wiki disinkronkan dengan `/wiki-sync` jika perilaku, skema DB, route, atau aturan bisnis
   berubah (termasuk menandai temuan audit yang sudah diperbaiki).

## Skill wiki

- `/wiki-query <pertanyaan>` — jawab dari wiki, verifikasi ke kode.
- `/wiki-ingest <path|topik>` — masukkan sumber baru (`docs/raw/…` atau area kode) ke wiki.
- `/wiki-sync` — perbarui wiki sesuai `git diff`.
- `/wiki-lint` — cek kesehatan wiki (mekanis + semantik).
