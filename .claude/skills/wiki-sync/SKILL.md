---
name: wiki-sync
description: Sinkronkan LLM wiki (docs/wiki) dengan perubahan kode. Pakai setelah mengubah perilaku, skema database, route, alur layanan/status/surat, otorisasi, atau aturan bisnis, dan sebelum menyatakan pekerjaan selesai.
argument-hint: "[ref git opsional, mis. HEAD~1 atau nama branch]"
---

# Sync wiki dengan kode

Rentang perubahan: $ARGUMENTS (kosong = perubahan yang belum di-commit).

1. Kumpulkan perubahan:
   - Kosong: `git status --short`, `git diff`, `git diff --staged`.
   - Ada ref: `git diff <ref>` dan `git log --oneline <ref>..HEAD`.
2. Cari halaman terdampak:
   - `grep -rl "<path file yang berubah>" docs/wiki` (cocokkan dengan `sources` di frontmatter).
   - Halaman konsep yang terkait meski tidak mencantumkan file itu (mis. perubahan status →
     `concepts/status-pengajuan.md`; layanan baru → `entities/layanan.md`, `layanan/`).
3. Perbarui isi halaman agar sesuai kode sekarang. Perbarui `sources` (tambah/hapus file) dan
   `updated` ke tanggal hari ini. Halaman yang ditandai basi oleh `npm run wiki:lint` tetapi isinya
   tetap benar cukup dinaikkan `updated`-nya (pakai jam bila di hari yang sama). Buat halaman baru
   untuk entitas/alur baru dan daftarkan di `index.md`.
4. Jika perubahan memperbaiki temuan di `docs/wiki/analyses/2026-12-18-audit-awal.md` (atau
   analisis lain), ubah statusnya menjadi `selesai (YYYY-MM-DD)` beserta ringkasan perbaikannya.
5. Jika perubahan adalah keputusan arsitektur (pola baru, library baru, perubahan skema besar),
   buat ADR `docs/wiki/decisions/NNNN-<judul>.md`.
6. Tambah entri `## [YYYY-MM-DD] sync | <judul perubahan>` di `docs/wiki/log.md`.
7. Jalankan `npm run wiki:lint`; perbaiki error.

Jangan menulis ulang halaman yang tidak terdampak. Perubahan murni formatting/refactor tanpa
perubahan perilaku cukup memperbarui `sources` jika path berubah.
