/* SEHENSWERT Programm-Baustein. Einbinden: <div data-sehenswert-ort="ID"></div> + dieses Script. Keine Cookies, nichts von Dritten. */
(function () {
	var api = 'https://sehenswert.art/wp-json/sehenswert/v1/haus/';
	function el(tag, css, text) { var e = document.createElement(tag); if (css) e.style.cssText = css; if (text) e.textContent = text; return e; }
	function zeile(titel, rechts, url) {
		var a = el('a', 'display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-top:1px solid rgba(127,127,127,.3);color:inherit;text-decoration:none');
		a.href = url; a.target = '_blank'; a.rel = 'noopener';
		a.appendChild(el('span', '', titel)); a.appendChild(el('span', 'opacity:.65;white-space:nowrap', rechts));
		return a;
	}
	function zeige(box) {
		var id = parseInt(box.getAttribute('data-sehenswert-ort'), 10);
		if (!id) return;
		fetch(api + id, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
			if (!d) return;
			box.textContent = '';
			var w = el('div', 'font:inherit;color:inherit;border:1px solid currentColor;padding:20px 22px;max-width:640px;box-sizing:border-box');
			w.appendChild(el('div', 'font-size:.8em;letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px', 'Jetzt bei uns · ' + d.ort));
			if (d.ausst.length) d.ausst.forEach(function (a) { w.appendChild(zeile(a.titel, a.zeit, a.url)); });
			else w.appendChild(el('p', 'margin:8px 0;opacity:.65', 'Gerade keine Ausstellung eingetragen.'));
			if (d.termine.length) {
				w.appendChild(el('div', 'font-size:.8em;letter-spacing:.12em;text-transform:uppercase;margin:18px 0 8px', 'Nächste Termine'));
				d.termine.forEach(function (t) { w.appendChild(zeile(t.titel, t.wann, t.url)); });
			}
			var f = el('div', 'display:flex;justify-content:space-between;gap:12px;margin-top:12px;padding-top:10px;border-top:1px solid currentColor;font-size:.85em');
			var l = el('a', 'color:inherit;font-weight:600;letter-spacing:.08em;text-decoration:none', 'SEHENSWERT'); l.href = d.url; l.target = '_blank'; l.rel = 'noopener';
			var r = el('a', 'color:inherit', 'Was sonst in der Region läuft →'); r.href = d.home; r.target = '_blank'; r.rel = 'noopener';
			f.appendChild(l); f.appendChild(r); w.appendChild(f); box.appendChild(w);
		}).catch(function () {});
	}
	window.sehenswertBaustein = zeige;
	function los() { document.querySelectorAll('[data-sehenswert-ort]').forEach(zeige); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', los); else los();
})();
