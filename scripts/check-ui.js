// Checks that pages follow the user's theme color and text size (Profile > My Preferences).
// It only reads files; nothing is changed.
//
//   npm run check:ui                      whole app
//   npm run check:ui -- --changed         only files not yet committed
//   npm run check:ui -- resources/views/pages/wos      only these files / folders
//   npm run check:ui -- --color           colors only   (--font: text sizes only)
//   npm run check:ui -- --all             print every finding, including "review" ones
//
// The full list is always written to storage/logs/ui-check.txt.
// Exit code 1 = there is something to fix.
// A color or size that is meant to stay as it is: put  ui-check-ignore  in a comment
// on that line or on the line above.

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const args = process.argv.slice(2);
const flag = name => args.includes(`--${name}`);
const onlyPaths = args.filter(a => !a.startsWith('--'))
    .map(a => path.relative(root, path.resolve(root, a)).replace(/\\/g, '/'));
const checkColor = !flag('font') || flag('color');
const checkFont = !flag('color') || flag('font');

const walk = (dir, out = []) => {
    if (!fs.existsSync(dir)) return out;
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, e.name);
        e.isDirectory() ? walk(p, out) : out.push(p);
    }
    return out;
};
const rel = f => path.relative(root, f).replace(/\\/g, '/');
const read = f => fs.readFileSync(path.join(root, f), 'utf8');

/* ------------------------------------------------------------------ which files */

// Old copies and folders that are not part of the running app.
const IGNORED = /copy|bckup|backup|\bbck|_ori[./_]|\.bak|_bak|bak\.blade|blade_|blade2|\.blade[A-Z0-9]|\d{2}_\d{2}_\d{4}|[-_]old[./_-]|old-components|\.min\.|^resources\/views\/vendor\/|^public\/vendor\/|voucher_das/i;
// Pages shown without a logged-in user's preferences.
const NO_PREFERENCE = /^resources\/views\/auth\/|sky-auth|authentication|my-page\/auth-layout|tenancy\/verify-|^resources\/views\/(policy|terms)/;
// Pages captured by a screenshot library, which can't read theme variables (text sizes are still checked).
const NO_THEME_COLOR = /report-vpl\/partials\/|pages\/stos\/stoall/;

const sourceFiles = ['resources/views', 'resources/css', 'resources/js', 'public/assets']
    .flatMap(d => walk(path.join(root, d))).map(rel)
    .filter(f => /\.(php|js|css)$/.test(f) && !IGNORED.test(f));

