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
