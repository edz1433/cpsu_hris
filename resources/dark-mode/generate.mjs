#!/usr/bin/env node
/*
 * Dark mode generator for the CPSU HRIS.
 *
 * Light mode is the existing design and is never edited. This script reads the
 * existing stylesheets and the <style> blocks of Blade views, and writes a dark
 * counterpart of every colour declaration, scoped under html[data-theme="dark"].
 *
 *   - Global stylesheets -> public/template/dist/css/dark/*.dark.css
 *   - View <style> blocks -> a generated section appended inside the same block,
 *     between the markers below (re-running the script replaces it).
 *   - Inline style="" colours in views -> public/template/dist/css/dark/inline.dark.css
 *
 * Hand-written dark rules (tokens, Bootstrap/AdminLTE, plugins, fine-tuning)
 * live in public/template/dist/css/dark-mode.css and are never touched here.
 *
 * Run after changing any stylesheet or view <style> block:
 *     npm run dark-css
 */
import { readFileSync, writeFileSync, readdirSync, statSync, mkdirSync } from 'node:fs';
import { join, relative, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const CSS_DIR = join(ROOT, 'public/template/dist/css');
const OUT_DIR = join(CSS_DIR, 'dark');
const VIEWS = join(ROOT, 'resources/views');
const SCOPE = 'html[data-theme="dark"]';
const START = '/* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */';
const END = '/* @dark-mode:end */';

/* Stylesheets, each with the order it is loaded in. */
const BUNDLES = {
    'app.dark.css': ['style.css', 'theme.css', 'mobile-app.css', 'skeleton.css', 'cards.css'],
    'error.dark.css': ['error.css'],
    'verify.dark.css': ['../../../css/verify.css'],
};

/* Full-page views that render on screen and get dark mode. Every other view
   with its own <html> is a print/PDF/export template and stays light. */
const STANDALONE_SCREENS = new Set([
    'login.blade.php', 'login-page.blade.php', 'maintenance.blade.php', 'verify.blade.php',
    'errors/404.blade.php', 'errors/419.blade.php', 'errors/500.blade.php',
]);
const PRINT_NAME = /(pdf|generate|report|copy|\bgen-|qr-code|tiredeness|pds-head)/i;

/* Parts of the UI that are already dark in the light theme: keep them as they are. */
const ALREADY_DARK = /(\.main-sidebar|\.sb(?![\w-])|\.sb-(?!layout)|\.sidebar-dim-green|\.control-sidebar-dark)/;
/* ...except the collapse handle, a light circle that sits over the page edge. */
const DARK_EXCEPTIONS = /\.sb-collapse/;

/* ------------------------------------------------------------------ colours */

const TOK = {
    surface: 'var(--dm-surface)',
    surface2: 'var(--dm-surface-2)',
    surface3: 'var(--dm-surface-3)',
    text: 'var(--dm-text)',
    text2: 'var(--dm-text-2)',
    muted: 'var(--dm-text-muted)',
    border: 'var(--dm-border)',
    border2: 'var(--dm-border-strong)',
    accent: 'var(--dm-accent-text)',
};
const SURFACE_RGB = [24, 34, 29]; // --dm-surface, used to mix tints

const NAMED = { white: [255, 255, 255], black: [0, 0, 0] };

function parseColor(s) {
    s = s.trim().toLowerCase();
    if (NAMED[s]) return { rgb: NAMED[s], a: 1 };
    let m = s.match(/^#([0-9a-f]{3,8})$/);
    if (m) {
        let h = m[1];
        if (h.length === 3 || h.length === 4) h = [...h].map((c) => c + c).join('');
        if (h.length !== 6 && h.length !== 8) return null;
        const n = (i) => parseInt(h.slice(i, i + 2), 16);
        return { rgb: [n(0), n(2), n(4)], a: h.length === 8 ? n(6) / 255 : 1 };
    }
    m = s.match(/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?\s*\)$/);
    if (m) {
        let a = m[4] === undefined ? 1 : m[4].endsWith('%') ? parseFloat(m[4]) / 100 : parseFloat(m[4]);
        return { rgb: [+m[1], +m[2], +m[3]], a };
    }
    return null;
}

function hsl([r, g, b]) {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    const l = (max + min) / 2;
    if (max === min) return [0, 0, l];
    const d = max - min;
    const s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
    let h = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
    return [h * 60, s, l];
}

function fromHsl(h, s, l) {
    const k = (n) => (n + h / 30) % 12;
    const a = s * Math.min(l, 1 - l);
    const f = (n) => l - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1)));
    return [f(0), f(8), f(4)].map((v) => Math.round(v * 255));
}

