/* In der Nähe: Liste nach Entfernung filtern und sortieren. Standort bleibt im Browser. */
(() => {
	'use strict';
	const box = document.querySelector('[data-sw-naehe]');
	const liste = document.querySelector('[data-nh-liste]');
	if (!box || !liste) return;
	const cfg = JSON.parse(box.dataset.swNaehe);
	const zeilen = [...liste.querySelectorAll('.nh-zeile')];
	const status = box.querySelector('[data-nh-status]');
	const hinweis = box.querySelector('[data-nh-hinweis]');
	const leer = document.querySelector('[data-nh-leer]');
	const st = { von: cfg.start, name: 'Münster', r: 15, offen: false, lauf: false };
	const km = (d) => (d < 10 ? d.toFixed(1).replace('.', ',') : Math.round(d).toLocaleString('de-DE')) + ' km';
	const dist = (a, b) => {
		const R = 6371, r = Math.PI / 180;
		const dLa = (b[0] - a[0]) * r, dLo = (b[1] - a[1]) * r;
		const h = Math.sin(dLa / 2) ** 2 + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLo / 2) ** 2;
		return 2 * R * Math.asin(Math.sqrt(h));
	};
	const druecke = (sel, el) => box.querySelectorAll(sel).forEach((b) => b.setAttribute('aria-pressed', String(b === el)));

	const zeige = () => {
		const l = zeilen.map((z) => ({ z, d: dist(st.von, [Number(z.dataset.la), Number(z.dataset.lo)]) })).sort((a, b) => a.d - b.d);
		const ids = [];
		l.forEach(({ z, d }) => {
			const ok = (!st.r || d <= st.r) && (!st.offen || z.dataset.k === 'offen') && (!st.lauf || Number(z.dataset.na) > 0);
			z.hidden = !ok;
			z.querySelector('[data-nh-km]').textContent = km(d);
			liste.appendChild(z);
			if (ok) ids.push(Number(z.dataset.id));
		});
		const n = ids.length;
		status.textContent = `${n} ${n === 1 ? 'Ort' : 'Orte'}${st.offen ? ' jetzt geöffnet' : ''}${st.lauf ? ' mit Ausstellung' : ''}${st.r ? ` bis ${st.r} km` : ''} ${st.name === 'Mein Standort' ? 'um deinen Standort' : 'um ' + st.name}`;
		leer.hidden = n > 0;
		document.dispatchEvent(new CustomEvent('sw-karte-nur', { detail: ids }));
	};

	box.querySelectorAll('[data-nh-stadt]').forEach((b) => b.addEventListener('click', () => {
		st.von = cfg.staedte[b.dataset.nhStadt]; st.name = b.dataset.nhStadt; hinweis.hidden = true;
		druecke('[data-nh-stadt],[data-nh-geo]', b); zeige();
	}));
	const geo = box.querySelector('[data-nh-geo]');
	geo.addEventListener('click', () => {
		if (!navigator.geolocation) { hinweis.textContent = 'Dein Browser gibt keinen Standort heraus. Wähl bitte eine Stadt.'; hinweis.hidden = false; return; }
		hinweis.textContent = 'Standort wird ermittelt …'; hinweis.hidden = false;
		navigator.geolocation.getCurrentPosition((p) => {
			const hier = [p.coords.latitude, p.coords.longitude];
			if (dist(hier, cfg.start) > 150) {
				hinweis.textContent = 'Du bist gerade weiter weg vom Münsterland. Wir zeigen trotzdem alles nach Entfernung von dir; mit „Alle“ siehst du jedes Haus.';
				st.r = 0; druecke('[data-nh-r]', box.querySelector('[data-nh-r="0"]'));
			} else { hinweis.hidden = true; }
			st.von = hier; st.name = 'Mein Standort'; druecke('[data-nh-stadt],[data-nh-geo]', geo); zeige();
		}, () => { hinweis.textContent = 'Den Standort konnten wir nicht abfragen. Wähl bitte eine Stadt.'; hinweis.hidden = false; }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
	});
	box.querySelectorAll('[data-nh-r]').forEach((b) => b.addEventListener('click', () => { st.r = Number(b.dataset.nhR); druecke('[data-nh-r]', b); zeige(); }));
	box.querySelector('[data-nh-offen]').addEventListener('click', (e) => { st.offen = !st.offen; e.currentTarget.setAttribute('aria-pressed', String(st.offen)); zeige(); });
	box.querySelector('[data-nh-lauf]').addEventListener('click', (e) => { st.lauf = !st.lauf; e.currentTarget.setAttribute('aria-pressed', String(st.lauf)); zeige(); });
	const weiter = document.querySelector('[data-nh-weiter]');
	if (weiter) weiter.addEventListener('click', () => {
		const stufen = [5, 15, 30, 60, 0], i = stufen.indexOf(st.r);
		st.r = stufen[Math.min(stufen.length - 1, i + 1)];
		druecke('[data-nh-r]', box.querySelector(`[data-nh-r="${st.r}"]`)); zeige();
	});
	if (location.hash === '#standort') geo.click();
})();
