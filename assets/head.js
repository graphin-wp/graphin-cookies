(function (w, d) {
	'use strict';
	var C = w.GCOOK_CFG;
	if (!C) { return; }

	function read() {
		var m = d.cookie.match(/(?:^|;\s*)gcook_consent=([^;]+)/);
		if (!m) { return null; }
		try {
			var o = JSON.parse(decodeURIComponent(m[1]));
			if (!o || o.r !== C.rev || !o.c) { return null; }
			return o;
		} catch (e) { return null; }
	}

	C.state = read();
	C.granted = function (cat) {
		if (cat === 'necessary') { return true; }
		var s = C.state;
		return !!(s && s.c && s.c[cat]);
	};
	C.match = function (url) {
		if (!url) { return null; }
		url = String(url).toLowerCase();
		for (var cat in C.patterns) {
			if (!Object.prototype.hasOwnProperty.call(C.patterns, cat)) { continue; }
			var list = C.patterns[cat];
			for (var i = 0; i < list.length; i++) {
				if (url.indexOf(String(list[i]).toLowerCase()) !== -1) { return cat; }
			}
		}
		return null;
	};
	C.service = function (url) {
		try { return new URL(url, location.href).hostname.replace(/^www\./, ''); } catch (e) { return 'un service externe'; }
	};
	C.placeholder = function (url, cat) {
		var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); };
		return C.ph.split('{service}').join(esc(C.service(url))).split('{cat}').join(cat);
	};

	// Google Consent Mode v2 : tout est refusé par défaut, puis mis à jour selon le choix enregistré.
	w.dataLayer = w.dataLayer || [];
	if (typeof w.gtag !== 'function') {
		w.gtag = function () { w.dataLayer.push(arguments); };
	}
	var g = function (cat) { return C.granted(cat) ? 'granted' : 'denied'; };
	w.gtag('consent', 'default', {
		ad_storage: 'denied',
		ad_user_data: 'denied',
		ad_personalization: 'denied',
		analytics_storage: 'denied',
		functionality_storage: 'granted',
		security_storage: 'granted',
		wait_for_update: 500
	});
	w.gtag('set', 'ads_data_redaction', true);
	if (C.state) {
		w.gtag('consent', 'update', {
			ad_storage: g('marketing'),
			ad_user_data: g('marketing'),
			ad_personalization: g('marketing'),
			analytics_storage: g('analytics')
		});
	}

	// Interception des scripts et iframes ajoutés dynamiquement (GTM, cartes, lecteurs vidéo).
	var origCreate = d.createElement;
	var srcDesc = {
		script: w.HTMLScriptElement && Object.getOwnPropertyDescriptor(w.HTMLScriptElement.prototype, 'src'),
		iframe: w.HTMLIFrameElement && Object.getOwnPropertyDescriptor(w.HTMLIFrameElement.prototype, 'src')
	};

	d.createElement = function (tag) {
		var el = origCreate.apply(d, arguments);
		var t = String(tag).toLowerCase();
		if ((t !== 'script' && t !== 'iframe') || !srcDesc[t] || !srcDesc[t].set) { return el; }
		var desc = srcDesc[t];
		var setAttr = el.setAttribute;

		var block = function (value) {
			var cat = C.match(value);
			if (!cat || C.granted(cat)) { return false; }
			setAttr.call(el, 'data-gcook', cat);
			setAttr.call(el, 'data-gcook-src', value);
			if (t === 'script') {
				setAttr.call(el, 'data-gcook-type', el.getAttribute('type') || '');
				setAttr.call(el, 'type', 'text/plain');
			} else {
				setAttr.call(el, 'srcdoc', C.placeholder(value, cat));
			}
			return true;
		};

		try {
			Object.defineProperty(el, 'src', {
				configurable: true,
				get: function () { return desc.get.call(el); },
				set: function (v) { if (!block(v)) { desc.set.call(el, v); } }
			});
		} catch (e) {}

		el.setAttribute = function (name, value) {
			if (String(name).toLowerCase() === 'src' && block(value)) { return; }
			return setAttr.apply(el, arguments);
		};
		return el;
	};
})(window, document);
