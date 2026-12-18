---
title: "ADR 0001: Adopsi LLM Wiki untuk pengetahuan proyek"
type: decision
tags: [adr, dokumentasi, ai]
sources:
  - CLAUDE.md
  - docs/wiki/SCHEMA.md
updated: 2026-12-18 21:40
---

# ADR 0001: Adopsi LLM Wiki untuk pengetahuan proyek

- **Status:** diterima
- **Tanggal:** 2026-12-18

## Konteks

Proyek dikembangkan dengan bantuan agen AI (vibe coding). Tanpa memori bersama, setiap sesi
membaca ulang `PublicController` (±1.250 baris) dan menurunkan ulang aturan bisnis yang sama:
alur layanan, transisi status, penomoran, jebakan lingkungan. Pengetahuan dari diskusi dengan
pengguna (alasan keputusan, aturan desa) hilang setelah sesi berakhir.

## Keputusan

Memakai pola [LLM Wiki](https://gist.github.com/karpathy/442a6bf555914893e9891c11519de94f):

- `docs/raw/` — sumber mentah immutable dari manusia.
- `docs/wiki/` — pengetahuan terkompilasi yang ditulis dan dirawat LLM.
- `CLAUDE.md` + `docs/wiki/SCHEMA.md` — skema yang mengatur struktur dan workflow.
- Skill Claude Code `/wiki-ingest`, `/wiki-query`, `/wiki-sync`, `/wiki-lint`.
- `npm run wiki:lint` untuk cek mekanis, termasuk deteksi halaman basi lewat `sources`.

Penyesuaian dari pola asli untuk codebase: kode adalah sumber kebenaran yang *berubah*, jadi
ditambahkan operasi **sync** (wiki mengikuti perubahan kode) dan frontmatter `sources` +
`updated` untuk mendeteksi drift.

## Konsekuensi

- Sesi baru cukup membaca `CLAUDE.md` → `index.md` → halaman relevan.
- Ada biaya perawatan: setiap perubahan perilaku harus diikuti `/wiki-sync`
  (bagian dari definition of done di `CLAUDE.md`).
- Wiki bisa salah; aturan "kode menang" mencegah wiki menjadi sumber bug.
