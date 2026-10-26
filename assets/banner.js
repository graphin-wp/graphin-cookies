/* Graph'in Cookies — bandeau de consentement */
(function (w, d) {
	'use strict';
	var C = w.GCOOK_CFG;
	if (!C || w.GCook) { return; }

	var NAME = 'gcook_consent';
	var root = null;
	var reopenBtn = null;
	var lastFocus = null;

	function cats() {
		var out = [];
		for (var i = 0; i < C.cats.length; i++) {
			if (!C.cats[i].required) { out.push(C.cats[i].id); }
		}
		return out;
	}

	function uid() {
		if (w.crypto && w.crypto.randomUUID) { return w.crypto.randomUUID(); }
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
			var r = Math.random() * 16 | 0;
			return (c === 'x' ? r : (r & 3 | 8)).toString(16);
		});
	}

	function el(tag, cls, text) {
		var e = d.createElement(tag);
		if (cls) { e.className = cls; }
		if (text) { e.textContent = text; }
		return e;
	}

	/* ---------- Enregistrement du choix ---------- */

	function save(choices, action) {
		var prev = C.state;
		var o = {
			r: C.rev,
			t: Math.floor(Date.now() / 1000),
			id: (prev && prev.id) || uid(),
			c: choices
		};
		var maxAge = C.months * 30 * 86400;
		d.cookie = NAME + '=' + encodeURIComponent(JSON.stringify(o)) + ';path=/;max-age=' + maxAge + ';SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
		C.state = o;

		var revoked = false;
		if (prev && prev.c) {
			for (var k in prev.c) {
				if (Object.prototype.hasOwnProperty.call(prev.c, k) && prev.c[k] && !choices[k]) { revoked = true; }
			}
		}

		updateGtag();
		log(o, action);
		close();
		showReopen();

		try {
			d.dispatchEvent(new CustomEvent('gcook:change', { detail: { choices: choices, action: action } }));
		} catch (e) {}

		if (revoked) {
			cleanCookies();
			setTimeout(function () { location.reload(); }, 400);
			return;
		}
		unblock();
	}

	function updateGtag() {
		if (typeof w.gtag !== 'function') { return; }
		var g = function (c) { return C.granted(c) ? 'granted' : 'denied'; };
		w.gtag('consent', 'update', {
			ad_storage: g('marketing'),
			ad_user_data: g('marketing'),
			ad_personalization: g('marketing'),
			analytics_storage: g('analytics')
		});
		if (w.dataLayer) { w.dataLayer.push({ event: 'gcook_consent_update' }); }
	}

	function log(o, action) {
		if (!C.log) { return; }
		try {
			var fd = new FormData();
			fd.append('action', 'gcook_log');
			fd.append('id', o.id);
			fd.append('c', JSON.stringify(o.c));
			fd.append('a', action);
			fd.append('r', String(o.r));
			fd.append('u', location.pathname);
			if (navigator.sendBeacon && navigator.sendBeacon(C.ajax, fd)) { return; }
			if (w.fetch) { w.fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }); }
		} catch (e) {}
	}

	function cleanCookies() {
		var prefixes = ['_ga', '_gid', '_gat', '_gcl', '_fbp', '_fbc', '_uet', '_hj'];
		var host = location.hostname;
		var parts = host.split('.');
		var domains = ['', host];
		for (var i = 1; i < parts.length - 1; i++) { domains.push('.' + parts.slice(i).join('.')); }
		var all = d.cookie.split(';');
		for (var j = 0; j < all.length; j++) {
			var name = all[j].split('=')[0].replace(/^\s+/, '');
			for (var p = 0; p < prefixes.length; p++) {
				if (name.indexOf(prefixes[p]) === 0) {
					for (var k = 0; k < domains.length; k++) {
						d.cookie = name + '=;path=/;max-age=0' + (domains[k] ? ';domain=' + domains[k] : '');
					}
				}
			}
		}
	}

	/* ---------- Déblocage des contenus ---------- */

	function runScripts(list, i) {
		if (i >= list.length) { return; }
		var old = list[i];
		var cat = old.getAttribute('data-gcook');
		if (!C.granted(cat) || !old.parentNode) { runScripts(list, i + 1); return; }

		var s = d.createElement('script');
		var src = old.getAttribute('data-gcook-src') || old.getAttribute('src');
		for (var a = 0; a < old.attributes.length; a++) {
			var n = old.attributes[a].name;
			if (n === 'type' || n === 'src' || n.indexOf('data-gcook') === 0) { continue; }
			s.setAttribute(n, old.attributes[a].value);
		}
		var type = old.getAttribute('data-gcook-type');
		if (type) { s.setAttribute('type', type); }

		if (src) {
			var done = false;
			var next = function () { if (!done) { done = true; runScripts(list, i + 1); } };
			s.onload = next;
			s.onerror = next;
			setTimeout(next, 3000);
			s.src = src;
			old.parentNode.replaceChild(s, old);
		} else {
			s.text = old.text || old.textContent || '';
			old.parentNode.replaceChild(s, old);
			runScripts(list, i + 1);
		}
	}

	function unblockFrame(f) {
		var cat = f.getAttribute('data-gcook');
		if (!C.granted(cat)) { return; }
		var src = f.getAttribute('data-gcook-src');
		var dsrc = f.getAttribute('data-gcook-datasrc');
		f.removeAttribute('srcdoc');
		f.removeAttribute('data-gcook');
		f.removeAttribute('data-gcook-src');
		f.removeAttribute('data-gcook-datasrc');
		if (dsrc) { f.setAttribute('data-src', dsrc); }
		if (src) { f.setAttribute('src', src); }
	}

	function unblockTemplates() {
		var tpls = d.querySelectorAll('template[data-gcook-cat]');
		for (var i = 0; i < tpls.length; i++) {
			var t = tpls[i];
			if (!C.granted(t.getAttribute('data-gcook-cat'))) { continue; }
			var frag = d.importNode(t.content, true);
			var scripts = frag.querySelectorAll('script');
			for (var j = 0; j < scripts.length; j++) {
				scripts[j].setAttribute('data-gcook', t.getAttribute('data-gcook-cat'));
				scripts[j].setAttribute('data-gcook-type', scripts[j].getAttribute('type') || '');
				scripts[j].setAttribute('type', 'text/plain');
			}
			t.parentNode.insertBefore(frag, t);
			t.parentNode.removeChild(t);
		}
	}

	function unblock() {
		unblockTemplates();
		var frames = d.querySelectorAll('iframe[data-gcook]');
		for (var i = 0; i < frames.length; i++) { unblockFrame(frames[i]); }
		var list = d.querySelectorAll('script[type="text/plain"][data-gcook]');
		runScripts(Array.prototype.slice.call(list), 0);
	}

	function watchDom() {
		if (!w.MutationObserver) { return; }
		var mo = new MutationObserver(function (records) {
			if (!C.state) { return; }
			var scripts = [];
			for (var r = 0; r < records.length; r++) {
				var nodes = records[r].addedNodes;
				for (var n = 0; n < nodes.length; n++) {
					var node = nodes[n];
					if (node.nodeType !== 1) { continue; }
					var frames = node.matches && node.matches('iframe[data-gcook]') ? [node] : (node.querySelectorAll ? node.querySelectorAll('iframe[data-gcook]') : []);
					for (var f = 0; f < frames.length; f++) { unblockFrame(frames[f]); }
					if (node.matches && node.matches('script[type="text/plain"][data-gcook]')) { scripts.push(node); }
				}
			}
			if (scripts.length) { runScripts(scripts, 0); }
		});
		mo.observe(d.documentElement, { childList: true, subtree: true });
	}

	/* ---------- Interface ---------- */

	function buildPanel(current) {
		var panel = el('div', 'gcook__panel');
		panel.hidden = true;
		for (var i = 0; i < C.cats.length; i++) {
			var cat = C.cats[i];
			var row = el('div', 'gcook__cat');
			var head = el('label', 'gcook__cat-head');
			var box = el('input');
			box.type = 'checkbox';
			box.name = 'gcook_' + cat.id;
			box.value = cat.id;
			if (cat.required) {
				box.checked = true;
				box.disabled = true;
			} else {
				box.checked = !!(current && current[cat.id]);
			}
			head.appendChild(box);
			head.appendChild(el('span', 'gcook__cat-label', cat.label));
			if (cat.required) { head.appendChild(el('span', 'gcook__cat-always', C.t.always)); }
			row.appendChild(head);
			row.appendChild(el('p', 'gcook__cat-desc', cat.desc));
			if (cat.services && cat.services.length) {
				row.appendChild(el('p', 'gcook__cat-svc', C.t.services + ' ' + cat.services.join(', ')));
			}
			panel.appendChild(row);
		}
		var actions = el('div', 'gcook__btns');
		var saveBtn = el('button', 'gcook__btn', C.t.save);
		saveBtn.type = 'button';
		saveBtn.addEventListener('click', function () {
			var choices = {};
			var list = cats();
			for (var j = 0; j < list.length; j++) {
				var input = panel.querySelector('input[value="' + list[j] + '"]');
				choices[list[j]] = !!(input && input.checked);
			}
			save(choices, 'custom');
		});
		actions.appendChild(saveBtn);
		panel.appendChild(actions);
		return panel;
	}

	function all(value) {
		var out = {};
		var list = cats();
		for (var i = 0; i < list.length; i++) { out[list[i]] = value; }
		return out;
	}

	function render(openPanel) {
		close();
		lastFocus = d.activeElement;

		var isModal = C.layout === 'modal';
		root = el('div', 'gcook gcook--' + C.layout);
		root.setAttribute('data-gcook-skip', '');

		var dialog = el('div', 'gcook__dialog');
		dialog.setAttribute('role', 'dialog');
		dialog.setAttribute('aria-labelledby', 'gcook-title');
		dialog.setAttribute('aria-describedby', 'gcook-msg');
		if (isModal) { dialog.setAttribute('aria-modal', 'true'); }

		var top = el('div', 'gcook__top');
		var title = el('p', 'gcook__title', C.t.title);
		title.id = 'gcook-title';
		top.appendChild(title);

		var skip = el('button', 'gcook__skip', C.state ? C.t.close : C.t.skip);
		skip.type = 'button';
		skip.addEventListener('click', function () {
			if (C.state) { close(); showReopen(); return; }
			save(all(false), 'skip');
		});
		top.appendChild(skip);
		dialog.appendChild(top);

		var msg = el('p', 'gcook__msg', C.t.message);
		msg.id = 'gcook-msg';
		dialog.appendChild(msg);

		var links = el('p', 'gcook__links');
		if (C.policy) {
			var a1 = el('a', '', C.t.policy);
			a1.href = C.policy;
			links.appendChild(a1);
		}
		if (C.privacy) {
			var a2 = el('a', '', C.t.privacy);
			a2.href = C.privacy;
			links.appendChild(a2);
		}
		if (links.childNodes.length) { dialog.appendChild(links); }

		var panel = buildPanel(C.state ? C.state.c : null);

		var btns = el('div', 'gcook__btns');
		var refuse = el('button', 'gcook__btn', C.t.refuse);
		refuse.type = 'button';
		refuse.addEventListener('click', function () { save(all(false), 'refuse_all'); });
		var custom = el('button', 'gcook__btn gcook__btn--ghost', C.t.customize);
		custom.type = 'button';
		custom.setAttribute('aria-expanded', 'false');
		custom.addEventListener('click', function () {
			panel.hidden = !panel.hidden;
			custom.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
			root.classList.toggle('gcook--expanded', !panel.hidden);
			if (!panel.hidden) {
				var first = panel.querySelector('input:not([disabled])');
				if (first) { first.focus(); }
			}
		});
		var accept = el('button', 'gcook__btn', C.t.accept);
		accept.type = 'button';
		accept.addEventListener('click', function () { save(all(true), 'accept_all'); });

		btns.appendChild(refuse);
		btns.appendChild(accept);
		btns.appendChild(custom);
		dialog.appendChild(btns);
		dialog.appendChild(panel);

		root.appendChild(dialog);
		d.body.appendChild(root);
		hideReopen();

		if (openPanel) {
			panel.hidden = false;
			custom.setAttribute('aria-expanded', 'true');
			root.classList.add('gcook--expanded');
		}

		root.addEventListener('keydown', function (e) {
			if ((e.key === 'Escape' || e.keyCode === 27) && C.state) { close(); showReopen(); }
			if (isModal && (e.key === 'Tab' || e.keyCode === 9)) {
				var f = dialog.querySelectorAll('button, a[href], input:not([disabled])');
				var visible = [];
				for (var i = 0; i < f.length; i++) { if (f[i].offsetParent !== null) { visible.push(f[i]); } }
				if (!visible.length) { return; }
				var firstEl = visible[0];
				var lastEl = visible[visible.length - 1];
				if (e.shiftKey && d.activeElement === firstEl) { e.preventDefault(); lastEl.focus(); }
				else if (!e.shiftKey && d.activeElement === lastEl) { e.preventDefault(); firstEl.focus(); }
			}
		});

		if (isModal || openPanel || C.state) {
			setTimeout(function () { (openPanel ? (panel.querySelector('input:not([disabled])') || refuse) : refuse).focus(); }, 30);
		}
		w.requestAnimationFrame(function () { if (root) { root.classList.add('gcook--in'); } });
	}

	function close() {
		if (root && root.parentNode) { root.parentNode.removeChild(root); }
		root = null;
		if (lastFocus && lastFocus.focus && d.body.contains(lastFocus)) {
			try { lastFocus.focus(); } catch (e) {}
		}
		lastFocus = null;
	}

	function showReopen() {
		if (!C.reopenBtn) { return; }
		if (!reopenBtn) {
			reopenBtn = el('button', 'gcook-reopen');
			reopenBtn.type = 'button';
			reopenBtn.setAttribute('aria-label', C.t.reopen);
			reopenBtn.setAttribute('title', C.t.reopen);
			reopenBtn.setAttribute('data-gcook-skip', '');
			reopenBtn.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5zm-3.5 7a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm6 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm-7 2a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm4-4a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>';
			reopenBtn.addEventListener('click', function () { render(true); });
			d.body.appendChild(reopenBtn);
		}
		reopenBtn.hidden = false;
	}

	function hideReopen() {
		if (reopenBtn) { reopenBtn.hidden = true; }
	}

	/* ---------- API publique ---------- */

	w.GCook = {
		open: function () { render(true); },
		accept: function () { save(all(true), 'accept_all'); },
		refuse: function () { save(all(false), 'refuse_all'); },
		grant: function (cat) {
			var choices = {};
			var list = cats();
			for (var i = 0; i < list.length; i++) {
				choices[list[i]] = !!(C.state && C.state.c && C.state.c[list[i]]);
			}
			choices[cat] = true;
			save(choices, 'grant_' + cat);
		},
		granted: function (cat) { return C.granted(cat); },
		state: function () { return C.state; }
	};

	d.addEventListener('click', function (e) {
		var t = e.target;
		while (t && t !== d) {
			if (t.nodeType === 1) {
				var href = t.getAttribute('href');
				if ((t.classList && t.classList.contains('gcook-open')) || href === '#gcook' || href === '#cookies') {
					e.preventDefault();
					render(true);
					return;
				}
			}
			t = t.parentNode;
		}
	});

	function start() {
		watchDom();
		if (C.state) {
			unblock();
			showReopen();
		} else {
			render(false);
		}
	}

	if (d.readyState === 'loading') {
		d.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})(window, document);
