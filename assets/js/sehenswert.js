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

	// Newsletter: Anmeldung ist noch nicht freigeschaltet.
	const nl = document.querySelector('[data-sw-newsletter]');
	if (nl) nl.addEventListener('submit', (e) => {
		e.preventDefault();
		const s = nl.querySelector('[data-sw-nl-status]');
		if (s) { s.textContent = 'Die Anmeldung startet mit dem Launch von SEHENSWERT.'; s.hidden = false; }
	});
})();
