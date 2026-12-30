/* SEHENSWERT – Verhalten im Browser. Wird schrittweise aus dem Prototyp übernommen. */
(() => {
	const menue = document.getElementById('sw-menue');
	const knoepfe = document.querySelectorAll('[data-sw-menue]');
	const setze = (an) => {
		if (!menue) return;
		menue.hidden = !an;
		knoepfe.forEach((k) => k.setAttribute('aria-expanded', an ? 'true' : 'false'));
		document.documentElement.style.overflow = an ? 'hidden' : '';
	};
	knoepfe.forEach((k) => k.addEventListener('click', () => setze(menue.hidden)));
	document.querySelectorAll('[data-sw-menue-zu]').forEach((k) => k.addEventListener('click', () => setze(false)));
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setze(false); });

	// Merkliste (localStorage k4merk wie im Prototyp: [{t: a|e|o|t, id}]).
	const lies = () => { try { return JSON.parse(localStorage.getItem('k4merk') || '[]'); } catch (e) { return []; } };
	const zaehler = () => {
		const el = document.querySelector('[data-sw-merk-n]');
		if (!el) return;
		const n = lies().length;
		el.textContent = n; el.hidden = !n;
	};
	const merkKnopf = (k) => {
		const [t, id] = k.dataset.swMerk.split(':');
		const an = lies().some((m) => m.t === t && String(m.id) === id);
		k.setAttribute('aria-pressed', an ? 'true' : 'false');
		k.textContent = an ? 'Gemerkt' : 'Merken';
	};
	// Kleine Merk-Knöpfe (nur Symbol) in Listen.
	document.querySelectorAll('[data-sw-merk-icon]').forEach((k) => {
		const [t, id] = k.dataset.swMerkIcon.split(':');
		const setz = () => k.setAttribute('aria-pressed', lies().some((m) => m.t === t && String(m.id) === id) ? 'true' : 'false');
		setz();
		k.addEventListener('click', () => {
			let l = lies();
			const da = l.some((m) => m.t === t && String(m.id) === id);
			l = da ? l.filter((m) => !(m.t === t && String(m.id) === id)) : l.concat([{ t, id: Number(id) }]);
			try { localStorage.setItem('k4merk', JSON.stringify(l)); } catch (e) {}
			setz(); zaehler();
		});
	});
	document.querySelectorAll('[data-sw-merk]').forEach((k) => {
		merkKnopf(k);
		k.addEventListener('click', () => {
			const [t, id] = k.dataset.swMerk.split(':');
			let l = lies();
			const da = l.some((m) => m.t === t && String(m.id) === id);
			l = da ? l.filter((m) => !(m.t === t && String(m.id) === id)) : l.concat([{ t, id: Number(id) }]);
			try { localStorage.setItem('k4merk', JSON.stringify(l)); } catch (e) {}
			merkKnopf(k); zaehler();
		});
	});
	zaehler();

	// Kalender-Menü („In meinen Kalender“, „Letzten Tag eintragen“).
	document.querySelectorAll('[data-sw-kal]').forEach((w) => {
		const b = w.querySelector('button');
		const m = w.querySelector('.kal-menu');
		if (!b || !m) return;
		const setz = (an) => { m.hidden = !an; b.setAttribute('aria-expanded', an ? 'true' : 'false'); };
		b.addEventListener('click', (e) => { e.stopPropagation(); setz(m.hidden); });
		m.addEventListener('click', () => setz(false));
		document.addEventListener('click', (e) => { if (!w.contains(e.target)) setz(false); });
		document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setz(false); });
	});

	// Übersicht Ausstellungen: Zeitraum, Region, Suche, Sortierung.
	const au = document.querySelector('[data-sw-ausst]');
	if (au) {
		const st = { zeit: 'alle', region: '', q: '', sort: 'ende' };
		const raster = au.querySelector('[data-sw-raster]');
		const karten = [...au.querySelectorAll('.as-karte')];
		const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
		const knopf = (sel, wert) => au.querySelectorAll(sel).forEach((b) => b.setAttribute('aria-pressed', b.dataset[Object.keys(b.dataset)[0]] === wert ? 'true' : 'false'));
		const zeige = () => {
			let n = 0;
			const q = norm(st.q.trim());
			karten.forEach((k) => {
				const ok = (st.zeit === 'alle' || (st.zeit === 'bald' ? k.dataset.bald === '1' : k.dataset.zeit === st.zeit))
					&& (!st.region || k.dataset.region === st.region)
					&& (!q || norm(k.dataset.such).includes(q));
				k.hidden = !ok; if (ok) n++;
			});
			const sorter = { ende: (a, b) => a.dataset.reihe - b.dataset.reihe, beginn: (a, b) => b.dataset.beginn.localeCompare(a.dataset.beginn), titel: (a, b) => a.dataset.titel.localeCompare(b.dataset.titel, 'de') }[st.sort];
			karten.slice().sort(sorter).forEach((k) => raster.appendChild(k));
			au.querySelector('[data-sw-anzahl]').textContent = n;
			au.querySelector('[data-sw-leer]').hidden = n > 0;
			au.querySelector('[data-sw-reset]').hidden = st.zeit === 'alle' && !st.region && !st.q;
			knopf('[data-sw-zeit]', st.zeit); knopf('[data-sw-region]', st.region); knopf('[data-sw-sort]', st.sort);
		};
		au.querySelectorAll('[data-sw-zeit]').forEach((b) => b.addEventListener('click', () => { st.zeit = b.dataset.swZeit; zeige(); }));
		au.querySelectorAll('[data-sw-region]').forEach((b) => b.addEventListener('click', () => { st.region = b.dataset.swRegion; zeige(); }));
		au.querySelectorAll('[data-sw-sort]').forEach((b) => b.addEventListener('click', () => { st.sort = b.dataset.swSort; zeige(); }));
		const qf = au.querySelector('[data-sw-q]');
		if (qf) qf.addEventListener('input', () => { st.q = qf.value; zeige(); });
		au.querySelector('[data-sw-reset]').addEventListener('click', () => { st.zeit = 'alle'; st.region = ''; st.q = ''; if (qf) qf.value = ''; zeige(); });
	}

	// Kalender: Tag und Art filtern.
	const kal = document.querySelector('[data-sw-kalender]');
	if (kal) {
		const st = { tag: '', typ: '' };
		const zeige = () => {
			let gesamt = 0;
			kal.querySelectorAll('.kal-tag').forEach((sec) => {
				let n = 0;
				sec.querySelectorAll('.ev').forEach((e) => { const ok = !st.typ || e.dataset.typ === st.typ; e.hidden = !ok; if (ok) n++; });
				const sichtbar = n > 0 && (!st.tag || sec.dataset.tag === st.tag);
				sec.hidden = !sichtbar; if (sichtbar) gesamt += n;
				const z = sec.querySelector('[data-sw-n]'); if (z) z.textContent = n;
			});
			kal.querySelector('[data-sw-leer]').hidden = gesamt > 0;
			kal.querySelectorAll('[data-sw-tag]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swTag === st.tag ? 'true' : 'false'));
			kal.querySelectorAll('[data-sw-typ]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swTyp === st.typ ? 'true' : 'false'));
		};
		kal.querySelectorAll('[data-sw-tag]').forEach((b) => b.addEventListener('click', () => { st.tag = st.tag === b.dataset.swTag ? '' : b.dataset.swTag; zeige(); }));
		kal.querySelectorAll('[data-sw-typ]').forEach((b) => b.addEventListener('click', () => { st.typ = b.dataset.swTyp; zeige(); }));
		const alle = kal.querySelector('[data-sw-alle]'); if (alle) alle.addEventListener('click', () => { st.tag = ''; st.typ = ''; zeige(); });
	}

	// Orte: Art, Region, laufende Ausstellung, Suche.
	const ol = document.querySelector('[data-sw-orte]');
	if (ol) {
		const st = { typ: '', region: '', lauf: false, q: '' };
		const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
		const zeige = () => {
			let n = 0;
			ol.querySelectorAll('.gruppe').forEach((g) => {
				let m = 0;
				g.querySelectorAll('.ortz').forEach((a) => {
					const ok = (!st.typ || a.dataset.typ === st.typ) && (!st.region || a.dataset.region === st.region) && (!st.lauf || a.dataset.lauf === '1') && (!st.q || a.dataset.such.includes(st.q));
					a.hidden = !ok; if (ok) m++;
				});
				g.hidden = m === 0; n += m;
			});
			ol.querySelector('[data-sw-anz]').textContent = n;
			ol.querySelector('[data-sw-leer]').hidden = n > 0;
			ol.querySelector('[data-sw-reset]').hidden = !(st.typ || st.region || st.lauf || st.q);
			ol.querySelectorAll('[data-sw-typ]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swTyp === st.typ ? 'true' : 'false'));
			ol.querySelectorAll('[data-sw-region]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swRegion === st.region ? 'true' : 'false'));
			ol.querySelector('[data-sw-lauf]').setAttribute('aria-pressed', st.lauf ? 'true' : 'false');
		};
		ol.querySelectorAll('[data-sw-typ]').forEach((b) => b.addEventListener('click', () => { st.typ = b.dataset.swTyp; zeige(); }));
		ol.querySelectorAll('[data-sw-region]').forEach((b) => b.addEventListener('click', () => { st.region = st.region === b.dataset.swRegion ? '' : b.dataset.swRegion; zeige(); }));
		ol.querySelector('[data-sw-lauf]').addEventListener('click', () => { st.lauf = !st.lauf; zeige(); });
		const q = ol.querySelector('[data-sw-q]'); q.addEventListener('input', () => { st.q = norm(q.value.trim()); zeige(); });
		ol.querySelector('[data-sw-reset] button').addEventListener('click', () => { st.typ = ''; st.region = ''; st.lauf = false; st.q = ''; q.value = ''; zeige(); });
	}

	// Newsletter: Anmeldung ist noch nicht freigeschaltet.
	const nl = document.querySelector('[data-sw-newsletter]');
	if (nl) nl.addEventListener('submit', (e) => {
		e.preventDefault();
		const s = nl.querySelector('[data-sw-nl-status]');
		if (s) { s.textContent = 'Die Anmeldung startet mit dem Launch von SEHENSWERT.'; s.hidden = false; }
	});
})();