const mix = (a, b, t) => a.map((v, i) => Math.round(v * (1 - t) + b[i] * t));
const hex = (rgb) => '#' + rgb.map((v) => v.toString(16).padStart(2, '0')).join('');
const rgba = (rgb, a) => (a >= 1 ? hex(rgb) : `rgba(${rgb.join(', ')}, ${+a.toFixed(3)})`);
const isNeutral = (s, l) => s < 0.2 || l > 0.965 || l < 0.06;

/* A light background becomes a dark surface; a tinted one keeps its hue. */
function mapBg(c) {
    const [h, s, l] = hsl(c.rgb);
    if (c.a < 1) {
        if (l > 0.9) return c.a <= 0.2 ? null : rgba(SURFACE_RGB, c.a);
        if (l < 0.3 && c.a < 0.35) return rgba([255, 255, 255], Math.min(c.a * 1.3, 0.12));
        if (l > 0.8 && !isNeutral(s, l)) return rgba(fromHsl(h, Math.min(s, 0.7), 0.5), Math.min(c.a, 0.22));
        return null;
    }
    if (l <= 0.82) return null; // brand fills, badges, dark panels: unchanged
    if (isNeutral(s, l)) {
        if (l >= 0.985) return TOK.surface;
        if (l >= 0.93) return TOK.surface2;
        return TOK.surface3;
    }
    const tint = fromHsl(h, Math.min(s, 0.75), 0.5);
    return hex(mix(SURFACE_RGB, tint, l > 0.93 ? 0.16 : 0.26));
}

/* Dark text becomes light text; coloured text keeps its hue but gets readable. */
function mapText(c) {
    const [h, s, l] = hsl(c.rgb);
    if (c.a < 1) {
        if (l < 0.3) return rgba([228, 235, 231], Math.min(c.a + 0.15, 0.95));
        return null;
    }
    if (l > 0.78) return null;
    if (isNeutral(s, l) || s < 0.22) {
        if (l < 0.24) return TOK.text;
        if (l < 0.42) return TOK.text2;
        if (l < 0.62) return TOK.muted;
        return null;
    }
    if (l >= 0.66) return null;
    return hex(fromHsl(h, Math.min(s, 0.68), 0.7));
}

function mapBorder(c) {
    const [h, s, l] = hsl(c.rgb);
    if (c.a < 1) {
        if (l < 0.3) return rgba([255, 255, 255], Math.min(c.a * 0.9 + 0.02, 0.2));
        if (l > 0.9 && c.a > 0.5) return TOK.border;
        return null;
    }
    if (l >= 0.99) return TOK.surface; // white "cut-out" rings around avatars and badges
    if (l <= 0.72) return null;
    if (isNeutral(s, l)) return l > 0.88 ? TOK.border : TOK.border2;
    return hex(mix(SURFACE_RGB, fromHsl(h, Math.min(s, 0.7), 0.5), 0.4));
}

function mapShadow(c) {
    const [, , l] = hsl(c.rgb);
    if (c.a < 1 && l < 0.3) return `rgba(0, 0, 0, ${+Math.min(c.a * 2.4 + 0.08, 0.6).toFixed(3)})`;
    if (c.a >= 1 && l >= 0.99) return TOK.surface;
    return null;
}

const COLOR_RE = /#[0-9a-fA-F]{3,8}\b|rgba?\([^)]*\)|\b(?:white|black)\b/g;

