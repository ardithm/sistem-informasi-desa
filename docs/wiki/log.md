# Log wiki

Catatan kronologis, append-only. Entri terbaru di bawah. Format judul:
`## [YYYY-MM-DD] <init|ingest|query|lint|sync|decision|schema> | <judul>`.

## [2026-12-18] init | Bootstrap wiki dari codebase

Sumber: seluruh codebase pada commit `35cef5f` (model, migrasi, route, controller, view utama,
seeder, test) dan `README.md`.

- Dibuat `SCHEMA.md`, `index.md`, `overview.md`.
- Entitas: `pengajuan`, `penduduk`, `layanan`, `dokumen`, `surat`, `user`, `berita`.
- Layanan: `domisili`, `pengantar-ktp`, `pengantar-kk`, `sktm`.
- Konsep: `alur-pengajuan-publik`, `status-pengajuan`, `verifikasi-dan-revisi-dokumen`,
  `penerbitan-surat`, `design-system`, `testing`.
- Keputusan: `0001-adopsi-llm-wiki`.
- Analisis: `2026-12-18-audit-awal` (2 temuan keamanan tinggi: IDOR status publik, bypass verifikasi NIK).
- Belum ada sumber di `docs/raw/`; kandidat: panduan desain admin, contoh surat fisik, aturan penomoran surat.

## [2026-12-18] sync | Perbaikan keamanan alur publik, migrasi portabel, Pint

Sumber: commit `08a38de` (style: Pint), `f06fb5b` (migrasi role portabel), `9382c85`
(fix keamanan IDOR + bypass NIK).

- Baru: `decisions/0002-akses-pengajuan-publik-berbasis-session`.
- `analyses/2026-12-18-audit-awal`: S1, S2, T4 selesai; T1, T2 sebagian.
- `concepts/alur-pengajuan-publik`: ditulis ulang (identitas dari session, middleware
  `akses.pengajuan`, rate limiter `verifikasi-publik`, checklist layanan baru).
- `concepts/testing`: jalur SQLite, `AksesPengajuanPublikTest`, larangan `WithoutMiddleware`, status 28 lulus/22 gagal (Breeze).
- Disesuaikan: `concepts/verifikasi-dan-revisi-dokumen`, `concepts/penerbitan-surat`,
  `concepts/status-pengajuan`, `entities/{user,dokumen,pengajuan}`, `layanan/*`, `overview`, `index`.
- `entities/berita`: dicek, tidak berubah (`updated` dinaikkan).
- Skema: `updated` boleh berisi jam; `wiki:lint` kini membandingkan waktu commit sumber vs
  halaman dan mengabaikan commit `style:` (sebelumnya drift di hari yang sama tidak terdeteksi).

## [2026-12-18] sync | Kunci verifikasi dokumen, hapus route selesai, seeder super admin

Sumber: commit `2f368d0` (fix B1 + B3), `8bea41e` (fix B2).

- `analyses/2026-12-18-audit-awal`: B1, B2, B3 selesai; S5 ditambah catatan reset password oleh seeder.
- `concepts/status-pengajuan`: syarat `verifikasiDokumen()` (dokumen terkunci setelah `diproses`),
  `selesai` hanya lewat `terbitkanSurat()`.
- `concepts/verifikasi-dan-revisi-dokumen`, `entities/{pengajuan,dokumen}`: konstanta
  `STATUS_DOKUMEN_BISA_DIVERIFIKASI` + `dokumenBisaDiverifikasi()`.
- `entities/user`: seeder membuat `super_admin`.
- `concepts/testing`: `AdminPengajuanStatusTest`, `DatabaseSeederTest`, status 38 lulus/22 gagal (Breeze).
- Dicek, tidak berubah (`updated` dinaikkan): `overview`, `concepts/{alur-pengajuan-publik,penerbitan-surat}`,
  `decisions/0002`, `entities/{layanan,surat}`.

## [2026-12-18] sync | Disk privat berkas pengajuan, revisi per layanan, test auth bersih

Sumber: commit `b7045d2` (T2), `fb463a8` (B4), `032ef23` (S3 + T3), perubahan `CLAUDE.md` dan
`.claude/settings.json` (deny-read `storage/app/private/pengajuan/**`, `ask` untuk perintah pindah berkas).

- Baru: `decisions/0003-berkas-pengajuan-di-disk-privat`.
- `analyses/2026-12-18-audit-awal`: S3, B4, T2, T3 selesai. **Temuan baru S6 (Tinggi):** "Lupa kata
  sandi" mengganti password cukup dengan username + nama lengkap, terbuka menunggu keputusan.
- `entities/{dokumen,surat,pengajuan,layanan,user}`, `concepts/{penerbitan-surat,verifikasi-dan-revisi-dokumen,alur-pengajuan-publik,testing}`,
  `layanan/*`, `overview`, `index`: disk `pengajuan`, `folderBerkas()`, route berkas admin, auth tanpa
  fitur email, status test 62 lulus/0 gagal.
- Dicek, tidak berubah (`updated` dinaikkan): `concepts/status-pengajuan`, `decisions/{0001,0002}`, `entities/berita`.

## [2026-12-18] sync | Hapus reset kata sandi mandiri, halaman Ubah Kata Sandi

Sumber: commit `5edf043` (fix S6), keputusan pemilik: hapus "Lupa kata sandi", tetap sediakan ubah
kata sandi. Perintah `pengajuan:pindahkan-berkas` dijalankan di mesin dev (16 berkas, 0 gagal).

- `analyses/2026-12-18-audit-awal`: S6 selesai.
- `entities/user`: tidak ada reset mandiri; halaman `admin.password.*`; cara pemulihan super admin.
- `concepts/testing`: `LupaKataSandiTest`, `PasswordUpdateTest` baru, status 70 lulus/0 gagal.
- `overview`, `concepts/design-system`, `index`, `decisions/0003`: disesuaikan.
- Dicek, tidak berubah (`updated` dinaikkan): `concepts/{alur-pengajuan-publik,status-pengajuan}`, `decisions/0002`.
