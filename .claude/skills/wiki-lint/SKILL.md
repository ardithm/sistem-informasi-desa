---
name: wiki-lint
description: Periksa kesehatan LLM wiki (docs/wiki) — link rusak, halaman yatim/basi, sumber hilang, kontradiksi, klaim yang tidak cocok lagi dengan kode — lalu perbaiki yang aman.
---

# Lint wiki

1. **Cek mekanis:** jalankan `npm run wiki:lint`.
   - `ERROR` (frontmatter salah, link rusak, sumber hilang, halaman tidak ada di index,
     format log salah): perbaiki semuanya.
   - `WARN basi` (ada commit pada file sumber setelah halaman terakhir diverifikasi): baca diff
     commit yang disebut (`git show <hash> -- <file>`), perbarui halaman bila perlu. Jika isi
     halaman tetap benar, naikkan `updated` (pakai jam `YYYY-MM-DD HH:MM` bila di hari yang sama).
   - `WARN yatim`: tambahkan tautan dari halaman terkait.
2. **Cek semantik** (baca halaman, bandingkan dengan kode):
   - Kontradiksi antarhalaman.
   - Klaim yang tidak lagi cocok dengan kode (ambil sampel klaim penting di tiap halaman).
   - Konsep yang disebut di banyak halaman tetapi belum punya halaman sendiri.
   - `## Pertanyaan terbuka` yang sebenarnya sudah terjawab oleh kode atau sumber.
   - Temuan audit yang sudah diperbaiki tapi statusnya masih `terbuka`.
3. Perbaiki yang aman. Untuk yang butuh keputusan pengguna, daftarkan sebagai pertanyaan.
4. Sarankan 1–3 sumber atau pertanyaan baru yang paling menambah nilai wiki.
5. Tambah entri `## [YYYY-MM-DD] lint | <ringkasan>` di `docs/wiki/log.md`.