function roleOf(prop) {
    prop = prop.toLowerCase();
    if (prop.startsWith('--')) return 'custom';
    if (prop === 'background' || prop === 'background-color' || prop === 'background-image') return 'bg';
    if (prop === 'color' || prop === 'fill' || prop === 'caret-color' || prop === '-webkit-text-fill-color' || prop === 'text-decoration-color') return 'text';
    if (prop.startsWith('border') || prop === 'column-rule-color' || prop === 'stroke') return 'border';
    if (prop === 'box-shadow' || prop === 'text-shadow') return 'shadow';
    return null;
}

/* Theme tokens used as text that are too dark on a dark surface. */
const TEXT_VARS = /var\(--cpsu-green-(?:500|600|700|800|900)(?:\s*,[^)]*)?\)/g;

function customRole(prop, value) {
    const n = prop.toLowerCase();
    if (/bg|surface|canvas|fill|back|icon|base|shine|tile|chip|pill|track|soft|tint|wash|paper/.test(n)) return 'bg';
    if (/line|border|ring|rule/.test(n)) return 'border';
    if (/shadow/.test(n)) return 'shadow';
    if (/ink|text|fg|fore|muted|heading/.test(n)) return 'text';
    return null; // brand colours (--green-700 ...) are used as fills too: leave them
}

