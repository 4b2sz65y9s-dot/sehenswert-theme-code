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
			schreib(l);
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
			schreib(l);
			merkKnopf(k); zaehler();
		});
	});
	zaehler();

	// Konto: Merkliste mit dem Server abgleichen (nur angemeldet).
	const K = window.swKonto || {};
	function schreib(l) {
		try { localStorage.setItem('k4merk', JSON.stringify(l)); } catch (e) {}
		if (K.an) { clearTimeout(schreib.t); schreib.t = setTimeout(() => sende(lies()), 400); }
	}
	const sende = (l) => fetch(K.api + 'merkliste', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': K.nonce }, body: JSON.stringify({ liste: l }) }).catch(() => {});
	const neuMalen = () => {
		document.querySelectorAll('[data-sw-merk]').forEach(merkKnopf);
		document.querySelectorAll('[data-sw-merk-icon]').forEach((k) => { const [t, id] = k.dataset.swMerkIcon.split(':'); k.setAttribute('aria-pressed', lies().some((m) => m.t === t && String(m.id) === id) ? 'true' : 'false'); });
		zaehler();
		const n2 = document.querySelector('[data-sw-merk-n2]'); if (n2) n2.textContent = lies().length ? '(' + lies().length + ')' : '';
		document.dispatchEvent(new CustomEvent('sw-merk-neu'));
	};
	if (K.an) {
		fetch(K.api + 'merkliste', { credentials: 'same-origin', headers: { 'X-WP-Nonce': K.nonce } }).then((r) => r.ok ? r.json() : null).then((d) => {
			if (!d) return;
			const schon = localStorage.getItem('k4merk_konto') === String(K.u);
			const srv = d.liste || [];
			let l = srv.slice();
			if (!schon) {
				// Erstes Mal auf diesem Gerät: Browser-Liste dazunehmen.
				lies().forEach((m) => { if (!l.some((x) => x.t === m.t && String(x.id) === String(m.id))) l.push({ t: m.t, id: Number(m.id) }); });
				try { localStorage.setItem('k4merk_konto', String(K.u)); } catch (e) {}
				if (l.length !== srv.length) sende(l);
			}
			try { localStorage.setItem('k4merk', JSON.stringify(l)); } catch (e) {}
			neuMalen();
		});
	} else {
		try { localStorage.removeItem('k4merk_konto'); } catch (e) {}
	}

	// Seite /konto/: Link anfordern, Konto löschen.
	const kf = document.querySelector('[data-sw-konto-form]');
	if (kf) {
		const st = kf.querySelector('[data-sw-konto-status]');
		kf.addEventListener('submit', (e) => {
			e.preventDefault();
			const b = kf.querySelector('button[type=submit]'); b.disabled = true; st.textContent = 'Einen Moment …';
			fetch(K.api + 'konto/link', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: kf.email.value, website: kf.website.value, ziel: kf.dataset.ziel }) })
				.then((r) => r.json().then((j) => [r.ok, j]))
				.then(([ok, j]) => {
					b.disabled = false;
					if (ok) { kf.classList.add('konto-fertig'); st.innerHTML = '<strong style="font-size:22px;font-weight:500">Schau in dein Postfach.</strong><br>Wir haben dir einen Link an ' + kf.email.value.replace(/[<>&"]/g, '') + ' geschickt. Er gilt 30 Minuten. Keine Mail da? Schau bitte auch im Spam-Ordner nach.'; }
					else st.textContent = (j && j.message) || 'Das hat nicht geklappt. Bitte versuch es noch einmal.';
				})
				.catch(() => { b.disabled = false; st.textContent = 'Keine Verbindung. Bitte versuch es noch einmal.'; });
		});
	}
	const kw = document.querySelector('[data-sw-konto-weg]');
	if (kw) {
		kw.addEventListener('click', () => { document.querySelector('[data-sw-konto-weg-frage]').hidden = false; kw.hidden = true; });
		document.querySelector('[data-sw-konto-weg-ja]').addEventListener('click', () => {
			fetch(K.api + 'konto/loeschen', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': K.nonce } }).then(() => { try { localStorage.removeItem('k4merk_konto'); } catch (e) {} location.href = '/konto/?geloescht=1'; });
		});
	}
	neuMalen();

	// Seite „Gemerkt“: Liste aus dem Browser mit Angaben der Seite.
	const gm = document.querySelector('[data-sw-gemerkt]');
	if (gm) {
		const D = JSON.parse(gm.querySelector('[data-sw-gemerkt-daten]').textContent || '{}');
		const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
		const male = () => {
			const l = lies(); let n = 0, alt = 0;
			gm.querySelectorAll('[data-sw-gm-gruppe]').forEach((g) => {
				const t = g.dataset.swGmGruppe;
				const z = l.filter((m) => m.t === t).map((m) => [m, D[t + ':' + m.id]]);
				alt += z.filter(([, d]) => !d).length;
				const da = z.filter(([, d]) => d);
				g.hidden = !da.length; n += da.length;
				g.querySelector('[data-sw-gm-liste]').innerHTML = da.map(([m, d]) => '<div style="display:flex;justify-content:space-between;align-items:center;gap:20px;padding:18px 0;border-bottom:1px solid var(--linie)"><a href="' + esc(d.u) + '" style="font-size:21px;line-height:1.25"><span class="t">' + esc(d.t) + '</span><span class="grau" style="display:block;font-size:15px;margin-top:4px">' + esc(d.i) + (d.r ? ' · ' + esc(d.r) : '') + '</span></a><button type="button" class="kn" data-sw-gm-weg="' + t + ':' + m.id + '">Entfernen</button></div>').join('');
			});
			gm.querySelector('[data-sw-gm-leer]').hidden = n > 0;
			const a = gm.querySelector('[data-sw-gm-alt]');
			a.hidden = !alt; a.textContent = alt === 1 ? 'Ein gemerkter Eintrag ist vorbei oder nicht mehr online.' : alt + ' gemerkte Einträge sind vorbei oder nicht mehr online.';
		};
		gm.addEventListener('click', (e) => {
			const b = e.target.closest('[data-sw-gm-weg]'); if (!b) return;
			const [t, id] = b.dataset.swGmWeg.split(':');
			schreib(lies().filter((m) => !(m.t === t && String(m.id) === id)));
			male(); zaehler();
		});
		male();
		document.addEventListener('sw-merk-neu', male);
	}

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
		const st = { zeit: 'alle', region: '', gat: '', epo: '', q: '', sort: 'ende' };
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
					&& (!st.gat || (k.dataset.gat || '').split(' ').includes(st.gat))
					&& (!st.epo || (k.dataset.epo || '').split(' ').includes(st.epo))
					&& (!q || norm(k.dataset.such).includes(q));
				k.hidden = !ok; if (ok) n++;
			});
			const sorter = { ende: (a, b) => a.dataset.reihe - b.dataset.reihe, beginn: (a, b) => b.dataset.beginn.localeCompare(a.dataset.beginn), titel: (a, b) => a.dataset.titel.localeCompare(b.dataset.titel, 'de') }[st.sort];
			karten.slice().sort(sorter).forEach((k) => raster.appendChild(k));
			au.querySelector('[data-sw-anzahl]').textContent = n;
			au.querySelector('[data-sw-leer]').hidden = n > 0;
			au.querySelector('[data-sw-reset]').hidden = st.zeit === 'alle' && !st.region && !st.gat && !st.epo && !st.q;
			knopf('[data-sw-zeit]', st.zeit); knopf('[data-sw-region]', st.region); knopf('[data-sw-gat]', st.gat); knopf('[data-sw-epo]', st.epo); knopf('[data-sw-sort]', st.sort);
		};
		au.querySelectorAll('[data-sw-zeit]').forEach((b) => b.addEventListener('click', () => { st.zeit = b.dataset.swZeit; zeige(); }));
		au.querySelectorAll('[data-sw-region]').forEach((b) => b.addEventListener('click', () => { st.region = b.dataset.swRegion; zeige(); }));
		au.querySelectorAll('[data-sw-gat]').forEach((b) => b.addEventListener('click', () => { st.gat = st.gat === b.dataset.swGat ? '' : b.dataset.swGat; zeige(); }));
		au.querySelectorAll('[data-sw-epo]').forEach((b) => b.addEventListener('click', () => { st.epo = st.epo === b.dataset.swEpo ? '' : b.dataset.swEpo; zeige(); }));
		au.querySelectorAll('[data-sw-sort]').forEach((b) => b.addEventListener('click', () => { st.sort = b.dataset.swSort; zeige(); }));
		const qf = au.querySelector('[data-sw-q]');
		if (qf) qf.addEventListener('input', () => { st.q = qf.value; zeige(); });
		au.querySelector('[data-sw-reset]').addEventListener('click', () => { st.zeit = 'alle'; st.region = ''; st.gat = ''; st.epo = ''; st.q = ''; if (qf) qf.value = ''; zeige(); });
		const upa = new URLSearchParams(location.search).get('region');
		if (upa) { const ch = au.querySelector('[data-sw-region][data-slug="' + CSS.escape(upa) + '"]'); if (ch) { st.region = ch.dataset.swRegion; zeige(); } }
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
			const ids = (st.typ || st.region || st.lauf || st.q) ? [...ol.querySelectorAll('.ortz:not([hidden])')].map((a) => Number(a.dataset.id)) : null;
			document.dispatchEvent(new CustomEvent('sw-karte-nur', { detail: ids }));
		};
		ol.querySelectorAll('[data-sw-typ]').forEach((b) => b.addEventListener('click', () => { st.typ = b.dataset.swTyp; zeige(); }));
		ol.querySelectorAll('[data-sw-region]').forEach((b) => b.addEventListener('click', () => { st.region = st.region === b.dataset.swRegion ? '' : b.dataset.swRegion; zeige(); }));
		ol.querySelector('[data-sw-lauf]').addEventListener('click', () => { st.lauf = !st.lauf; zeige(); });
		const q = ol.querySelector('[data-sw-q]'); q.addEventListener('input', () => { st.q = norm(q.value.trim()); zeige(); });
		ol.querySelector('[data-sw-reset] button').addEventListener('click', () => { st.typ = ''; st.region = ''; st.lauf = false; st.q = ''; q.value = ''; zeige(); });
		const up = new URLSearchParams(location.search);
		if (up.has('lauf') || up.has('typ') || up.has('region')) { st.lauf = up.has('lauf'); st.typ = up.get('typ') || ''; st.region = up.get('region') || ''; document.addEventListener('DOMContentLoaded', () => setTimeout(zeige, 0)); }
	}

	// Startseite: Bühne wechselt alle 8 Sekunden (beim ersten Besuch erst nach „Abspielen“).
	const bu = document.querySelector('[data-sw-buehne]');
	if (bu) {
		const held = [...bu.querySelectorAll('.held')];
		const reiter = [...bu.querySelectorAll('[data-sw-reiter]')];
		const pause = bu.querySelector('[data-sw-pause]');
		const ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		let akt = 0, timer = null, laeuft = false;
		try { laeuft = !ruhig && localStorage.getItem('k4besuch') === '1'; localStorage.setItem('k4besuch', '1'); } catch (e) {}
		const zeige = (i) => {
			akt = (i + held.length) % held.length;
			held.forEach((h, j) => {
				const an = j === akt;
				h.style.opacity = an ? '1' : '0'; h.style.pointerEvents = an ? '' : 'none';
				h.setAttribute('aria-hidden', an ? 'false' : 'true');
				h.querySelectorAll('a').forEach((a) => { if (an) a.removeAttribute('tabindex'); else a.setAttribute('tabindex', '-1'); });
			});
			reiter.forEach((r, j) => {
				r.setAttribute('aria-pressed', j === akt ? 'true' : 'false');
				const f = r.querySelector('.fortschritt > span');
				f.classList.remove('laeuft'); void f.offsetWidth;
				if (j === akt && laeuft) f.classList.add('laeuft');
			});
		};
		const start = () => { clearInterval(timer); if (laeuft && held.length > 1) timer = setInterval(() => zeige(akt + 1), 8000); };
		const setz = () => { if (pause) pause.textContent = laeuft ? 'Anhalten' : 'Abspielen'; };
		reiter.forEach((r) => r.addEventListener('click', () => { zeige(Number(r.dataset.swReiter)); start(); }));
		if (pause) pause.addEventListener('click', () => { laeuft = !laeuft; setz(); zeige(akt); start(); });
		bu.addEventListener('mouseenter', () => clearInterval(timer));
		bu.addEventListener('mouseleave', start);
		setz(); zeige(0); start();
	}

	// Magazin: Rubrik filtern.
	const mg = document.querySelector('[data-sw-magazin]');
	if (mg) {
		mg.querySelectorAll('[data-sw-rub]').forEach((b) => b.addEventListener('click', () => {
			const r = b.dataset.swRub;
			mg.querySelectorAll('[data-sw-rub]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
			mg.querySelectorAll('.mg-raster > a').forEach((a) => { a.hidden = !!r && a.dataset.rub !== r; });
		}));
	}

	// Artikel: Anhören und Link kopieren.
	const hk = document.querySelector('[data-sw-hoer]'), hoerAu = document.querySelector('[data-sw-audio]');
	if (hk && hoerAu) hk.addEventListener('click', () => { hoerAu.hidden = false; if (hoerAu.paused) hoerAu.play(); else hoerAu.pause(); });
	document.querySelectorAll('[data-sw-link]').forEach((b) => b.addEventListener('click', () => {
		if (navigator.clipboard) navigator.clipboard.writeText(b.dataset.swLink).then(() => { b.textContent = '✓'; setTimeout(() => { b.textContent = '↗'; }, 1600); });
	}));

	// Skulptur: Lektüre nach Ausgabe, Textsorte und Sprache.
	const sk = document.querySelector('[data-sw-skulptur]');
	if (sk) {
		const st = { jahr: '', sorte: '', spr: '', alle: false };
		const zeige = () => {
			let n = 0, i = 0;
			const gefiltert = st.jahr || st.sorte || st.spr;
			sk.querySelectorAll('.lek').forEach((a) => {
				const ok = (!st.jahr || a.dataset.jahre.split(' ').includes(st.jahr)) && (!st.sorte || a.dataset.sorte === st.sorte) && (!st.spr || a.dataset.spr === st.spr);
				if (ok) n++;
				a.hidden = !ok || (!st.alle && !gefiltert && i++ >= 12);
			});
			sk.querySelector('[data-sw-anz]').textContent = n;
			sk.querySelector('[data-sw-leer]').hidden = n > 0;
			sk.querySelector('[data-sw-mehr-box]').hidden = st.alle || !!gefiltert || n <= 12;
			sk.querySelectorAll('[data-sw-jahr]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swJahr === st.jahr ? 'true' : 'false'));
			sk.querySelectorAll('[data-sw-sorte]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swSorte === st.sorte ? 'true' : 'false'));
			sk.querySelectorAll('[data-sw-spr]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swSpr === st.spr ? 'true' : 'false'));
		};
		sk.querySelectorAll('[data-sw-jahr]').forEach((b) => b.addEventListener('click', () => { st.jahr = b.dataset.swJahr; zeige(); }));
		sk.querySelectorAll('[data-sw-sorte]').forEach((b) => b.addEventListener('click', () => { st.sorte = b.dataset.swSorte; zeige(); }));
		sk.querySelectorAll('[data-sw-spr]').forEach((b) => b.addEventListener('click', () => { st.spr = st.spr === b.dataset.swSpr ? '' : b.dataset.swSpr; zeige(); }));
		sk.querySelector('[data-sw-mehr]').addEventListener('click', () => { st.alle = true; zeige(); });
	}

	// Künstler*innen A–Z: Suche und Filter.
	document.querySelectorAll('[data-sw-kue]').forEach((kw) => {
		const q = kw.querySelector('[data-sw-q]');
		let f = '';
		const norm = (t) => String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
		const zeig = () => {
			const s = norm(q.value);
			let n = 0;
			kw.querySelectorAll('.kn-gruppe').forEach((g) => {
				let m = 0;
				g.querySelectorAll('.kn-z').forEach((a) => {
					const ok = (!f || a.dataset.f.split(' ').includes(f)) && (!s || a.dataset.such.includes(s));
					a.hidden = !ok; if (ok) m++;
				});
				g.hidden = m === 0; n += m;
			});
			kw.querySelector('[data-sw-anz]').textContent = n;
			kw.querySelector('[data-sw-leer]').hidden = n > 0;
			const band = kw.querySelector('[data-sw-band]'); if (band) band.hidden = !!(f || s);
			kw.querySelectorAll('[data-sw-f]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.swF === f ? 'true' : 'false'));
		};
		q.addEventListener('input', zeig);
		kw.querySelectorAll('[data-sw-f]').forEach((b) => b.addEventListener('click', () => { f = b.dataset.swF; zeig(); }));
	});

	// Newsletter: Anmeldung über den eigenen Server (Brevo, Double-Opt-in). Ohne Schlüssel auf dem Server bleibt sie im Wartezustand.
	document.querySelectorAll('[data-sw-newsletter]').forEach((nl) => {
		const t0 = Date.now();
		const s = nl.querySelector('[data-sw-nl-status]');
		const knopf = nl.querySelector('button[type="submit"]');
		const sag = (txt) => { if (s) { s.textContent = txt; s.hidden = false; } };
		nl.addEventListener('submit', (e) => {
			e.preventDefault();
			const plus = nl.getAttribute('data-sw-ziel') === 'plus';
			if (!nl.hasAttribute('data-sw-nl-live')) { sag(plus ? 'Die Warteliste öffnet in Kürze.' : 'Die Anmeldung startet mit dem Launch von SEHENSWERT.'); return; }
			const mail = nl.querySelector('[name="email"]');
			if (!mail.value || !mail.checkValidity()) { sag('Bitte prüfe die E-Mail-Adresse.'); mail.focus(); return; }
			knopf.disabled = true; sag('Einen Moment …');
			fetch('/wp-json/sehenswert/v1/newsletter', {
				method: 'POST', headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ email: mail.value.trim(), ziel: plus ? 'plus' : 'newsletter', app: !!(nl.querySelector('[name="app"]') || {}).checked, website: nl.querySelector('[name="website"]').value, dauer: Date.now() - t0 })
			}).then((r) => r.json().then((d) => ({ ok: r.ok, d })))
				.then(({ ok, d }) => {
					if (ok) { nl.reset(); nl.classList.add('nl-fertig'); sag(plus ? 'Fast geschafft! Bitte klick in der Mail, die wir dir gerade geschickt haben, auf „Platz bestätigen“. Keine Mail da? Schau bitte auch im Spam-Ordner nach.' : 'Fast geschafft! Wir haben dir eine Mail geschickt. Bitte klick darin auf „Anmeldung bestätigen“, erst dann bist du dabei. Keine Mail da? Schau bitte auch im Spam-Ordner nach.'); }
					else { sag(d && d.message ? d.message : 'Das hat nicht geklappt. Bitte versuch es später noch einmal.'); }
				})
				.catch(() => sag('Keine Verbindung. Bitte versuch es später noch einmal.'))
				.finally(() => { knopf.disabled = false; });
		});
	});
	// Artikel-Video: stumm in Schleife, spielt nur im Blick; bei "Bewegung reduzieren" erst auf Klick.
	document.querySelectorAll('[data-sw-video]').forEach((v) => {
		const ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		let manuell = false;
		v.addEventListener('click', () => { manuell = true; if (v.paused) { v.play().catch(() => {}); } else { v.pause(); } });
		if (ruhig) { v.controls = true; return; }
		if ('IntersectionObserver' in window) {
			new IntersectionObserver((es) => es.forEach((e) => { if (manuell) return; if (e.isIntersecting) { v.play().catch(() => {}); } else { v.pause(); } }), { threshold: 0.4 }).observe(v);
		}
	});
	// Plus: kaufen, Zahlung verwalten, kündigen/widerrufen.
	(function () {
		const K = window.swKonto || {};
		const st = document.querySelector('[data-sw-plus-status]');
		function los(pfad, daten, knopf) {
			if (knopf) knopf.disabled = true;
			if (st) st.textContent = 'Einen Moment, du wirst zu Stripe weitergeleitet …';
			fetch(K.api + pfad, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': K.nonce || '' }, body: JSON.stringify(daten || {}) })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (a) {
					if (a.ok && a.j.url) { window.location.href = a.j.url; return; }
					throw new Error(a.j && a.j.message ? a.j.message : 'Fehler');
				})
				.catch(function (e) { if (st) st.textContent = 'Das hat nicht geklappt: ' + e.message + ' Bitte versuch es gleich noch einmal.'; if (knopf) knopf.disabled = false; });
		}
		document.querySelectorAll('[data-sw-plus-kaufen]').forEach(function (b) {
			b.addEventListener('click', function () { los('plus/kaufen', { plan: b.getAttribute('data-sw-plus-kaufen') }, b); });
		});
		const v = document.querySelector('[data-sw-plus-verwalten]');
		if (v) v.addEventListener('click', function () { los('plus/verwalten', {}, v); });

		const f = document.querySelector('[data-sw-beenden]');
		if (!f) return;
		const kn = f.querySelector('[data-sw-beenden-knopf]');
		const gr = f.querySelector('[data-sw-grund]');
		const fs = f.querySelector('[data-sw-beenden-status]');
		const text = { kuendigen: 'Jetzt kündigen', widerruf: 'Jetzt widerrufen', ausserordentlich: 'Jetzt kündigen' };
		function art() { return (f.querySelector('[name="art"]:checked') || {}).value || 'kuendigen'; }
		f.addEventListener('change', function () { kn.textContent = text[art()]; gr.hidden = art() !== 'ausserordentlich'; });
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!f.name.value.trim() || !f.email.value.trim()) { fs.textContent = 'Bitte Name und E-Mail-Adresse angeben.'; return; }
			kn.disabled = true; fs.textContent = 'Wird gesendet …';
			fetch(K.api + 'plus/beenden', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ art: art(), name: f.name.value, email: f.email.value, grund: f.grund.value, website: f.website.value }) })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (a) {
					if (!a.ok) throw new Error(a.j && a.j.message ? a.j.message : 'Fehler');
					const d = document.querySelector('[data-sw-beenden-fertig]');
					d.querySelector('[data-sw-bf-titel]').textContent = a.j.titel + ' ist eingegangen';
					d.querySelector('[data-sw-bf-folge]').textContent = a.j.folge;
					d.querySelector('[data-sw-bf-zeit]').textContent = a.j.zeit;
					f.hidden = true; d.hidden = false; d.focus();
				})
				.catch(function (e) { fs.textContent = 'Das hat nicht geklappt: ' + e.message; kn.disabled = false; });
		});
	})();
	// Plus: „Gesehen“ fürs Kunsttagebuch.
	(function () {
		const K = window.swKonto || {};
		const b = document.querySelector('[data-sw-gesehen]');
		if (!b || !(K.plus || K.pv)) return;
		b.hidden = false;
		const id = Number(b.dataset.swGesehen);
		const setz = (an) => { b.setAttribute('aria-pressed', an ? 'true' : 'false'); b.textContent = an ? 'Gesehen ✓' : 'Gesehen'; b.title = an ? 'Steht in deinem Kunsttagebuch' : ''; };
		if (!K.plus) { b.addEventListener('click', () => { location.href = '/tagebuch/'; }); return; }
		const api = (daten) => fetch(K.api + 'tagebuch', { method: daten ? 'POST' : 'GET', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': K.nonce || '' }, body: daten ? JSON.stringify(daten) : undefined }).then((r) => r.json());
		api().then((j) => setz((j.ids || []).includes(id))).catch(() => {});
		b.addEventListener('click', () => {
			const an = b.getAttribute('aria-pressed') !== 'true';
			setz(an);
			api({ id, weg: !an }).then((j) => setz((j.ids || []).includes(id))).catch(() => setz(!an));
		});
	})();
})();
