# Index wiki

Katalog semua halaman. Baca ini dulu, lalu buka halaman yang relevan.
Aturan wiki: [SCHEMA.md](SCHEMA.md). Riwayat perubahan: [log.md](log.md).

## Gambaran

- [Gambaran besar sistem](overview.md) — aktor, modul, stack, peta kode, model data.

## Entitas

- [Pengajuan](entities/pengajuan.md) — entitas inti; field, format nomor pengajuan, relasi detail per layanan.
- [Penduduk](entities/penduduk.md) — data warga; NIK sebagai kunci verifikasi; nonaktifkan vs hapus.
- [Layanan](entities/layanan.md) — 4 kode layanan yang di-hardcode; cara menambah layanan baru.
- [Dokumen](entities/dokumen.md) — lampiran warga, status verifikasi, aturan unggah dan lokasi file.
- [Surat](entities/surat.md) — surat terbit; format nomor surat dan path PDF.
- [User & peran](entities/user.md) — login username, role super_admin/admin/petugas, middleware, seeder super admin.
- [Berita](entities/berita.md) — artikel desa; slug, draft/published, aturan tampil publik.

## Layanan surat

- [Surat Keterangan Domisili (SKD)](layanan/domisili.md) — field, dokumen, route, session, test.
- [Surat Pengantar KTP (SKTP)](layanan/pengantar-ktp.md) — keperluan_ktp enum; pertanyaan soal KTP baru.
- [Surat Pengantar KK (SKKK)](layanan/pengantar-kk.md) — nomor_kk; anggota keluarga belum didata.
- [Surat Keterangan Tidak Mampu (SKTM)](layanan/sktm.md) — penghasilan & jumlah anggota keluarga.

## Konsep & alur

- [Alur pengajuan publik](concepts/alur-pengajuan-publik.md) — pola 5 langkah per layanan, session, cek status.
- [Status pengajuan](concepts/status-pengajuan.md) — state machine, transisi, siapa pemicunya.
- [Verifikasi & revisi dokumen](concepts/verifikasi-dan-revisi-dokumen.md) — siklus admin ↔ warga untuk dokumen bermasalah.
- [Penerbitan surat](concepts/penerbitan-surat.md) — langkah terbitkan PDF, template, placeholder identitas desa.
- [Design system & frontend](concepts/design-system.md) — token `adm-*`, layout, Alpine, navigasi admin.
- [Testing](concepts/testing.md) — syarat MySQL, pola test, masalah yang diketahui.

## Keputusan (ADR)

- [ADR 0001: Adopsi LLM Wiki](decisions/0001-adopsi-llm-wiki.md) — kenapa dan bagaimana wiki ini dipakai.
- [ADR 0002: Akses pengajuan publik berbasis session](decisions/0002-akses-pengajuan-publik-berbasis-session.md) — perbaikan IDOR & bypass NIK; aturan wajib untuk route publik baru.
- [ADR 0003: Berkas pengajuan di disk privat](decisions/0003-berkas-pengajuan-di-disk-privat.md) — dokumen warga & PDF surat di disk `pengajuan`, route berkas, perintah pindah berkas.

## Analisis

- [Temuan audit awal](analyses/2026-12-18-audit-awal.md) — keamanan, bug, tech debt dengan status per temuan (S1–S3, B1–B4, T2–T5 selesai; S6 lupa kata sandi masih terbuka).

## Sumber

Belum ada sumber mentah yang di-ingest. Tambahkan file ke `docs/raw/` lalu jalankan `/wiki-ingest`.