/* True when the value paints an opaque brand/dark fill that stays as it is. */
function isFill(prop, value) {
    if (roleOf(prop) !== 'bg') return false;
    if (/var\(--cpsu-(green|gold)|gradient\(/.test(value) && !mapValue(prop, value)) return true;
    return (value.match(COLOR_RE) || []).some((m) => {
        const c = parseColor(m);
        return c && c.a >= 0.9 && hsl(c.rgb)[2] <= 0.82;
    });
}

/* Returns the dark value, or null when nothing changes. */
function mapValue(prop, value) {
    let role = roleOf(prop);
    if (role === 'custom') role = customRole(prop, value);
    if (!role) return null;
    const fn = { bg: mapBg, text: mapText, border: mapBorder, shadow: mapShadow }[role];
    let changed = false;
    let out = value.replace(COLOR_RE, (m) => {
        const c = parseColor(m);
        const r = c && fn(c);
        if (r) { changed = true; return r; }
        return m;
    });
    if (role === 'text') {
        out = out.replace(TEXT_VARS, () => { changed = true; return TOK.accent; });
    }
    return changed ? out : null;
}

/* Values that can override a colour another (dark-mapped) rule sets. */
const CASCADE_PROPS = /^(background|background-color|color|border|border-color|border-(top|right|bottom|left)(-color)?|box-shadow|fill)$/i;
const KEEP_VALUE = /#[0-9a-f]{3,8}\b|rgba?\(|\b(white|black|transparent|none|inherit|initial|unset|currentcolor)\b|var\(--|gradient\(/i;

/* --------------------------------------------------------------- CSS parser */

function stripComments(css) {
    return css.replace(/\/\*[\s\S]*?\*\//g, '');
}

/* Splits "a{...} b{...}" into nodes; keeps @media / @supports nesting. */
function parse(css) {
    const nodes = [];
    let i = 0;
    const n = css.length;
    while (i < n) {
        while (i < n && /\s/.test(css[i])) i++;
        if (i >= n) break;
        let j = i, depth = 0, quote = null;
        while (j < n) {
            const ch = css[j];
            if (quote) { if (ch === quote && css[j - 1] !== '\\') quote = null; }
            else if (ch === '"' || ch === "'") quote = ch;
            else if (ch === '(') depth++;
            else if (ch === ')') depth--;
            else if (depth === 0 && (ch === '{' || ch === ';' || ch === '}')) break;
            j++;
        }
        const head = css.slice(i, j).trim();
        if (j >= n) break;
        if (css[j] === ';' || css[j] === '}') { i = j + 1; continue; } // stray @import / Blade leftovers
        // find matching close brace
        let k = j + 1, level = 1; quote = null;
        while (k < n && level > 0) {
            const ch = css[k];
            if (quote) { if (ch === quote && css[k - 1] !== '\\') quote = null; }
            else if (ch === '"' || ch === "'") quote = ch;
            else if (ch === '{') level++;
            else if (ch === '}') level--;
            k++;
        }
        const body = css.slice(j + 1, k - 1);
        if (head.startsWith('@')) {
            const name = head.slice(1).split(/[\s(]/)[0].toLowerCase();
            if ((name === 'media' || name === 'supports' || name === 'container') && !/\bprint\b/.test(head)) {
                nodes.push({ type: 'at', head, children: parse(body) });
            }
        } else {
            nodes.push({ type: 'rule', selector: head, decls: parseDecls(body) });
        }
        i = k;
    }
    return nodes;
}

function parseDecls(body) {
    const out = [];
    let depth = 0, quote = null, start = 0;
    const push = (s) => {
        const idx = s.indexOf(':');
        if (idx < 1) return;
        const prop = s.slice(0, idx).trim();
        let value = s.slice(idx + 1).trim();
        const important = /!\s*important\s*$/i.test(value);
        value = value.replace(/!\s*important\s*$/i, '').trim();
        if (prop && value) out.push({ prop, value, important });
    };
    for (let i = 0; i < body.length; i++) {
        const ch = body[i];
        if (quote) { if (ch === quote && body[i - 1] !== '\\') quote = null; continue; }
        if (ch === '"' || ch === "'") quote = ch;
        else if (ch === '(') depth++;
        else if (ch === ')') depth--;
        else if (ch === ';' && depth === 0) { push(body.slice(start, i)); start = i + 1; }
    }
    push(body.slice(start));
    return out;
}

function scopeSelector(sel) {
    return sel.split(/,(?![^(]*\))/).map((s) => {
        s = s.trim();
        if (/^:root\b/.test(s)) return SCOPE + s.slice(5);
        if (/^html\b/.test(s)) return SCOPE + s.slice(4);
        return `${SCOPE} ${s}`;
    }).join(',\n');
}

/* Builds the dark rules for a list of nodes. */
function emit(nodes, indent = '') {
    let css = '';
    for (const node of nodes) {
        if (node.type === 'at') {
            const inner = emit(node.children, indent + '    ');
            if (inner.trim()) css += `${indent}${node.head} {\n${inner}${indent}}\n`;
            continue;
        }
        const sel = node.selector;
        if (!sel || sel.includes('__BLADE__') || /^(from|to|\d+%)/.test(sel)) continue;
        const parts = sel.split(/,(?![^(]*\))/).map((s) => s.trim());
        if (parts.every((p) => ALREADY_DARK.test(p) && !DARK_EXCEPTIONS.test(p))) continue;
        const decls = [];
        let mapped = false;
        // Text on its own coloured fill (buttons, badges, active tabs) keeps its colour.
        const onFill = node.decls.some((d) => isFill(d.prop, d.value));
        for (const d of node.decls) {
            if (d.value.includes('__BLADE__')) continue;
            const dark = onFill && roleOf(d.prop) === 'text' ? null : mapValue(d.prop, d.value);
            if (dark) { mapped = true; decls.push({ ...d, value: dark }); }
            else if (CASCADE_PROPS.test(d.prop) && KEEP_VALUE.test(d.value)) decls.push(d);
        }
        if (!decls.length) continue;
        // Rules that only restate light colours protect the cascade against
        // other dark rules: keep them only when a colour in them changed or
        // when they set a colour property (handled by CASCADE_PROPS above).
        void mapped;
        const body = decls.map((d) => `${indent}    ${d.prop}: ${d.value}${d.important ? ' !important' : ''};`).join('\n');
        css += `${indent}${scopeSelector(sel).split('\n').map((l, i) => (i ? indent : '') + l).join('\n')} {\n${body}\n${indent}}\n`;
    }
    return css;
}

/* Blade: drop directives and comments, mark echoed values so they are skipped. */
function cleanBlade(css) {
    return css
        .replace(/\{\{--[\s\S]*?--\}\}/g, '')
        .replace(/\{\{[\s\S]*?\}\}|\{!![\s\S]*?!!\}/g, '__BLADE__')
        .replace(/^\s*@(if|else|elseif|endif|foreach|endforeach|for|endfor|php|endphp|isset|endisset|unless|endunless|auth|endauth|guest|endguest|switch|case|break|endswitch|include|push|endpush|section|endsection|yield|stack)\b.*$/gm, '');
}

/* ------------------------------------------------------------------- output */

function generateBundles() {
    mkdirSync(OUT_DIR, { recursive: true });
    for (const [out, sources] of Object.entries(BUNDLES)) {
        let css = `${START}\n/* Linked with media="screen": printing always uses the light theme. */\n/* Sources:${sources.map((s) => s.replace(/^(\.\.\/)+/, 'public/')).join(', ')} */\n\n`;
        for (const src of sources) {
            const raw = readFileSync(join(CSS_DIR, src), 'utf8');
            const body = emit(parse(stripComments(raw)));
            if (body.trim()) css += `/* ---- ${src.replace(/^(\.\.\/)+/, '')} ---- */\n${body}\n`;
        }
        writeFileSync(join(OUT_DIR, out), css.trimEnd() + '\n');
        console.log('wrote', relative(ROOT, join(OUT_DIR, out)));
    }
}

function walk(dir, list = []) {
    for (const f of readdirSync(dir)) {
        const p = join(dir, f);
        if (statSync(p).isDirectory()) walk(p, list);
        else if (f.endsWith('.blade.php')) list.push(p);
    }
    return list;
}

function isScreenView(rel, src) {
    if (STANDALONE_SCREENS.has(rel)) return true;
    if (PRINT_NAME.test(rel)) return false;
    if (/<html[\s>]/i.test(src)) return false; // own document: print/export/standalone template
    return true;
}

const MARKED = new RegExp(`\\n?[ \\t]*${START.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[\\s\\S]*?${END.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[ \\t]*`, 'g');

function generateViews() {
    const inline = new Map();
    let changedFiles = 0;
    for (const file of walk(VIEWS)) {
        const rel = relative(VIEWS, file).replace(/\\/g, '/');
        const original = readFileSync(file, 'utf8');
        // work in LF, write back with the file's own line endings
        const crlf = original.includes('\r\n');
        const save = (text) => writeFileSync(file, crlf ? text.replace(/\r?\n/g, '\r\n') : text);
        let src = original.replace(/\r\n/g, '\n').replace(MARKED, '');
        if (!isScreenView(rel, src)) {
            if (src !== original.replace(/\r\n/g, '\n')) save(src);
            continue;
        }
        src = src.replace(/(<style\b[^>]*>)([\s\S]*?)(\n?)([ \t]*)<\/style>/gi, (all, open, body, nl, ind) => {
            const dark = emit(parse(stripComments(cleanBlade(body))), ind + '        ');
            if (!dark.trim()) return all;
            // screen only: printing a page always uses the light theme
            return `${open}${body}\n${ind}    ${START}\n${ind}    @media screen {\n${dark}${ind}    }\n${ind}    ${END}\n${ind}</style>`;
        });
        // inline style="" attributes
        for (const m of src.matchAll(/style="([^"]*)"/g)) {
            if (m[1].includes('{{') || m[1].includes('{!!')) continue;
            for (const piece of m[1].split(';')) {
                const raw = piece.trim();
                const d = parseDecls(raw)[0];
                if (!d || d.important) continue;
                const dark = mapValue(d.prop, d.value);
                if (dark) inline.set(raw, `    ${d.prop}: ${dark} !important;`);
            }
        }
        if (src !== original.replace(/\r\n/g, '\n')) { save(src); changedFiles++; }
    }
    let css = `${START}\n/* Colours written in style="" attributes of views. */\n\n`;
    for (const [raw, decl] of [...inline.entries()].sort()) {
        css += `${SCOPE} [style*="${raw.replace(/"/g, '\\"')}"] {\n${decl}\n}\n`;
    }
    writeFileSync(join(OUT_DIR, 'inline.dark.css'), css);
    console.log(`updated ${changedFiles} view(s); wrote ${relative(ROOT, join(OUT_DIR, 'inline.dark.css'))} (${inline.size} inline colours)`);
}

generateBundles();
generateViews();
