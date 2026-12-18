# Sumber mentah (immutable)

Folder ini menampung sumber asli yang menjadi bahan wiki di `docs/wiki/`:
kebutuhan dari desa, regulasi, contoh surat fisik, catatan rapat, panduan desain,
tangkapan layar, data contoh, dan sejenisnya.

Aturan:

- **Jangan diubah setelah masuk.** LLM hanya membaca file di sini. Jika ada versi baru,
  tambahkan file baru (jangan menimpa), lalu ingest ulang.
- Nama file: `YYYY-MM-DD-judul-singkat.ext`, misalnya `2026-12-18-format-surat-domisili.pdf`.
- Gambar/lampiran pendukung masuk ke `assets/`.
- Jangan simpan data pribadi warga asli (NIK, KK, foto KTP). Samarkan dulu.
- Setelah menambah file, jalankan `/wiki-ingest docs/raw/<nama-file>` di Claude Code.

Kandidat sumber yang sudah dirujuk kode tetapi belum ada di repo:

- `design_admin.md` — panduan desain admin (dirujuk sebagai "deisgn_admin.md" di
  `tailwind.config.js`).
- Contoh fisik surat resmi desa untuk keempat layanan (acuan template PDF).
