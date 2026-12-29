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

	// Merkliste-Zähler (localStorage wie im Prototyp).
	try {
		const n = JSON.parse(localStorage.getItem('k4merk') || '[]').length;
		const el = document.querySelector('[data-sw-merk-n]');
		if (el && n) { el.textContent = n; el.hidden = false; }
	} catch (e) {}

	// Newsletter: Anmeldung ist noch nicht freigeschaltet.
	const nl = document.querySelector('[data-sw-newsletter]');
	if (nl) nl.addEventListener('submit', (e) => {
		e.preventDefault();
		const s = nl.querySelector('[data-sw-nl-status]');
		if (s) { s.textContent = 'Die Anmeldung startet mit dem Launch von SEHENSWERT.'; s.hidden = false; }
	});
})();
