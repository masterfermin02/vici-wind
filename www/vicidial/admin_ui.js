// admin_ui.js - behaviours of the admin skin (pages with the long header)
//
// Loaded with "defer" by admin_header.php. Plain ES5, no dependencies. Each part is
// an addition on top of the page as upstream prints it: without this file every page
// works as before. Nothing here adds, moves or renames a form control: the elements
// it creates carry data-adm-ui, have no form owner and no name.
//
//   menu      Esc closes the menu on narrow windows (the button itself is handled by
//             the inline script of the header, so the menu opens without this file)
//   save row  the row of the main SUBMIT of a long form stays at the bottom of the window
//   confirm   a dialog before a link that deletes or removes
//   notices   the result of a save, also as a floating notice
//   help      the help of a field in a side panel, reachable with the keyboard
//   lists     a filter box and column sort on the listings
//   sections  the titled parts of a long form, one at a time, with a search of its settings
//             (it runs before the save row, which depends on the height of the form)
//   hubs      the links of the settings page and of the reports page in groups, with a search
//   marks     in the listings, a Y or N cell gets a class (drawn as a dot and the
//             letter) and a link that stands alone under a heading of the same name
//             (MODIFY, STATS ...) gets a class (drawn as a small button); the text is
//             not touched
//
// The visible texts come from admin_header.php (span#adm-ui-txt), so they go through
// the translation of the system.
(function () {
	'use strict';
	var doc = document, win = window, root = doc.documentElement;
	var txtEl = doc.getElementById('adm-ui-txt');

	function txt(key, fallback) {
		var v = txtEl ? txtEl.getAttribute('data-' + key) : '';
		return v || fallback;
	}
	function make(tag, cls, text) {
		var e = doc.createElement(tag);
		if (cls) { e.className = cls; }
		if (text !== undefined && text !== null) { e.textContent = text; }
		e.setAttribute('data-adm-ui', '');
		return e;
	}
	function clean(s) { return String(s || '').replace(/\s+/g, ' ').replace(/^ | $/g, ''); }
	function run(name, fn) {
		try { fn(); } catch (err) { if (win.console && win.console.error) { win.console.error('admin_ui ' + name, err); } }
	}
	function each(list, fn) { for (var i = 0; i < list.length; i++) { fn(list[i], i); } }

	// ---- menu: Esc closes it and gives the focus back to its button ----
	function menu() {
		var side = doc.querySelector('.adm-side'), btn = side ? side.querySelector('.adm-burger') : null;
		if (!btn) { return; }
		doc.addEventListener('keydown', function (e) {
			if (e.key != 'Escape' && e.keyCode != 27) { return; }
			if (!/(^| )adm-open( |$)/.test(side.className) || !side.contains(doc.activeElement)) { return; }
			side.className = side.className.replace(/ ?adm-open/, '');
			btn.setAttribute('aria-expanded', 'false');
			btn.focus();
		});
	}

	// ---- save row: sticky at the bottom, when that does not make the page scroll sideways ----
	function saveRow() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		var best = null, bestH = 0;
		each(main.querySelectorAll('table.adm-form'), function (t) {
			var cell = null;
			each(t.rows, function (r) {
				each(r.cells, function (c) {
					if (c.colSpan > 1 && c.querySelector('input[type=submit]') && !c.querySelector('table')) { cell = c; }
				});
			});
			if (cell && t.offsetHeight > bestH) { best = cell; bestH = t.offsetHeight; }
		});
		if (!best) { return; }
		best.className += (best.className ? ' ' : '') + 'adm-save-cell';
		var timer = null;
		var table = best.closest ? best.closest('table') : null;
		function check() {
			var on = (table ? table.offsetHeight : bestH) > win.innerHeight;
			main.classList.toggle('adm-sticky-ok', on);
			// a main that no longer scrolls on its own must not make the page scroll sideways
			if (on && root.scrollWidth > root.clientWidth) { main.classList.remove('adm-sticky-ok'); }
		}
		check();
		win.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(check, 150); });
		if (table && win.ResizeObserver) { new win.ResizeObserver(function () { clearTimeout(timer); timer = setTimeout(check, 60); }).observe(table); }
		if (doc.fonts && doc.fonts.ready && doc.fonts.ready.then) { doc.fonts.ready.then(check); }
	}

	// ---- confirm: links that delete or remove ask first ----
	function destructive(a) {
		var href = a.getAttribute('href') || '', q = href.indexOf('?');
		if (q < 0 || /^\s*javascript:/i.test(href)) { return false; }
		var p = {};
		each(href.slice(q + 1).split('#')[0].split('&'), function (kv) {
			var i = kv.indexOf('=');
			if (i > 0) { p[kv.slice(0, i).toLowerCase()] = kv.slice(i + 1).toLowerCase(); }
		});
		var add = p.add || '', action = p.action || '', stage = p.stage || '';
		// every ADD=6... of admin.php deletes, removes, clears or logs out, but for 660 and
		// 661 (the results of a search)
		if (/^6\d*$/.test(add) && add != '660' && add != '661') { return true; }
		// ...DELETE..., but not the page that only asks (DELETE_CUSTOM_FIELD_CONFIRMATION)
		if (action.indexOf('delete') >= 0 && !/confirmation$/.test(action)) { return true; }
		// DELETE, FILEDELETE, PHRASEDELETE, DELMIX, REMOVE
		return /delete$/.test(stage) || stage == 'delmix' || stage == 'remove';
	}
	function confirmLinks() {
		var dlg = null, title, what, ok, cancel, target = null, busy = false, newTab = false;
		function build() {
			dlg = make('dialog', 'adm-confirm');
			dlg.setAttribute('aria-labelledby', 'adm-confirm-h');
			title = make('h2', 'adm-confirm-title', txt('confirm-title', 'Confirm action'));
			title.id = 'adm-confirm-h';
			what = make('p', 'adm-confirm-what');
			var note = make('p', 'adm-confirm-note', txt('undone', 'This cannot be undone.'));
			var row = make('div', 'adm-confirm-row');
			cancel = make('button', 'adm-ui-btn', txt('cancel', 'Cancel'));
			ok = make('button', 'adm-ui-btn adm-ui-btn-danger', txt('confirm', 'Confirm'));
			cancel.type = 'button'; ok.type = 'button';
			cancel.setAttribute('form', 'adm-ui-none'); ok.setAttribute('form', 'adm-ui-none');
			row.appendChild(cancel); row.appendChild(ok);
			dlg.appendChild(title); dlg.appendChild(what); dlg.appendChild(note); dlg.appendChild(row);
			doc.body.appendChild(dlg);
			cancel.addEventListener('click', function () { dlg.close(); });
			ok.addEventListener('click', function () {
				if (busy || !target) { return; }
				// a link opened with Ctrl, Cmd, Shift or the middle button goes to a new tab,
				// as it would have without the dialog
				if (newTab) { var href = target.href; dlg.close(); win.open(href, '_blank'); return; }
				busy = true; ok.disabled = true;
				win.location.href = target.href;
			});
			// Tab stays between the two buttons
			dlg.addEventListener('keydown', function (e) {
				if (e.key != 'Tab' && e.keyCode != 9) { return; }
				e.preventDefault();
				(doc.activeElement === cancel ? ok : cancel).focus();
			});
			dlg.addEventListener('close', function () { var t = target; target = null; if (t && !busy && t.focus) { t.focus(); } });
		}
		function label(a) {
			var s = clean(a.textContent) || clean(a.getAttribute('title'));
			var row = a.closest ? a.closest('tr') : null;
			if (row && row.cells.length > 1 && !row.cells[0].contains(a)) {
				var first = clean(row.cells[0].textContent);
				if (first && first.length < 60) { s += ': ' + first; }
			}
			return s.slice(0, 160);
		}
		function onClick(e) {
			if (e.defaultPrevented || !e.target || !e.target.closest) { return; }
			if (e.type == 'auxclick' && e.button != 1) { return; }
			var a = e.target.closest('a[href]');
			if (!a || a.closest('[data-adm-ui]') || !destructive(a)) { return; }
			e.preventDefault();
			e.stopPropagation();
			if (!win.HTMLDialogElement || !doc.createElement('dialog').showModal) {
				if (win.confirm(label(a) + '\n' + txt('undone', 'This cannot be undone.'))) { win.location.href = a.href; }
				return;
			}
			if (!dlg) { build(); }
			if (dlg.open) { return; }
			target = a; busy = false; ok.disabled = false;
			newTab = e.type == 'auxclick' || !!(e.ctrlKey || e.metaKey || e.shiftKey);
			what.textContent = label(a);
			dlg.showModal();
			cancel.focus();
		}
		// capture: rows that open a record on click have their own handler
		doc.addEventListener('click', onClick, true);
		doc.addEventListener('auxclick', onClick, true);
	}

	// ---- notices: what a save answered, also as a floating notice ----
	function notices() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		var seen = {}, box = null, n = 0;
		each(main.querySelectorAll('.adm-msg-ok, .adm-msg-err'), function (m) {
			var s = clean(m.textContent);
			if (!s || seen[s] || n >= 6) { return; }
			seen[s] = 1; n++;
			var err = /(^| )adm-msg-err( |$)/.test(m.className);
			if (!box) { box = make('div', 'adm-toasts'); doc.body.appendChild(box); }
			var t = make('div', 'adm-toast ' + (err ? 'adm-toast-err' : 'adm-toast-ok'));
			t.setAttribute('role', err ? 'alert' : 'status');
			var kind = make('strong', 'adm-toast-kind', err ? txt('error', 'Error') : txt('success', 'Success'));
			var body = make('span', 'adm-toast-text', s.slice(0, 400));
			var x = make('button', 'adm-toast-x', '\u00d7');
			x.type = 'button';
			x.setAttribute('form', 'adm-ui-none');
			x.setAttribute('aria-label', txt('close', 'Close'));
			t.appendChild(kind); t.appendChild(body); t.appendChild(x);
			box.appendChild(t);
			function close() { if (t.parentNode) { t.parentNode.removeChild(t); } }
			x.addEventListener('click', close);
			if (!err) {
				// a success goes away on its own, unless the pointer or the focus is on it
				var timer = setTimeout(close, 6000);
				var hold = function () { clearTimeout(timer); };
				var go = function () { clearTimeout(timer); timer = setTimeout(close, 6000); };
				t.addEventListener('mouseenter', hold); t.addEventListener('mouseleave', go);
				t.addEventListener('focusin', hold); t.addEventListener('focusout', go);
			}
		});
	}

	// ---- help: a side panel in place of the box that upstream puts at the pointer ----
	function help() {
		if (typeof win.FillAndShowHelpDiv != 'function') { return; }
		var panel = null, body, closeBtn, opener = null, xhr = null;
		function build() {
			panel = make('aside', 'adm-help');
			panel.setAttribute('role', 'dialog');
			panel.setAttribute('aria-modal', 'false');
			panel.setAttribute('aria-labelledby', 'adm-help-h');
			panel.hidden = true;
			var head = make('div', 'adm-help-head');
			var h = make('h2', 'adm-help-title', txt('help', 'Help'));
			h.id = 'adm-help-h';
			closeBtn = make('button', 'adm-ui-btn adm-help-x', txt('close', 'Close'));
			closeBtn.type = 'button';
			closeBtn.setAttribute('form', 'adm-ui-none');
			body = make('div', 'adm-help-body');
			head.appendChild(h); head.appendChild(closeBtn);
			panel.appendChild(head); panel.appendChild(body);
			doc.body.appendChild(panel);
			closeBtn.addEventListener('click', hide);
			panel.addEventListener('keydown', function (e) {
				if (e.key == 'Escape' || e.keyCode == 27) { e.stopPropagation(); hide(); }
			});
		}
		function hide() {
			if (!panel || panel.hidden) { return; }
			if (xhr) { xhr.abort(); xhr = null; }
			panel.hidden = true;
			body.textContent = '';
			var o = opener; opener = null;
			if (o && o.focus && doc.body.contains(o)) { o.focus(); }
		}
		win.ClearAndHideHelpDiv = hide;
		win.FillAndShowHelpDiv = function (e, helpId) {
			if (!panel) { build(); }
			opener = (e && (e.currentTarget && e.currentTarget.nodeType == 1 ? e.currentTarget : e.target)) || doc.activeElement;
			if (opener && opener.nodeType != 1) { opener = null; }
			if (xhr) { xhr.abort(); }
			body.textContent = txt('loading', 'Loading help...');
			panel.hidden = false;
			closeBtn.focus();
			var req = xhr = new XMLHttpRequest();
			req.open('POST', 'display_help.php');
			req.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
			req.onreadystatechange = function () {
				if (req.readyState != 4 || req !== xhr) { return; }
				xhr = null;
				// the same answer of the same page that upstream writes into its help box
				if (req.status == 200 && clean(req.responseText)) { body.innerHTML = req.responseText; }
				else { body.textContent = txt('help-failed', 'Help could not be loaded.'); }
			};
			req.send('action=grab_help_text&help_id=' + encodeURIComponent(String(helpId).replace('#', '')));
		};
		// the icons are images with a click handler: let the keyboard reach them
		function reach(scope) {
			each(scope.querySelectorAll('img[onclick*="FillAndShowHelpDiv"]:not(.adm-help-icon)'), function (img) {
				img.tabIndex = 0;
				img.setAttribute('role', 'button');
				if (!img.getAttribute('alt')) { img.setAttribute('aria-label', txt('help', 'Help')); }
				img.className += (img.className ? ' ' : '') + 'adm-help-icon';
			});
		}
		reach(doc);
		// some rows are written later by the page (the options of a call menu)
		var main = doc.querySelector('main.adm-content');
		if (main && win.MutationObserver) {
			var pending = null;
			new win.MutationObserver(function () {
				if (pending) { return; }
				pending = setTimeout(function () { pending = null; reach(main); }, 200);
			}).observe(main, { childList: true, subtree: true });
		}
		doc.addEventListener('keydown', function (e) {
			var t = e.target;
			if (!t || t.tagName != 'IMG' || !/(^| )adm-help-icon( |$)/.test(t.className)) { return; }
			if (e.key == 'Enter' || e.key == ' ' || e.keyCode == 13 || e.keyCode == 32) { e.preventDefault(); t.click(); }
		});
		doc.addEventListener('keydown', function (e) {
			if ((e.key == 'Escape' || e.keyCode == 27) && panel && !panel.hidden && !doc.querySelector('dialog[open]')) { hide(); }
		});
	}

	// ---- lists: filter box and column sort ----
	function span(row) { var n = 0; each(row.cells, function (c) { n += c.colSpan || 1; }); return n; }
	function lists() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		var paged = !!main.querySelector('a[href*="start_count="]');
		each(main.querySelectorAll('table.adm-list'), function (table) {
			var rows = table.rows, head = null, hi = -1, i;
			for (i = 0; i < rows.length && !head; i++) {
				if (rows[i].querySelector('th') || /^black$/i.test(rows[i].getAttribute('bgcolor') || '')) {
					if (rows[i].parentNode.parentNode === table || rows[i].parentNode === table) { head = rows[i]; hi = i; }
				}
			}
			if (!head) { return; }
			var cols = span(head), data = [], plain = true, flat = true;
			if (cols < 2) { return; }
			for (i = hi + 1; i < rows.length; i++) {
				var r = rows[i];
				if (/(^| )adm-hid( |$)/.test(r.className)) { continue; }
				if (r.cells.length < 2 || span(r) != cols || r.querySelector('input[type=submit], button') || r.querySelector('th')) {
					if (data.length) { break; }
					continue;
				}
				// a row of totals is not a record: it ends the list and stays in its place
				if (/^totals?:?$/i.test(clean(r.cells[0].textContent))) {
					if (data.length) { break; }
					continue;
				}
				if (r.querySelector('input, select, textarea')) { plain = false; }
				if (r.cells.length != cols) { flat = false; }
				data.push(r);
			}
			if (data.length < 2) { return; }

			// filter
			var wrap = make('div', 'adm-filter');
			var id = 'adm-filter-' + Math.random().toString(36).slice(2, 8);
			var lab = make('label', 'adm-filter-label', txt('filter', 'Filter rows'));
			lab.setAttribute('for', id);
			var box = make('input', 'adm-filter-box');
			box.type = 'search'; box.id = id;
			box.setAttribute('form', 'adm-ui-none');
			box.setAttribute('autocomplete', 'off');
			wrap.appendChild(lab); wrap.appendChild(box);
			if (paged) { wrap.appendChild(make('span', 'adm-filter-note', txt('page-only', 'Filters the rows of this page only'))); }
			table.parentNode.insertBefore(wrap, table);
			var none = make('tr', 'adm-nomatch');
			var noneCell = make('td', '', txt('nomatch', 'No matching rows'));
			noneCell.colSpan = cols;
			none.appendChild(noneCell);
			none.hidden = true;
			var last = data[data.length - 1];
			last.parentNode.insertBefore(none, last.nextSibling);
			var timer = null;
			function apply() {
				var q = clean(box.value).toLowerCase(), shown = 0;
				each(data, function (r) {
					var hit = !q || clean(r.textContent).toLowerCase().indexOf(q) >= 0;
					r.classList.toggle('adm-filtered', !hit);
					if (hit) { shown++; }
				});
				none.hidden = shown > 0;
			}
			box.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(apply, 100); });
			box.addEventListener('search', apply);
			box.addEventListener('keydown', function (e) { if (e.key == 'Enter' || e.keyCode == 13) { e.preventDefault(); } });
			each(['click', 'mousedown'], function (ev) { wrap.addEventListener(ev, function (e) { e.stopPropagation(); }); });

			// sort: only where no heading sorts on the server and the rows hold no fields
			// (the order of the fields is the order in which they are sent)
			if (!plain || !flat || head.cells.length != cols) { return; }
			var zebra = [];
			each(data, function (r) { zebra.push([r.getAttribute('bgcolor'), /(^| )records_list_y( |$)/.test(r.className) ? 'y' : (/(^| )records_list_x( |$)/.test(r.className) ? 'x' : '')]); });
			var state = { col: -1, dir: 1 };
			each(head.cells, function (cell, col) {
				if (cell.querySelector('a, input, select, button') || !clean(cell.textContent)) { return; }
				// a column that says the same in every row (MODIFY, STATS) has nothing to sort
				var firstText = clean(data[0].cells[col].textContent), varies = false;
				each(data, function (r) { if (clean(r.cells[col].textContent) != firstText) { varies = true; } });
				if (!varies) { return; }
				var b = make('button', 'adm-sort');
				b.type = 'button';
				b.setAttribute('form', 'adm-ui-none');
				while (cell.firstChild) { b.appendChild(cell.firstChild); }
				cell.appendChild(b);
				if (cell.tagName != 'TH') { cell.setAttribute('role', 'columnheader'); }
				b.addEventListener('click', function (e) {
					e.stopPropagation();
					state.dir = (state.col == col && state.dir == 1) ? -1 : 1;
					state.col = col;
					var vals = [], numeric = true;
					each(data, function (r, k) {
						var v = clean(r.cells[col].textContent);
						if (v && !/^-?\d+(\.\d+)?$/.test(v)) { numeric = false; }
						vals.push({ r: r, v: v, k: k });
					});
					vals.sort(function (a, c) {
						if (!a.v || !c.v) { return a.v ? -1 : (c.v ? 1 : a.k - c.k); }
						var d = numeric ? parseFloat(a.v) - parseFloat(c.v) : (a.v.toLowerCase() < c.v.toLowerCase() ? -1 : (a.v.toLowerCase() > c.v.toLowerCase() ? 1 : 0));
						return d ? d * state.dir : a.k - c.k;
					});
					var parent = none.parentNode;
					data = [];
					each(vals, function (o, k) {
						parent.insertBefore(o.r, none);
						data.push(o.r);
						// the stripes belong to the position, not to the record
						if (zebra[k][0] !== null) { o.r.setAttribute('bgcolor', zebra[k][0]); }
						if (zebra[k][1]) { o.r.className = o.r.className.replace(/records_list_[xy]/, 'records_list_' + zebra[k][1]); }
					});
					each(head.cells, function (c2) { c2.removeAttribute('aria-sort'); });
					cell.setAttribute('aria-sort', state.dir == 1 ? 'ascending' : 'descending');
				});
			});
		});
	}

	// A row that opens a record on click (Admin > System Settings > Admin Row Click) and
	// holds no link or control of its own gets a place in the Tab order; Enter opens it.
	function rowKeys() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		each(main.querySelectorAll('tr[onclick]'), function (r) {
			if (r.querySelector('a[href], button, input, select, textarea')) { return; }
			// a row laid out as display: contents (the tiles of the home page) cannot take focus
			if (win.getComputedStyle && win.getComputedStyle(r).display == 'contents') { return; }
			r.tabIndex = 0;
			r.className += ' adm-rowkey';
			r.addEventListener('keydown', function (e) {
				if (e.target !== r || (e.key != 'Enter' && e.keyCode != 13)) { return; }
				e.preventDefault();
				r.click();
			});
		});
	}

	// ---- marks: classes on the Y/N cells and on the action links of a listing ----
	function marks() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		each(main.querySelectorAll('table.adm-list tr.records_list_x, table.adm-list tr.records_list_y'), function (r) {
			if (r.cells.length > 14) { return; }
			each(r.cells, function (c) {
				if (c.querySelector('input, select, textarea, img, table')) { return; }
				var t = clean(c.textContent), a = c.querySelectorAll('a[href]');
				if (!a.length && (t == 'Y' || t == 'N')) { c.className += (c.className ? ' ' : '') + 'adm-yn adm-yn-' + t.toLowerCase(); return; }
				// an action sits alone in a column that carries its name (MODIFY under MODIFY):
				// a record id written in capitals is not one
				var table = r.parentNode.parentNode, head = table.querySelector('tr[bgcolor="black" i], tr:has(> th)');
				var h = head && head.cells.length == r.cells.length ? clean(head.cells[c.cellIndex].textContent) : '';
				if (a.length == 1 && t.length > 2 && h.toUpperCase() == t.toUpperCase()) { a[0].className += (a[0].className ? ' ' : '') + 'adm-act'; }
			});
		});
	}

	// ---- sections: the titled parts of a long form, as an index beside it ----
	function sections() {
		var main = doc.querySelector('main.adm-content');
		if (!main) { return; }
		each(main.querySelectorAll('table.adm-form'), function (table) {
			var found = [];
			each(table.rows, function (r) {
				if (r.parentNode.parentNode !== table && r.parentNode !== table) { return; }
				if (r.cells.length != 1 || r.cells[0].colSpan < 2) { return; }
				var c = r.cells[0], t = clean(c.textContent).replace(/:$/, '');
				if (c.querySelector('input, select, textarea, img, table, a') || !c.querySelector('font[color="white" i] b')) { return; }
				if (t.length < 3 || t.length > 90) { return; }
				if (!/(^|\s)adm-section(\s|$)/.test(r.className)) { r.className += (r.className ? ' ' : '') + 'adm-section'; }
				found.push([r, t]);
			});
			if (found.length < 3) { return; }

			// one part at a time, or all of them; the search looks in the labels of every part.
			// Rows are only hidden: every field stays in the form and is sent as always.
			var parts = [{ name: txt('general', 'General'), head: null, rows: [] }], at = 0, always = [];
			each(table.rows, function (r) {
				if (r.parentNode.parentNode !== table && r.parentNode !== table) { return; }
				for (var k = 0; k < found.length; k++) {
					if (found[k][0] === r) { parts.push({ name: found[k][1], head: r, rows: [r] }); at = parts.length - 1; return; }
				}
				if (/(^|\s)adm-hid(\s|$)/.test(r.className) || r.querySelector('td[colspan] input[type=submit]')) { always.push(r); return; }
				parts[at].rows.push(r);
			});
			if (!parts[0].rows.length) { parts.shift(); }

			var nav = make('nav', 'adm-sections'), items = [], current = 0, key = '';
			nav.setAttribute('aria-label', txt('sections', 'Sections'));
			try { key = 'adm_part_' + ((win.location.search.match(/[?&]ADD=(\d+)/) || [])[1] || (doc.querySelector('input[name=ADD]') || {}).value || ''); } catch (e) { key = ''; }
			// a save (ADD=4...) comes back to the same form (ADD=3...)
			key = key.replace(/^(adm_part_)4/, '$13');
			var find = make('input', 'adm-filter-box adm-sections-find');
			find.type = 'search';
			find.setAttribute('form', 'adm-ui-none');
			find.setAttribute('autocomplete', 'off');
			find.setAttribute('aria-label', txt('find-setting', 'Find a setting'));
			find.placeholder = txt('find-setting', 'Find a setting');
			nav.appendChild(find);
			var none = make('p', 'adm-sections-none', txt('no-setting', 'No setting matches'));
			none.hidden = true;
			nav.appendChild(none);

			function off(r, hide) { r.classList.toggle('adm-part-off', hide); }
			function label(r) { return r.cells.length ? clean(r.cells[0].textContent).toLowerCase() : ''; }
			function show() {
				var q = clean(find.value).toLowerCase(), hits = 0;
				each(parts, function (p, k) {
					var any = false;
					each(p.rows, function (r) {
						if (r === p.head) { return; }
						var hit = q ? label(r).indexOf(q) >= 0 : (current < 0 || current == k);
						if (hit) { any = true; hits++; }
						off(r, !hit);
					});
					if (p.head) { off(p.head, !(any || (!q && current == k))); }
				});
				none.hidden = !q || hits > 0;
				each(items, function (b, k) { b.setAttribute('aria-pressed', !q && k - 1 == current ? 'true' : 'false'); });
			}
			function choose(k, keep) {
				current = k;
				find.value = '';
				if (keep) { try { win.sessionStorage.setItem(key, k < 0 ? '*' : parts[k].name); } catch (e) {} }
				show();
			}
			function add(k, name) {
				var b = make('button', 'adm-sections-item', name);
				b.type = 'button';
				b.setAttribute('form', 'adm-ui-none');
				b.addEventListener('click', function () {
					choose(k, true);
					// the part starts at the top of the form: bring it back when it is above the window
					if (nav.getBoundingClientRect().top < 0 || table.getBoundingClientRect().top < 0) { table.scrollIntoView({ block: 'start' }); }
				});
				items.push(b);
				nav.appendChild(b);
			}
			add(-1, txt('all-settings', 'All settings'));
			each(parts, function (p, k) { add(k, p.name); });
			find.addEventListener('input', show);
			find.addEventListener('keydown', function (e) { if (e.key == 'Enter' || e.keyCode == 13) { e.preventDefault(); } });

			var kept = '';
			try { kept = win.sessionStorage.getItem(key) || ''; } catch (e) {}
			if (kept == '*') { current = -1; }
			else { each(parts, function (p, k) { if (p.name == kept) { current = k; } }); }
			// a link to a place inside the form (System Settings#screen_colors) opens its part
			function fromHash() {
				var id = decodeURIComponent(win.location.hash.slice(1)), t = id ? (doc.getElementById(id) || doc.getElementsByName(id)[0]) : null;
				if (!t || !table.contains(t)) { return; }
				each(parts, function (p, k) { each(p.rows, function (r) { if (r.contains(t)) { choose(k, false); t.scrollIntoView(); } }); });
			}
			table.parentNode.insertBefore(nav, table);
			table.classList.add('adm-has-parts');
			show();
			fromHash();
			win.addEventListener('hashchange', fromHash);
			// a field the browser refuses (a required one, a number out of range) has to be on screen
			table.addEventListener('invalid', function (e) {
				var r = e.target.closest ? e.target.closest('tr.adm-part-off') : null;
				if (r) { choose(-1, false); }
			}, true);
			// printing takes the whole form
			win.addEventListener('beforeprint', function () { table.classList.add('adm-print-all'); });
			win.addEventListener('afterprint', function () { table.classList.remove('adm-print-all'); });
		});
	}

	// ---- hubs: the page of settings (ADD=999998) and the page of reports (ADD=999999) ----
	// The links are moved, not copied: the ones the system hides for this user are not there.
	function hubs() {
		var main = doc.querySelector('main.adm-content'), add = (win.location.search.match(/[?&]ADD=(\d+)/) || [])[1];
		if (!main || (add != '999998' && add != '999999')) { return; }
		var groups = [], from = null;

		if (add == '999998') {
			var kinds = [
				['phones', 'Phones and servers', /ADD=(10000000000|100000000000|1000000000000|140000000000|130000000000|195000000000)$/],
				['hours', 'Hours and shifts', /ADD=(100000000|130000000)$/],
				['audio', 'Audio', /audio_store|admin_soundboard|ADD=(160000000000|170000000000|197000000000|150000000000)$/],
				['screen', 'Agent screen', /admin_languages|ADD=(180000000000|182000000000)$/],
				['results', 'Statuses and numbers', /ADD=(321111111111111|193000000000|196000000000|190000000000|198000000000)$/],
				['system', 'System', /./]
			];
			each(kinds, function (k) { groups.push({ name: txt('hub-' + k[0], k[1]), items: [], test: k[2] }); });
			each(main.querySelectorAll('tr.adminmenu_style_selected a > span'), function (span) {
				var a = span.parentNode;
				for (var i = 0; i < groups.length; i++) {
					if (groups[i].test.test(a.getAttribute('href'))) { groups[i].items.push(a); break; }
				}
				from = from || a;
			});
			// up to the table that holds the columns of tiles
			while (from && from.parentNode !== main && !(from.tagName == 'TABLE' && from.width == '800')) { from = from.parentNode; }
		} else {
			each(main.querySelectorAll('ul'), function (ul) {
				var b = ul.previousElementSibling;
				while (b && b.tagName == 'BR') { b = b.previousElementSibling; }
				if (!b || b.tagName != 'B') { return; }
				groups.push({ name: clean(b.textContent), items: [].slice.call(ul.children) });
				from = from || ul;
			});
			while (from && from.tagName != 'TABLE') { from = from.parentNode; }
		}
		if (!from || from === main || !from.parentNode) { return; }

		var hub = make('div', 'adm-hub'), cards = make('div', 'adm-hub-cards');
		var find = make('input', 'adm-filter-box adm-hub-find');
		find.type = 'search';
		find.setAttribute('autocomplete', 'off');
		var hint = add == '999998' ? txt('find-setting', 'Find a setting') : txt('find-report', 'Find a report');
		find.setAttribute('aria-label', hint);
		find.placeholder = hint;
		var none = make('p', 'adm-hub-none', add == '999998' ? txt('no-setting', 'No setting matches') : txt('no-report', 'No report matches'));
		none.hidden = true;
		none.setAttribute('role', 'status');
		hub.appendChild(find);
		hub.appendChild(none);
		hub.appendChild(cards);
		each(groups, function (g) {
			if (!g.items.length) { return; }
			var card = make('section', 'adm-hub-card'), list = make('ul');
			card.appendChild(make('h2', '', g.name));
			each(g.items, function (el) {
				var li = el;
				if (el.tagName != 'LI') { li = make('li'); li.appendChild(el); }
				list.appendChild(li);
			});
			card.appendChild(list);
			cards.appendChild(card);
		});
		from.parentNode.insertBefore(hub, from);
		from.style.display = 'none';
		find.addEventListener('input', function () {
			var q = clean(find.value).toLowerCase(), hits = 0;
			each(cards.children, function (card) {
				var any = false;
				each(card.querySelectorAll('li'), function (li) {
					var hit = !q || clean(li.textContent).toLowerCase().indexOf(q) >= 0;
					li.hidden = !hit;
					if (hit) { any = true; hits++; }
				});
				card.hidden = !any;
			});
			none.hidden = hits > 0;
		});
	}

	function start() {
		run('menu', menu);
		run('hubs', hubs);
		run('sections', sections);
		run('save row', saveRow);
		run('confirm', confirmLinks);
		run('notices', notices);
		run('help', help);
		run('lists', lists);
		run('marks', marks);
		run('row keys', rowKeys);
	}
	if (doc.readyState == 'loading') { doc.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
