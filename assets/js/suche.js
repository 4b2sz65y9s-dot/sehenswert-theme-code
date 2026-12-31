/* Schnellsuche (nach Kopf.dc.html): Lupe, ⌘K/Strg K oder / öffnen; Pfeiltasten und Enter. Index wird beim ersten Öffnen geladen. */
(() => {
	'use strict';
	const API = (window.swSuche && window.swSuche.api) || '/wp-json/sehenswert/v1/suche';
	const HOME = (window.swSuche && window.swSuche.home) || '/';
	const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const norm = (s) => String(s || '').toLowerCase().replace(/ä/g, 'a').replace(/ö/g, 'o').replace(/ü/g, 'u').replace(/ß/g, 'ss').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[„“”"'’]/g, '');
	const normMap = (s) => { let n = ''; const map = []; [...String(s || '')].forEach((ch, i) => { for (const c of norm(ch)) { n += c; map.push(i); } }); return { n, map }; };
	const TYP = { a: 'Ausstellungen', k: 'Künstler*innen', o: 'Orte', w: 'Kunstwerke', e: 'Termine', t: 'Texte' };
	const REIHE = ['a', 'k', 'o', 'w', 'e', 't'];
	const BONUS = { a: 2, k: 1, o: 1, w: -1, t: -1 };
	const FORM = { k: 'rund', o: 'rund', w: 'raute' };
	const zuletzt = () => { try { return JSON.parse(localStorage.getItem('k4suchen') || '[]'); } catch (e) { return []; } };
	const zuletztDazu = (q) => { try { localStorage.setItem('k4suchen', JSON.stringify([q, ...zuletzt().filter((x) => x.toLowerCase() !== q.toLowerCase())].slice(0, 5))); } catch (e) {} };
	const mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

	let IDX = null, ZAHL = {}, laden = null, el = null, feld = null, liste = null, akt = 0, flach = [], offen = false, vorher = null;

	const holen = () => {
		if (!laden) {
			laden = fetch(API, { credentials: 'omit' }).then((r) => r.json()).then((d) => {
				ZAHL = d.zahlen || {};
				IDX = (d.eintraege || []).map((e) => ({ ...e, nt: normMap(e.t), nx: norm(e.x) }));
			}).catch(() => { laden = null; IDX = null; });
		}
		return laden;
	};

	const suche = (q) => {
		const w = norm(q).trim().split(/\s+/).filter(Boolean);
		if (!w.length || !IDX) return [];
		const out = [];
		IDX.forEach((e) => {
			let p = 0, pos = -1;
			for (const x of w) {
				const t = e.nt.n, k = t.indexOf(x);
				if (k === 0) p += 12; else if (k > 0 && /[\s\-.(/]/.test(t[k - 1])) p += 9; else if (k > 0) p += 5; else if (e.nx.includes(x)) p += 2; else return;
				if (pos < 0 && k >= 0) pos = k;
			}
			out.push({ e, p: p + e.g, pos, len: w[0].length });
		});
		return out.sort((a, b) => b.p - a.p || a.e.t.length - b.e.t.length);
	};

	const gruppen = (q) => {
		if (!q) {
			const jetzt = IDX ? IDX.filter((e) => e.y === 'a' && e.l && e.b).sort((a, b) => (a.e || 99999999) - (b.e || 99999999)).slice(0, 5).map((e) => ({ e, pos: -1 })) : [];
			const wege = [
				['Kalender: heute und diese Woche', (ZAHL.termine || 0) + ' kommende Termine', 'kalender/', '◷'],
				['Alle Ausstellungen', 'Was gerade läuft und was bald endet', 'ausstellungen/', '◫'],
				['Künstler*innen von A bis Z', 'Wer gerade wo ausstellt', 'kuenstler/', '✱'],
				['Alle Orte auf der Karte', (ZAHL.orte || 0) + ' Häuser, Galerien und Projekträume', 'orte/#karte', '◎'],
				['Skulptur Projekte 2027', 'Werke im Stadtraum, Lektüre, Termine', 'skulptur-projekte-2027/', '◇'],
				['Magazin', 'Kritiken, Empfehlungen, Rundgänge', 'magazin/', '¶'],
			].map(([t, i, u, ini]) => ({ e: { t, i, u: HOME + u, b: '', ini, nt: { n: '', map: [] } }, pos: -1 }));
			return [{ name: 'Jetzt zu sehen', rows: jetzt }, { name: 'Schnell zu', rows: wege }].filter((g) => g.rows.length);
		}
		const alle = suche(q);
		return REIHE.map((y) => {
			const r = alle.filter((x) => x.e.y === y);
			return { name: TYP[y], n: r.length, rows: r.slice(0, y === 'a' ? 5 : 4), best: r.length ? r[0].p + (BONUS[y] || 0) : 0 };
		}).filter((g) => g.n).sort((a, b) => b.best - a.best);
	};

	const zeile = (x, nr) => {
		const e = x.e;
		let titel = esc(e.t);
		if (x.pos >= 0 && e.nt.map.length) {
			const a = e.nt.map[x.pos], b = e.nt.map[Math.min(x.pos + x.len - 1, e.nt.map.length - 1)] + 1;
			titel = esc(e.t.slice(0, a)) + '<mark>' + esc(e.t.slice(a, b)) + '</mark>' + esc(e.t.slice(b));
		}
		const ini = e.ini || (e.t.replace(/^[^A-Za-zÄÖÜäöü0-9]+/, '')[0] || '·').toUpperCase();
		const bild = e.b ? `<img src="${esc(e.b)}" alt="" loading="lazy">` : `<span class="k4s-ini">${esc(ini)}</span>`;
		return `<a class="k4s-r${nr === akt ? ' an' : ''}" id="k4s-${nr}" data-nr="${nr}" href="${esc(e.u)}" role="option" aria-selected="${nr === akt}"><span class="k4s-b ${FORM[e.y] || ''}">${bild}</span><span class="k4s-t"><span class="k4s-titel">${titel}</span><span class="k4s-info grau">${esc(e.i)}</span></span><span class="k4s-pf" aria-hidden="true">↵</span></a>`;
	};

	const zeichne = () => {
		const q = feld.value.trim();
		if (!IDX && q) { liste.innerHTML = '<p class="k4s-nichts grau">Suche wird geladen …</p>'; return; }
		const gr = gruppen(q);
		flach = gr.flatMap((g) => g.rows);
		akt = Math.min(akt, Math.max(flach.length - 1, 0));
		let h = '', k = -1;
		if (!q) {
			const z = zuletzt();
			if (z.length) h += '<p class="k4s-gr lbl grau">Zuletzt gesucht</p><div class="k4s-chips">' + z.map((x) => `<button type="button" class="kn" data-q="${esc(x)}">${esc(x)}</button>`).join('') + '</div>';
		}
		gr.forEach((g) => {
			h += `<p class="k4s-gr lbl grau">${esc(g.name)}${g.n > g.rows.length ? ` <span class="num">${g.n}</span>` : ''}</p>`;
			g.rows.forEach((x) => { k += 1; h += zeile(x, k); });
		});
		if (q && !flach.length) h += `<p class="k4s-nichts">Zu „${esc(q)}“ haben wir nichts gefunden. Versuchen Sie einen Teil des Namens, eine Stadt oder eine Art wie „Galerie“.</p>`;
		liste.innerHTML = h;
		liste.scrollTop = 0;
	};

	const markiere = (nr) => {
		akt = nr;
		liste.querySelectorAll('.k4s-r').forEach((a) => { const an = Number(a.dataset.nr) === nr; a.classList.toggle('an', an); a.setAttribute('aria-selected', an ? 'true' : 'false'); });
		const z = document.getElementById('k4s-' + nr); if (z) z.scrollIntoView({ block: 'nearest' });
	};

	const bauen = () => {
		el = document.createElement('div');
		el.className = 'k4 k4s'; el.hidden = true;
		el.setAttribute('role', 'dialog'); el.setAttribute('aria-modal', 'true'); el.setAttribute('aria-label', 'Schnellsuche');
		el.innerHTML = `<div class="k4s-box"><div class="k4s-kopf"><svg width="22" height="22" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><circle cx="7.5" cy="7.5" r="5.5"/><path d="M11.5 11.5 16 16"/></svg><input class="k4s-feld" type="search" placeholder="Künstlerin, Haus, Werk oder Stadt" aria-label="Suchbegriff" autocomplete="off" spellcheck="false"><button type="button" class="k4s-esc lbl">Esc</button></div><div class="k4s-liste" role="listbox"></div><div class="k4s-fuss lbl grau"><span><kbd>↑</kbd><kbd>↓</kbd> wählen</span><span><kbd>↵</kbd> öffnen</span><span><kbd>esc</kbd> schließen</span><span class="k4s-kurz"><kbd>${mac ? '⌘K' : 'Strg K'}</kbd> öffnet die Suche überall</span></div></div>`;
		document.body.appendChild(el);
		feld = el.querySelector('.k4s-feld'); liste = el.querySelector('.k4s-liste');
		el.addEventListener('click', (e) => { if (e.target === el) zu(); });
		el.querySelector('.k4s-esc').addEventListener('click', zu);
		feld.addEventListener('input', () => { akt = 0; zeichne(); });
		feld.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown') { e.preventDefault(); if (flach.length) markiere((akt + 1) % flach.length); }
			if (e.key === 'ArrowUp') { e.preventDefault(); if (flach.length) markiere((akt - 1 + flach.length) % flach.length); }
			if (e.key === 'Enter') { e.preventDefault(); const z = document.getElementById('k4s-' + akt); if (z) z.click(); }
		});
		liste.addEventListener('click', (e) => {
			const c = e.target.closest('[data-q]');
			if (c) { feld.value = c.dataset.q; akt = 0; zeichne(); feld.focus(); return; }
			const a = e.target.closest('.k4s-r');
			if (a) { const q = feld.value.trim(); if (q) zuletztDazu(q); setTimeout(zu, 0); }
		});
		liste.addEventListener('pointermove', (e) => { const a = e.target.closest('.k4s-r'); if (a && Number(a.dataset.nr) !== akt) markiere(Number(a.dataset.nr)); });
		el.addEventListener('keydown', (e) => {
			if (e.key !== 'Tab') return;
			const f = [...el.querySelectorAll('input, button, a[href]')]; const i = f.indexOf(document.activeElement);
			if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
		});
	};

	const auf = () => {
		if (offen) return;
		if (!el) bauen();
		const zuMenue = document.querySelector('[data-sw-menue-zu]');
		if (zuMenue && zuMenue.offsetParent) zuMenue.click();
		vorher = document.activeElement;
		offen = true; el.hidden = false; akt = 0; feld.value = '';
		document.documentElement.style.overflow = 'hidden';
		document.querySelectorAll('[data-sw-suche]').forEach((b) => b.setAttribute('aria-expanded', 'true'));
		zeichne();
		holen().then(() => { if (offen) zeichne(); });
		setTimeout(() => feld.focus(), 30);
	};
	const zu = () => {
		if (!offen) return;
		offen = false; el.hidden = true;
		document.documentElement.style.overflow = '';
		document.querySelectorAll('[data-sw-suche]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
		if (vorher && vorher.focus) vorher.focus();
	};

	document.querySelectorAll('[data-sw-suche]').forEach((b) => {
		b.setAttribute('aria-expanded', 'false');
		b.addEventListener('click', (e) => { e.preventDefault(); offen ? zu() : auf(); });
		b.addEventListener('pointerenter', () => holen(), { once: true });
	});
	window.addEventListener('keydown', (e) => {
		const t = e.target, tipp = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable);
		if ((e.metaKey || e.ctrlKey) && String(e.key).toLowerCase() === 'k') { e.preventDefault(); offen ? zu() : auf(); return; }
		if (!offen && e.key === '/' && !tipp) { e.preventDefault(); auf(); return; }
		if (offen && e.key === 'Escape') { e.preventDefault(); zu(); }
	});
})();