// Views rendered into email, PDF or Excel (and everything they include). Variables and rem don't work there.
function findDocumentViews() {
    const views = walk(path.join(root, 'resources/views')).map(rel).filter(f => f.endsWith('.blade.php'));
    const byName = new Map(views.map(f => [f.slice('resources/views/'.length, -'.blade.php'.length).replace(/\//g, '.'), f]));
    const found = new Set();
    const add = name => byName.has(name) && found.add(name);

    for (const f of ['app', 'routes'].flatMap(d => walk(path.join(root, d))).map(rel)) {
        if (!f.endsWith('.php')) continue;
        const text = read(f);
        const mailClass = /\/(Mail|Exports|Notifications)\//.test(f);
        for (const m of text.matchAll(/(?:loadView|loadview|->markdown|Mail::send|Mail::queue|\bview:|\bmarkdown:|['"]view['"]\s*=>)\s*\(?\s*([^;]{0,200})/g)) {
            for (const q of m[1].matchAll(/['"]([\w\-.]+)['"]/g)) add(q[1]);
        }
        if (mailClass) for (const q of text.matchAll(/view\(\s*['"]([\w\-.]+)['"]/g)) add(q[1]);
    }
    const queue = [...found];
    while (queue.length) {
        const text = read(byName.get(queue.pop()));
        const refs = [...text.matchAll(/@(?:include|includeIf|includeWhen|includeUnless|includeFirst|extends|component|each)\s*\([^'"\n]*(?:[^'"\n]*,\s*)?['"]([\w\-.]+)['"]/g)].map(m => m[1])
            .concat([...text.matchAll(/<x-([\w\-.]+)/g)].map(m => `components.${m[1]}`));
        for (const r of refs) if (byName.has(r) && !found.has(r)) { found.add(r); queue.push(r); }
    }
    const set = new Set([...found].map(n => byName.get(n)));
    for (const f of views) if (/^resources\/views\/emails?\/|pdf|sendemail/i.test(f)) set.add(f);
    return set;
}

// A full HTML page of its own (not inside the app layout) never gets the user's preferences.
const isStandalone = (f, text) => f !== 'resources/views/layouts/app.blade.php' && f.endsWith('.php') && (
    /<x-(authentication|guest)-layout/i.test(text) ||
    (/^\s*(<!doctype|<html[\s>])/im.test(text) && !/<x-app-layout|@extends\(\s*['"]layouts\.app/.test(text))
);

let targets = sourceFiles;
if (flag('changed')) {
    const git = a => execFileSync('git', a, { cwd: root, maxBuffer: 1 << 26 }).toString().split('\n').filter(Boolean);
    const changed = new Set([...git(['diff', '--name-only', 'HEAD']), ...git(['ls-files', '--others', '--exclude-standard'])]);
    targets = targets.filter(f => changed.has(f));
}
if (onlyPaths.length) targets = targets.filter(f => onlyPaths.some(p => f === p || f.startsWith(`${p.replace(/\/$/, '')}/`)));

/* ------------------------------------------------------------------ color rules */

// Known app / Tailwind blues -> the theme shade to use instead.
const SHADES = {
    e3f3ff: 50, d1ecff: 100, b6e1ff: 200, a0d7ff: 300, '7bc8ff': 400, '67bfff': 500, '56b1f3': 600,
    '3193da': 700, '1c71ae': 800, '124d79': 900, '0b324f': 950,
    eff6ff: 50, dbeafe: 100, bfdbfe: 200, '93c5fd': 300, '60a5fa': 400, '3b82f6': 600, '2563eb': 700,
    '1d4ed8': 800, '1e40af': 900, '1e3a8a': 900,
    f0f9ff: 50, e0f2fe: 100, bae6fd: 200, '7dd3fc': 300, '38bdf8': 500, '0ea5e9': 700, '0284c7': 700,
    '0369a1': 800, '075985': 900, '06b6d4': 700, '0e7490': 800, '67e8f9': 300, '22d3ee': 500, '0891b2': 700,
    eef2ff: 50, e0e7ff: 100, c7d2fe: 200, a5b4fc: 300, '818cf8': 500, '6366f1': 600, '4f46e5': 700, '4338ca': 800,
};
const hsl = (r, g, b) => {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, c = max - min;
    if (!c) return { h: 0, s: 0, l, c };
    const h = max === r ? ((g - b) / c) % 6 : max === g ? (b - r) / c + 2 : (r - g) / c + 4;
    return { h: (h * 60 + 360) % 360, s: c / (1 - Math.abs(2 * l - 1)), l, c };
};
const hexOf = rgb => rgb.map(n => n.toString(16).padStart(2, '0')).join('');
const shadeOf = rgb => {
    const known = SHADES[hexOf(rgb)];
    if (known !== undefined) return known;
    const x = hsl(...rgb);
    if (x.h >= 195 && x.h <= 235 && x.s >= 0.6 && x.l > 0.85 && x.l <= 0.972 && x.c >= 0.04) return x.l > 0.94 ? 50 : x.l > 0.9 ? 100 : 200;
    if (!(x.h >= 185 && x.h <= 250 && x.s >= 0.55 && x.c >= 0.25 && x.l >= 0.2 && x.l <= 0.9)) return null;
    const l = x.l * 100;
    return l > 83 ? 200 : l > 77 ? 300 : l > 69 ? 400 : l > 60 ? 600 : l > 45 ? 700 : l > 33 ? 800 : 900;
};
const isOtherHue = rgb => {
    const x = hsl(...rgb);
    return x.s >= 0.55 && x.c >= 0.25 && x.l >= 0.2 && x.l <= 0.85 && (x.h < 175 || x.h > 252);
};
const HEX = /#([0-9a-fA-F]{8}|[0-9a-fA-F]{6})(?![0-9a-fA-F])/g;
const RGB = /rgba?\(\s*(\d{1,3})\s*(?:,\s*|\s+|_)(\d{1,3})\s*(?:,\s*|\s+|_)(\d{1,3})\s*(?:[,/_]\s*([\d.]+%?)\s*)?\)/g;
const parseHex = h => [0, 2, 4].map(i => parseInt(h.slice(i, i + 2), 16));
const percent = (value, perUnit) => `${+(value * perUnit).toFixed(1)}%`;
const colorsIn = text => [
    ...[...text.matchAll(HEX)].map(m => ({ at: m.index, text: m[0], rgb: parseHex(m[1]),
        alpha: m[1].length === 8 ? percent(parseInt(m[1].slice(6), 16), 100 / 255) : null })),
    ...[...text.matchAll(RGB)].map(m => ({ at: m.index, text: m[0], rgb: [+m[1], +m[2], +m[3]],
        alpha: m[4] === undefined ? null : m[4].endsWith('%') ? m[4] : percent(parseFloat(m[4]), 100) })),
];
// what to type instead: the theme variable (old color as fallback), keeping any transparency
const themed = (shade, c, arbitrary) => {
    let v = `var(--color-sky-${shade}, #${hexOf(c.rgb)})`;
    if (c.alpha !== null) v = `color-mix(in srgb, ${v} ${c.alpha}, transparent)`;
    return arbitrary ? v.replace(/ /g, '_') : v;   // inside a Tailwind [..] class
};
// Colors that carry a meaning: statuses, file types, palettes, saved color values.
const MEANING = /e5eeff|2149b3|status|toast-info|icon-info|\.ma-ft-|ga-ev|--ga-|buttons-(csv|excel|pdf)|priority|severity|type=["']color|value=["']#|color_hex|\.val\(|colorpicker|swatch|palette|COLORS\s*=|theme-color|%23/i;
const DECLARATION = /(?:^|[\s;{"'`(])(?:-webkit-)?(?:color|background(?:-color|-image)?|border(?:-[a-z]+)*|box-shadow|text-shadow|outline(?:-color)?|fill|stroke|accent-color|caret-color|--[a-zA-Z0-9-]+)\s*:\s*[^;"'`{}]*$/;
const BRAND = /^(1877f2|0a66c2|2d8cff|4285f4|5865f2|229ed9|0088cc|1da1f2|0077b5|2b579a|0078d4|6264a7|00aff0|1a73e8)$/;
const SWAL = /(confirm|cancel|deny)ButtonColor\s*:\s*[^,]*?['"]$/;
const FALLBACK = /(var\(\s*--[\w-]+\s*,[\s_]*|themeColor\(\s*\d+\s*,\s*['"])$/;
// cyan is the one blue-looking Tailwind family that does not follow the theme (usually a category color)
const CYAN = /(?<![\w-])(?:bg|text|border|ring|from|via|to|fill|stroke|outline|shadow|divide|accent|decoration)-cyan-\d{2,3}/g;

/* ------------------------------------------------------------------ checks */

const GROUPS = {
    size: ['FIX', 'Text size in px (does not grow with the text size setting)'],
    color: ['FIX', 'Typed-in blue (does not follow the theme color)'],
    document: ['FIX', 'Theme variable or rem in an email / PDF / Excel view (will not render)'],
    review: ['REVIEW', 'Blue that may be on purpose (status, chart, multi-color, script value)'],
    script: ['INFO', 'Text size set by a script, such as a chart label (stays the same size)'],
};
const found = Object.fromEntries(Object.keys(GROUPS).map(k => [k, []]));
const remOf = px => `${+(px / 16).toFixed(5)}rem`;
const add = (group, f, line, what, hint = '') => found[group].push({ f, line, what, hint });
const ignored = (lines, i) => lines[i].includes('ui-check-ignore') || (i > 0 && lines[i - 1].includes('ui-check-ignore'));
// minified files put everything on one line; judge them one whole rule at a time
const segments = line => (line.length > 400 ? line.split(/(?<=\})/) : [line]);

const documentViews = findDocumentViews();
let checked = 0, skipped = 0;

for (const f of targets) {
    const text = read(f);
    const lines = text.split('\n');

    if (documentViews.has(f)) {
        lines.forEach((line, i) => {
            if (ignored(lines, i)) return;
            for (const m of line.matchAll(/var\(--(?:color-[\w-]+|accent-rgb)|themeColor\(|(?:font-size\s*:\s*|text-\[)\d*\.?\d+rem/g)) {
                add('document', f, i + 1, m[0]);
            }
        });
        checked++;
        continue;
    }
    if (NO_PREFERENCE.test(f) || isStandalone(f, text)) { skipped++; continue; }
    checked++;

    const base = f.endsWith('.js') ? 'js' : f.endsWith('.css') ? 'css' : 'markup';
    let zone = base;
    lines.forEach((line, i) => {
        if (/<style[\s>]/.test(line)) zone = 'css';
        if (/<script(?![^>]*src=)[\s>]/.test(line)) zone = 'js';
        const here = zone;
        if (/<\/style>|<\/script>/.test(line)) zone = base;
        if (ignored(lines, i)) return;
        const n = i + 1;

        if (checkFont) {
            for (const m of line.matchAll(/text-\[(?:length:)?(\d*\.?\d+)px\]/g)) add('size', f, n, m[0], `text-[${remOf(m[1])}]`);
            for (const m of line.matchAll(/(?<![\w-])(?:font-size|font|--text-(?:xs|sm|smm|base|lg|xl)|--sb-fs)\s*:\s*[^;"'`{}<>\]]*/g)) {
                const px = m[0].match(/(\d*\.?\d+)px/);
                if (px && +px[1] > 0) add('size', f, n, m[0].trim().slice(0, 60), `use ${remOf(px[1])}`);
            }
            for (const m of line.matchAll(/(?:fontSize['"]?\s*[:=]\s*|['"]font-size['"]\s*,\s*)['"`]\d*\.?\d+px/g)) add('script', f, n, m[0]);
        }

        if (!checkColor || NO_THEME_COLOR.test(f)) return;
        // the theme scales themselves
        if (/--color-sky-\d+\s*:|--accent-rgb\s*:/.test(line)) return;
        const near = lines.slice(Math.max(0, i - 2), i + 3).join('\n');

        for (const part of segments(line)) {
            // beside other strong colors, a blue is probably one of a set. Stylesheets: same rule only.
            const mixed = colorsIn(here === 'css' ? part : near).some(c => isOtherHue(c.rgb));
            for (const c of colorsIn(part)) {
                const before = part.slice(0, c.at);
                const shade = shadeOf(c.rgb);
                // not blue, already a fallback, a company's own color, or an HTML entity like &#128196;
                if (shade === null || FALLBACK.test(before) || BRAND.test(hexOf(c.rgb)) || part[c.at - 1] === '&') continue;
                if (/gradient=["'][^"']*$/.test(before)) continue;
                const arbitrary = /-\[[^\s\]"']*$/.test(before);
                const styled = arbitrary || DECLARATION.test(before) || here === 'css';
                // popup buttons should always follow the theme: blue is never a status color there
                const fix = (SWAL.test(before) || (styled && !mixed && !MEANING.test(part)))
                    && !part.slice(c.at + c.text.length).startsWith('${');
                add(fix ? 'color' : 'review', f, n, c.text, themed(shade, c, arbitrary));
            }
            for (const m of part.matchAll(CYAN)) add('review', f, n, m[0], m[0].replace('cyan', 'blue'));
        }
    });
}

/* ------------------------------------------------------------------ output */

const where = x => `${x.f}:${x.line}  ${x.what}${x.hint ? `  ->  ${x.hint}` : ''}`;
const shown = Object.keys(GROUPS).filter(k => (k === 'size' || k === 'script' ? checkFont : k === 'document' || checkColor));
const report = [];
console.log(`Checked ${checked} files (${skipped} public / standalone pages skipped)\n`);

for (const k of shown) {
    const [level, title] = GROUPS[k];
    const list = found[k];
    const perFile = new Map();
    list.forEach(x => perFile.set(x.f, (perFile.get(x.f) || 0) + 1));
    console.log(`[${level}] ${title}: ${list.length}${list.length ? ` in ${perFile.size} files` : ''}`);
    report.push(`\n[${level}] ${title}: ${list.length}`, ...list.map(where));

    if (!list.length) continue;
    if (flag('all') || (level === 'FIX' && list.length <= 30)) {
        list.forEach(x => console.log(`    ${where(x)}`));
    } else {
        const top = [...perFile].sort((a, b) => b[1] - a[1]);
        const limit = level === 'FIX' ? 15 : 5;
        top.slice(0, limit).forEach(([f, count]) => console.log(`    ${String(count).padStart(4)}  ${f}`));
        if (top.length > limit) console.log(`          ...and ${top.length - limit} more files`);
    }
}

const reportPath = path.join(root, 'storage/logs/ui-check.txt');
fs.mkdirSync(path.dirname(reportPath), { recursive: true });
fs.writeFileSync(reportPath, report.join('\n').trim() + '\n');

const toFix = shown.filter(k => GROUPS[k][0] === 'FIX').reduce((sum, k) => sum + found[k].length, 0);
console.log(`\n${toFix ? `${toFix} to fix.` : 'Nothing to fix.'} Full list: storage/logs/ui-check.txt`);
process.exitCode = toFix ? 1 : 0;
