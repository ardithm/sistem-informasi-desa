---
name: wiki-query
description: Jawab pertanyaan tentang sistem Pelayanan Desa (alur, aturan bisnis, data, keputusan, letak kode) memakai LLM wiki di docs/wiki, diverifikasi ke kode. Pakai sebelum menelusuri codebase dari nol.
argument-hint: <pertanyaan>
---

# Query wiki

Pertanyaan: $ARGUMENTS

1. Baca `docs/wiki/index.md`, pilih halaman yang relevan, lalu baca halaman tersebut.
   Ikuti tautan antarhalaman bila perlu.
2. **Verifikasi klaim penting ke kode** (file di `sources` halaman). Kode menang: jika wiki
   salah atau basi, sebutkan, lalu perbaiki halaman itu (perbarui `updated`).
3. Jawab langsung dan ringkas, dengan rujukan ke halaman wiki dan file kode
   (`path/ke/file.php` + nama method, tanpa nomor baris).
4. Jika wiki tidak punya jawabannya, telusuri kode, jawab, lalu tawarkan
   `/wiki-ingest` untuk area tersebut.
5. Jika jawabannya hasil analisis yang berguna untuk sesi lain (perbandingan, audit, rencana),
   tawarkan menyimpannya sebagai `docs/wiki/analyses/YYYY-MM-DD-<judul>.md` (`type: analysis`),
   tambahkan ke `index.md`, dan catat `## [YYYY-MM-DD] query | <judul>` di `log.md`.
