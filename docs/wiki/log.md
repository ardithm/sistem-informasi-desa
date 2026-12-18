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
