#!/usr/bin/env node
/*
 * Post-build step of the agent screen stylesheet (run by "npm run build:css").
 *
 * The skin places things with the :has() selector. Browsers without it
 * (Firefox before 121, which includes Firefox ESR 115) drop every rule that
 * uses it. For those browsers this script copies the rules the screen cannot
 * work without and rewrites their :has() part as a plain class; the classes
 * are kept up to date by the script that agc_theme_head() (www/agc/agc_ui.php)
 * prints in every page, which only runs when the browser has no :has(). The copies go at the end of
 * www/agc/css/tailwind.css inside "@supports not selector(:has(*))", so a
 * current browser never reads them.
 *
 *   node tools/agc-css-fallback.js            append the fallback block
 *   node tools/agc-css-fallback.js --list     print the :has() selectors that have no fallback
 */
const fs = require('fs');
const path = require('path');
const file = path.join(__dirname, '..', 'www', 'agc', 'css', 'tailwind.css');
const MARK = '/*agc-has-fallback*/';

// [pattern in the compiled selector, replacement]. Order matters: longer first.
const VIS = '\\[style\\*=["\']?visibility: ?visible["\']?\\]';
const MAP = [
	[/body:has\(\.agc-app\)/g, 'body.agc-h-app'],
	[/body:has\(#MainTable\)/g, 'body.agc-h-app'],
	[/body:has\(\.agc-login-plain\)/g, 'body.agc-h-login-plain'],
	[/body:has\(\.agc-login\)/g, 'body.agc-h-login'],
	[/body:has\(\.agc-2fa-title\)/g, 'body.agc-h-2fa'],
	[/\.agc-app:has\(> ?#BannerPanel ?> ?table\)/g, '.agc-app.agc-h-banner'],
	[/\.agc-app ?> ?span:has\(> ?table\.agc-modal:not\(\.agc-modal-plain\)\)/g, '.agc-app>span.agc-h-modal'],
	[/\.agc-app:has\(#AgentViewSpan(:not\(\[[^\]]*\]\))+\)/g, '.agc-app.agc-h-side'],
	[/\.agc-app:has\(#webphoneSpan(:not\(\[[^\]]*\]\))+\)/g, '.agc-app.agc-h-side'],
	[new RegExp('\\.agc-app:not\\(:has\\(> ?:is\\([^)]*\\)' + VIS + '\\)\\)', 'g'), '.agc-app.agc-h-tab-MainPanel'],
	[new RegExp('\\.agc-app:has\\(> ?#(\\w+)' + VIS + '\\)', 'g'), '.agc-app.agc-h-tab-$1'],
	[/\.agc-field:not\(:has\(input:not\(\[type=["']?hidden["']?\]\), ?select, ?textarea, ?a, ?span\[id\$=["']?DISP["']?\]\)\)/g, '.agc-field.agc-h-empty'],
	[/\.agc-form:not\(:has\(textarea#call_notes\)\)/g, '.agc-form.agc-h-nonotes'],
];

// split "a{b}c{d{e}}" into top-level nodes {prelude, body} ; text without braces is skipped
function parse(css) {
	const nodes = [];
	let i = 0;
	while (i < css.length) {
		const open = css.indexOf('{', i);
		if (open < 0) break;
		// a prelude never contains ';' : drop declarations / at-statements before it
		let start = css.lastIndexOf(';', open);
		start = Math.max(start + 1, i);
		let depth = 1, j = open + 1, quote = '';
		while (j < css.length && depth > 0) {
			const ch = css[j];
			if (quote) { if (ch === '\\') j++; else if (ch === quote) quote = ''; }
			else if (ch === '"' || ch === "'") quote = ch;
			else if (ch === '{') depth++;
			else if (ch === '}') depth--;
			j++;
		}
		nodes.push({ prelude: css.slice(start, open).trim(), body: css.slice(open + 1, j - 1) });
		i = j;
	}
	return nodes;
}
// split a selector list on top-level commas
function splitList(sel) {
	const out = []; let depth = 0, cur = '', quote = '';
	for (const ch of sel) {
		if (quote) { cur += ch; if (ch === quote) quote = ''; continue; }
		if (ch === '"' || ch === "'") { quote = ch; cur += ch; continue; }
		if (ch === '(' || ch === '[') depth++;
		if (ch === ')' || ch === ']') depth--;
		if (ch === ',' && depth === 0) { out.push(cur.trim()); cur = ''; } else cur += ch;
	}
	if (cur.trim()) out.push(cur.trim());
	return out;
}
const missing = new Set();
function walk(css) {
	let out = '';
	for (const node of parse(css)) {
		if (node.prelude.startsWith('@')) {
			if (/^@(keyframes|font-face|property|supports)/.test(node.prelude)) continue;
			const inner = walk(node.body);
			// cascade layers are kept so the copies have the weight of the originals
			if (inner) out += node.prelude + '{' + inner + '}';
			continue;
		}
		if (node.prelude.indexOf(':has(') < 0) continue;
		const keep = [];
		for (const sel of splitList(node.prelude)) {
			if (sel.indexOf(':has(') < 0) continue; // still valid in the original rule? no: the whole rule was dropped
			let mapped = sel;
			for (const [re, to] of MAP) mapped = mapped.replace(re, to);
			if (mapped.indexOf(':has(') < 0) keep.push(mapped); else missing.add(sel);
		}
		// selectors of the same rule without :has() were dropped with it: bring them back too
		if (keep.length) {
			for (const sel of splitList(node.prelude)) if (sel.indexOf(':has(') < 0) keep.push(sel);
			out += keep.join(',') + '{' + node.body + '}';
		}
	}
	return out;
}

let css = fs.readFileSync(file, 'utf8');
const at = css.indexOf(MARK);
if (at >= 0) css = css.slice(0, at).replace(/\s+$/, '');
const copies = walk(css);
if (process.argv.includes('--list')) {
	console.log([...missing].join('\n'));
	process.exit(0);
}
fs.writeFileSync(file, css + '\n' + MARK + '@supports not selector(:has(*)){' + copies + '}\n');
console.log('agc-css-fallback: ' + copies.length + ' bytes of :has() fallback rules, ' + missing.size + ' selectors left without one');
