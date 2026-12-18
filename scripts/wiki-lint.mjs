#!/usr/bin/env node
// Mechanical health check for docs/wiki (see docs/wiki/SCHEMA.md).
// Errors (exit 1): bad frontmatter, broken links, missing sources, page not in index, bad log headings.
// Warnings: orphan pages, pages whose sources changed after `updated`.
// No dependencies; run with `npm run wiki:lint`.

import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const WIKI = join(ROOT, 'docs', 'wiki');
const SPECIAL = new Set(['SCHEMA.md', 'index.md', 'log.md']);
const TYPES = new Set(['overview', 'entity', 'layanan', 'concept', 'decision', 'source', 'analysis']);
const LOG_OPS = 'init|ingest|query|lint|sync|decision|schema';
const DATE = /^\d{4}-\d{2}-\d{2}( \d{2}:\d{2})?$/;

const errors = [];
const warnings = [];
const rel = (p) => relative(ROOT, p);

function walk(dir) {
    return readdirSync(dir).flatMap((name) => {
        const full = join(dir, name);
        if (statSync(full).isDirectory()) return walk(full);
        return name.endsWith('.md') ? [full] : [];
    });
}

function parseFrontmatter(text) {
    if (!text.startsWith('---\n')) return null;
    const end = text.indexOf('\n---', 4);
    if (end === -1) return null;
    const data = {};
    let lastKey = null;
    for (const line of text.slice(4, end).split('\n')) {
        const item = line.match(/^\s+-\s+(.*)$/);
        if (item && lastKey) {
            if (!Array.isArray(data[lastKey])) data[lastKey] = [];
            data[lastKey].push(unquote(item[1]));
            continue;
        }
        const kv = line.match(/^([A-Za-z_][\w-]*):\s*(.*?)\s*(#.*)?$/);
        if (!kv) continue;
        lastKey = kv[1];
        const value = kv[2];
        if (value.startsWith('[') && value.endsWith(']')) {
            data[lastKey] = value.slice(1, -1).split(',').map((v) => unquote(v.trim())).filter(Boolean);
        } else {
            data[lastKey] = value === '' ? [] : unquote(value);
        }
    }
    return data;
}

function unquote(v) {
    return v.replace(/^["'](.*)["']$/, '$1');
}

// Remove fenced code blocks and inline code so example links are not checked.
function stripCode(text) {
    return text.replace(/```[\s\S]*?```/g, '').replace(/`[^`\n]*`/g, '');
}

function links(text) {
    const out = [];
    const re = /\[[^\]]*\]\(([^)\s]+)\)/g;
    let m;
    while ((m = re.exec(stripCode(text)))) out.push(m[1]);
    return out;
}

function git(args) {
    try {
        return execFileSync('git', args, { cwd: ROOT, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
    } catch {
        return null;
    }
}

const pages = walk(WIKI);
const inbound = new Map(pages.map((p) => [p, new Set()]));
const meta = new Map();

for (const page of pages) {
    const text = readFileSync(page, 'utf8');
    const name = rel(page);
    const isSpecial = SPECIAL.has(relative(WIKI, page));

    if (!isSpecial) {
        const fm = parseFrontmatter(text);
        if (!fm) {
            errors.push(`${name}: frontmatter YAML tidak ada`);
        } else {
            for (const key of ['title', 'type', 'updated']) {
                if (!fm[key] || Array.isArray(fm[key])) errors.push(`${name}: frontmatter '${key}' kosong`);
            }
            if (fm.type && !TYPES.has(fm.type)) errors.push(`${name}: type '${fm.type}' tidak dikenal`);
            if (fm.updated && !DATE.test(fm.updated)) errors.push(`${name}: updated '${fm.updated}' bukan YYYY-MM-DD atau YYYY-MM-DD HH:MM`);
            const sources = Array.isArray(fm.sources) ? fm.sources : [];
            for (const src of sources) {
                if (!existsSync(join(ROOT, src))) errors.push(`${name}: sumber hilang '${src}'`);
            }
            meta.set(page, { updated: fm.updated, sources });
        }
    }

    for (const href of links(text)) {
        if (/^[a-z]+:/i.test(href) || href.startsWith('#')) continue;
        const target = resolve(dirname(page), decodeURIComponent(href.split('#')[0]));
        if (!existsSync(target)) {
            errors.push(`${name}: link rusak '${href}'`);
        } else if (inbound.has(target) && target !== page) {
            inbound.get(target).add(page);
        }
    }
}

// Every regular page must be listed in index.md; warn on pages only reachable from the index.
const index = join(WIKI, 'index.md');
for (const page of pages) {
    if (SPECIAL.has(relative(WIKI, page))) continue;
    const from = inbound.get(page);
    if (!from.has(index)) errors.push(`${rel(page)}: tidak terdaftar di docs/wiki/index.md`);
    const others = [...from].filter((p) => p !== index);
    if (others.length === 0) warnings.push(`${rel(page)}: yatim (tidak ditautkan halaman lain selain index)`);
}

// log.md headings must follow the grep-able format.
const logPath = join(WIKI, 'log.md');
if (existsSync(logPath)) {
    const re = new RegExp(`^## \\[\\d{4}-\\d{2}-\\d{2}\\] (${LOG_OPS}) \\| \\S`);
    readFileSync(logPath, 'utf8').split('\n').forEach((line, i) => {
        if (line.startsWith('## ') && !re.test(line)) {
            errors.push(`docs/wiki/log.md:${i + 1}: format judul entri salah: "${line}"`);
        }
    });
}

// Staleness. A page was last verified at the later of its own last commit and its `updated`
// value (`YYYY-MM-DD` = start of that day, or `YYYY-MM-DD HH:MM` local time). It is a stale
// candidate when a source has a commit after that moment, ignoring formatting-only `style:`
// commits, or when a source has uncommitted changes while the page is untouched.
// To acknowledge a page that is still correct, bump `updated` (with a time if on the same day).
if (git(['rev-parse', '--is-inside-work-tree'])) {
    const dirty = new Set(
        (git(['status', '--porcelain', '--untracked-files=all']) || '')
            .split('\n')
            .filter(Boolean)
            .map((l) => l.slice(3).split(' -> ').pop()),
    );
    const cache = new Map();
    // Last commit of a path as [unix seconds, YYYY-MM-DD, short hash], or null if none.
    const lastCommit = (path, extra = []) => {
        const key = `${path}\0${extra.join(' ')}`;
        if (!cache.has(key)) {
            const out = (git(['log', '-1', '--format=%ct %cs %h', ...extra, '--', path]) || '').trim();
            cache.set(key, out ? out.split(' ') : null);
        }
        return cache.get(key);
    };
    const IGNORE_STYLE = ['-E', '--invert-grep', '--grep=^style(\\(.*\\))?!?:'];

    for (const [page, { updated, sources }] of meta) {
        const name = rel(page);
        if (dirty.has(name)) continue; // page is being edited right now
        const pageCommit = lastCommit(name);
        const updatedAt = updated ? Date.parse(updated.replace(' ', 'T')) / 1000 : 0;
        const verifiedAt = Math.max(pageCommit ? Number(pageCommit[0]) : 0, updatedAt || 0);

        for (const src of sources) {
            if (!existsSync(join(ROOT, src))) continue;
            if (dirty.has(src)) {
                warnings.push(`${name}: '${src}' berubah (belum di-commit) tapi halaman belum disentuh`);
                continue;
            }
            const srcCommit = lastCommit(src, IGNORE_STYLE);
            if (srcCommit && Number(srcCommit[0]) > verifiedAt) {
                warnings.push(`${name}: basi? '${src}' berubah di ${srcCommit[2]} (${srcCommit[1]}) setelah halaman terakhir diverifikasi`);
            }
        }
    }
}

for (const e of errors) console.log(`ERROR ${e}`);
for (const w of warnings) console.log(`WARN  ${w}`);
console.log(`\nwiki-lint: ${pages.length} halaman, ${errors.length} error, ${warnings.length} warning`);
process.exit(errors.length ? 1 : 0);
