---
title: Design system & frontend
type: concept
tags: [frontend, tailwind, ui]
sources:
  - tailwind.config.js
  - tokens.json
  - resources/css/app.css
  - resources/js/app.js
  - resources/js/admin-navigation.js
  - resources/views/layouts/public.blade.php
  - resources/views/layouts/app.blade.php
  - vite.config.js
updated: 2026-12-18 21:50
---

# Design system & frontend

Frontend server-rendered: Blade + Tailwind CSS 3 + Alpine.js, dibundel Vite
(`resources/css/app.css`, `resources/js/app.js`).

## Token warna

Semua halaman (publik dan admin) memakai token **`adm-*`** dari `tailwind.config.js`
("Admin Design Guide"): kanvas terang `adm-canvas`, aksen biru `adm-primary`, sidebar gelap
`adm-sidebar*`, hierarki teks `adm-text-main/body/muted`, dan pasangan status
`adm-{green,blue,amber,rose,purple}-{bg,fg}`.

Token lama "Legacy Dark Theme" (`iris-gleam`, `obsidian`, `cloud`, dst.) masih terdaftar dan
didokumentasikan di `tokens.json`, tetapi hampir tidak dipakai (±7 pemakaian vs ±2.400 untuk
`adm-*`). Untuk UI baru gunakan `adm-*`; jangan menulis hex langsung di Blade.

Panduan desain sumber (`deisgn_admin.md` di komentar config) tidak ada di repo — simpan di
`docs/raw/` jika ditemukan.

Warna badge status di halaman status warga (`public/status-hasil.blade.php`): `selesai` hijau,
`ditolak` rose, selain itu amber. View admin bisa berbeda — cek view terkait sebelum menambah
status baru, dan pertimbangkan satu komponen Blade badge bersama.

## Tipografi

`font-sans` Inter, `font-display` DM Serif Display, `font-mono` Roboto Mono — dimuat dari
Google Fonts lewat `@import` di `app.css`.

## Layout

| Area | Layout | Cara pakai |
|---|---|---|
| Publik | `layouts/public.blade.php` | `@extends('layouts.public')` |
| Admin | `layouts/app.blade.php` (+ `navigation`) | `<x-app-layout>` |
| Login | `layouts/guest.blade.php` | `<x-guest-layout>` |
| Surat PDF | tanpa layout, CSS inline untuk dompdf | lihat [penerbitan surat](penerbitan-surat.md) |

## JavaScript

- Alpine.js global (`window.Alpine`), `[x-cloak]` disembunyikan via CSS.
- `admin-navigation.js`: navigasi admin tanpa full reload (fetch halaman, tukar konten,
  View Transitions API jika ada, progress bar `#admin-progress-bar`, re-init Alpine,
  menangani back/forward). Script/komponen baru di admin harus tahan di-init ulang.
- Animasi scroll: elemen `.reveal` mendapat `.reveal-active` lewat IntersectionObserver.
- `chart.js` ada di `package.json` tetapi tidak di-import dari `resources/js`.

## Build

`npm run dev` (HMR) atau `npm run build` → `public/build/` (di-gitignore).
