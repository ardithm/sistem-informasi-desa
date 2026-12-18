---
name: wiki-ingest
description: Masukkan sumber baru ke LLM wiki proyek (docs/wiki). Pakai saat pengguna menambah file ke docs/raw/, meminta mendokumentasikan area kode, atau menyampaikan aturan bisnis/keputusan yang perlu diingat lintas sesi.
argument-hint: <path di docs/raw/, path kode, atau topik>
---

# Ingest ke wiki

Sumber: $ARGUMENTS

Ikuti `docs/wiki/SCHEMA.md` (baca dulu jika belum dibaca di sesi ini).

1. **Baca sumber sampai tuntas.**
   - File di `docs/raw/`: jangan ubah file itu. Untuk dokumen bergambar, baca teks dulu lalu
     lihat gambar secara terpisah.
   - Area kode: baca file terkait dan pemanggilnya (route, controller, model, view, test).
   - Hasil diskusi: rangkum apa yang dikatakan pengguna, minta konfirmasi bila ragu.
2. **Laporkan 3–5 poin penting** ke pengguna. Jika ada yang ambigu atau bertentangan dengan
   wiki, tanyakan sebelum menulis.
3. **Tulis ringkasan sumber** (hanya untuk file `docs/raw/`): `docs/wiki/sources/<nama-file>.md`,
   `type: source`, `sources: [docs/raw/<file>]`.
4. **Perbarui halaman terkait** di `entities/`, `layanan/`, `concepts/`, `decisions/`.
   Buat halaman baru bila ada entitas/konsep yang belum punya halaman. Perbarui `sources` dan
   `updated` di frontmatter setiap halaman yang disentuh.
5. **Catat kontradiksi** secara eksplisit di halaman terkait (beri tanggal), jangan dihapus diam-diam.
6. **Perbarui `docs/wiki/index.md`** untuk setiap halaman baru.
7. **Tambah entri di `docs/wiki/log.md`**: `## [YYYY-MM-DD] ingest | <judul>` + daftar halaman yang berubah.
8. Jalankan `npm run wiki:lint` dan perbaiki error yang muncul.

Akhiri dengan ringkasan singkat: halaman dibuat/diubah, kontradiksi, pertanyaan terbuka.
