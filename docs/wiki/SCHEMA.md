# Skema LLM Wiki

Dokumen ini adalah aturan main wiki proyek. Polanya mengikuti
[LLM Wiki (Karpathy)](https://gist.github.com/karpathy/442a6bf555914893e9891c11519de94f),
disesuaikan untuk sebuah codebase (alasannya: [ADR 0001](decisions/0001-adopsi-llm-wiki.md)).
Manusia dan LLM menyempurnakan skema ini bersama:
kalau ada konvensi yang ternyata tidak cocok, ubah di sini dan catat di `log.md`.

## Tiga lapisan

| Lapisan | Lokasi | Siapa yang menulis | Aturan |
|---|---|---|---|
| Sumber mentah | `docs/raw/` | Manusia | **Immutable.** LLM hanya membaca, tidak pernah mengubah atau menghapus. |
| Kode | `app/`, `routes/`, `database/`, `resources/`, `tests/` | Manusia + LLM | Sumber kebenaran tentang perilaku sistem. |
| Wiki | `docs/wiki/` | LLM | Pengetahuan yang sudah dikompilasi: ringkasan, entitas, alur, keputusan, temuan. |

Prinsip utama:

1. **Kode menang.** Jika wiki bertentangan dengan kode, kode yang benar. Perbaiki wiki,
   jangan "memperbaiki" kode agar cocok dengan wiki tanpa diminta.
2. **Kompilasi sekali, rawat terus.** Pengetahuan yang sudah ditemukan (dari membaca kode,
   dokumen, atau diskusi dengan pengguna) disimpan di wiki, bukan diturunkan ulang tiap sesi.
3. **Jawaban yang bagus disimpan.** Hasil analisis/query yang berguna untuk sesi lain
   dijadikan halaman `analyses/`.
4. **Wiki bukan dokumentasi kode baris per baris.** Tulis apa yang *tidak* terlihat cepat dari
   kode: alur lintas file, aturan bisnis, alasan keputusan, jebakan, dan pertanyaan terbuka.

## Struktur direktori

```
docs/
├── raw/                  # sumber mentah, immutable (lihat docs/raw/README.md)
│   └── assets/           # gambar/lampiran dari sumber mentah
└── wiki/
    ├── SCHEMA.md         # dokumen ini
    ├── index.md          # katalog semua halaman (baca ini dulu)
    ├── log.md            # catatan kronologis append-only
    ├── overview.md       # gambaran besar sistem
    ├── entities/         # satu halaman per entitas domain (model/tabel)
    ├── layanan/          # satu halaman per jenis layanan surat
    ├── concepts/         # alur & aturan lintas entitas (state machine, otorisasi, desain)
    ├── decisions/        # ADR: NNNN-judul.md
    ├── sources/          # ringkasan satu file di docs/raw/ (dibuat saat ingest)
    └── analyses/         # jawaban query/audit yang layak disimpan: YYYY-MM-DD-judul.md
```

Nama file: `kebab-case.md`, Bahasa Indonesia, tanpa spasi. Jangan membuat folder baru tanpa
mengubah skema ini terlebih dahulu.

## Format halaman

Setiap halaman (kecuali `SCHEMA.md`, `index.md`, `log.md`) wajib punya frontmatter YAML:

```yaml
---
title: Pengajuan
type: entity          # overview | entity | layanan | concept | decision | source | analysis
tags: [domain, pengajuan]
sources:              # path relatif dari root repo yang menjadi dasar halaman ini
  - app/Models/Pengajuan.php
  - database/migrations/2026_08_22_050929_create_pengajuans_table.php
updated: 2026-12-18   # terakhir diverifikasi terhadap sumber; boleh `2026-12-18 19:30`
---
```

- `sources` dipakai `npm run wiki:lint` untuk mendeteksi halaman basi: jika ada commit pada file
  sumber setelah halaman terakhir diverifikasi (commit terakhir halaman itu, atau `updated` bila
  lebih baru), halaman ditandai perlu dicek. Commit `style:` (formatting murni) diabaikan.
- Halaman yang sudah dicek dan ternyata tetap benar: naikkan `updated`. Jika di hari yang sama,
  tambahkan jam (`YYYY-MM-DD HH:MM`) agar lebih baru dari commit sumber.
- Isi `sources` hanya file yang benar-benar dibaca. Jangan isi folder.

Isi halaman:

- Mulai dengan satu paragraf ringkas: apa ini dan kenapa penting.
- Rujuk kode dengan backtick `NamaClass::method()` atau path file. **Jangan pakai nomor
  baris** — cepat basi.
- Tautan antarhalaman memakai link markdown relatif, misalnya
  `[Pengajuan](../entities/pengajuan.md)`. Jangan pakai `[[wikilink]]` (tidak dirender di
  GitHub/IDE).
- Bedakan fakta dari kode vs. dugaan. Tandai hal yang belum pasti di bagian
  `## Pertanyaan terbuka`.
- Kontradiksi tidak dihapus diam-diam: tulis di halaman yang relevan, beri tanggal,
  lalu selesaikan bersama pengguna.
- Diagram: Mermaid (dirender GitHub dan banyak IDE).

## index.md

Katalog berorientasi isi, dikelompokkan per kategori. Satu baris per halaman:

```
- [Judul](path/relatif.md) — ringkasan satu kalimat.
```

Setiap halaman baru wajib ditambahkan ke index pada operasi yang sama.

## log.md

Append-only, entri terbaru di **bawah**. Format judul entri (jangan diubah, dipakai grep):

```
## [YYYY-MM-DD] <operasi> | <judul singkat>
```

`<operasi>` salah satu: `init`, `ingest`, `query`, `lint`, `sync`, `decision`, `schema`.
Isi entri: daftar bullet halaman yang dibuat/diubah dan alasannya.
Lima entri terakhir: `grep "^## \[" docs/wiki/log.md | tail -5`.

## Operasi

Semua operasi tersedia sebagai skill Claude Code (`.claude/skills/`).

### Ingest — `/wiki-ingest <path atau topik>`
Memasukkan sumber baru ke wiki. Sumber bisa file di `docs/raw/`, area kode
(mis. `app/Http/Controllers/Admin/LaporanController.php`), atau hasil diskusi dengan pengguna.

1. Baca sumber sampai tuntas. Untuk sumber bergambar, baca teks dulu lalu lihat gambar terpisah.
2. Sampaikan 3–5 poin penting ke pengguna dan tanyakan penekanan bila ada yang ambigu.
3. Untuk file di `docs/raw/`: buat `sources/<nama>.md` (ringkasan + poin kunci).
4. Perbarui/buat halaman entitas, layanan, dan konsep yang tersentuh. Satu sumber wajar
   menyentuh 5–15 halaman.
5. Catat kontradiksi dengan isi wiki yang sudah ada.
6. Perbarui `index.md`, tambahkan entri `ingest` di `log.md`.

### Query — `/wiki-query <pertanyaan>`
1. Baca `index.md`, buka halaman relevan.
2. Verifikasi klaim penting ke kode (kode menang).
3. Jawab dengan rujukan ke halaman wiki dan file kode.
4. Jika jawabannya berguna untuk sesi lain, tawarkan menyimpannya sebagai `analyses/`.
   Jika menemukan bahwa wiki salah, perbaiki halaman tersebut.

### Sync — `/wiki-sync`
Wajib setelah perubahan kode yang mengubah perilaku, skema DB, route, atau aturan bisnis.

1. Lihat perubahan: `git diff` (dan `git diff --staged`) atau commit terkait.
2. Cari halaman yang `sources`-nya menyentuh file yang berubah, plus halaman konsep terkait.
3. Perbarui isi, `sources`, dan `updated`. Buat halaman baru jika ada entitas/alur baru.
4. Jika perubahan memperbaiki temuan di `analyses/`, tandai temuan itu selesai.
5. Tambahkan entri `sync` di `log.md`.

### Lint — `/wiki-lint`
1. Jalankan `npm run wiki:lint` (cek mekanis: frontmatter, link rusak, halaman yatim,
   halaman tidak terdaftar di index, sumber hilang, halaman basi, format log).
2. Cek semantik: kontradiksi antarhalaman, klaim yang tidak cocok lagi dengan kode,
   konsep yang disebut berulang tapi belum punya halaman, pertanyaan terbuka yang sudah
   terjawab.
3. Perbaiki yang aman diperbaiki; laporkan sisanya. Tambahkan entri `lint` di `log.md`.

## Gaya bahasa

- Bahasa Indonesia untuk prosa; identifier kode, nama tabel, dan nilai enum ditulis apa adanya.
- Ringkas dan faktual. Tabel untuk daftar field/aturan, Mermaid untuk alur.
- Jangan menyalin blok kode panjang; rujuk lokasinya.
- Jangan menulis rahasia (isi `.env`, password produksi, token) ke wiki.
