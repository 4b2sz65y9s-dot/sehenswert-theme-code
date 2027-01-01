/* Art Map: eigene Grundkarte, Punkte aus WordPress. Zoomstufen Münster 1/2/4, Region 1/2/4/8. */
(() => {
	'use strict';
	const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const LBL = { wasser: [13, 400, 0, 'italic', '#6f7376', 'none'], viertel: [11, 600, 1.6, 'normal', '#7f7e78', 'uppercase'], mark: [12, 400, 0, 'normal', '#6e6d68', 'none'], gross: [13, 600, 1.4, 'normal', '#5f5e59', 'uppercase'], stadt: [11, 400, 0.4, 'normal', '#6f6e69', 'none'] };
	const MASS = { ms: [[1, '1 km'], [2, '500 m'], [4, '250 m']], rg: [[1, '10 km'], [2, '5 km'], [4, '2,5 km'], [8, '1 km']] };
	const MASS_W = { ms: 10.8, rg: 10.26 };
	// Wie sw_lage() in inc/karte.php.
	const lage = (la, lo) => {
		const x = 7411.53374533 * lo - 56068.54175959, y = -12010.52092941 * la + 624427.13945147;
		const ms = x >= 0 && x <= 1000 && y >= 0 && y <= 781 ? [x / 10, y / 7.81] : null;
		const x2 = 500 + (lo * 0.6166735189009436 - 4.758954245466402) * 734.5300398547324, y2 = 390.5 - (la - 51.8658181) * 734.5300398547324;
		return { ms, rg: [x2 / 10, y2 / 7.81] };
	};
	const dist = (a, b) => {
		const r = Math.PI / 180, dLa = (b[0] - a[0]) * r, dLo = (b[1] - a[1]) * r;
		const h = Math.sin(dLa / 2) ** 2 + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLo / 2) ** 2;
		return 12742 * Math.asin(Math.sqrt(h));
	};
	const weit = (d) => (d < 1 ? Math.round(d * 20) * 50 + ' m' : (d < 10 ? d.toFixed(1).replace('.', ',') : Math.round(d)) + ' km') + (d < 2.5 ? ' · ' + Math.max(1, Math.round(d / 4.8 * 60)) + ' Min. zu Fuß' : '');
	const uhr = (m) => Math.floor(m / 60) + (m % 60 ? '.' + String(m % 60).padStart(2, '0') : '') + ' Uhr';
	// Öffnung jetzt aus den Tagesspannen (oz), Zeit in Münster.
	const jetzt = () => {
		const t = new Intl.DateTimeFormat('de-DE', { timeZone: 'Europe/Berlin', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
		const g = (k) => (t.find((x) => x.type === k) || {}).value;
		return { tag: g('year') + g('month') + g('day'), min: Number(g('hour')) * 60 + Number(g('minute')) };
	};
	const offen = (o, j) => {
		const z = o.oz ? o.oz[j.tag] : undefined;
		if (z === undefined || z === null) return null;
		for (const s of z) { if (j.min >= s[0] && j.min < s[1]) return { k: 'offen', txt: 'offen bis ' + uhr(s[1]) }; if (j.min < s[0]) return { k: 'spaeter', txt: 'öffnet um ' + uhr(s[0]) }; }
		return { k: 'zu', txt: 'heute zu' };
	};
	const wegUrl = (la, lo, d) => 'https://www.google.com/maps/dir/?api=1&destination=' + la + ',' + lo + '&travelmode=' + (d < 2.5 ? 'walking' : 'transit');

	const karte = (el) => {
		const opt = JSON.parse(el.dataset.swKarte || '{}');
		const D = JSON.parse(el.querySelector('[data-k-daten]').textContent);
		const $ = (s) => el.querySelector(s);
		const box = $('[data-k-box]'), gk = $('[data-k-gk]'), lblEl = $('[data-k-lbl]'), pktEl = $('[data-k-pkt]'), vor = $('[data-k-vor]'), pan = $('[data-k-pan]'), fl = $('[data-k-fl]');
		let nur = opt.nur && opt.nur.length ? new Set(opt.nur) : null; // Set von Ort-IDs (Filter der Orte-Seite oder Einstieg)
		const hervor = D.orte.find((o) => o.id === opt.hervor);
		const st = { sicht: hervor && !hervor.ms ? 'rg' : 'ms', skulp: !!opt.skulpturen, wahl: hervor ? hervor.id : null, swahl: null, v: { ms: null, rg: null }, uw: false, ich: null, geo: null, j: null };
		const uwp = $('[data-k-uwp]'), uwk = $('[data-k-uw]');
		if (nur && !hervor && !D.orte.some((o) => o.ms && nur.has(o.id))) st.sicht = 'rg';
		if (hervor) st.v[st.sicht] = { z: 2, cx: hervor[st.sicht][0], cy: hervor[st.sicht][1] };
		const ZL = () => (st.sicht === 'ms' ? [1, 2, 4] : [1, 2, 4, 8]);
		const sichtbar = () => D.orte.filter((o) => o[st.sicht] && (!nur || nur.has(o.id)));
		const ansicht = () => st.v[st.sicht] || { z: 1, cx: 50, cy: 50 };
		const P = (q, v) => [((q[0] - v.cx) * v.z + 50), ((q[1] - v.cy) * v.z + 50)];
		const setV = (n) => { st.v[st.sicht] = n.z === 1 ? null : { z: n.z, cx: Math.min(100, Math.max(0, n.cx)), cy: Math.min(100, Math.max(0, n.cy)) }; zeichne(); };
		const flieg = (q) => setV({ z: Math.max(ansicht().z, 2), cx: q[0], cy: q[1] });

		const panel = () => {
			const o = st.wahl ? D.orte.find((x) => x.id === st.wahl) : null;
			const w = st.swahl ? D.werke.find((x) => x.id === st.swahl) : null;
			if (!o && !w) { pan.hidden = true; return; }
			pan.hidden = false;
			pan.innerHTML = o
				? `<span class="lbl grau">${esc([o.t, o.st].filter(Boolean).join(' · '))}</span><span class="k4-pan-t">${esc(o.n)}</span><span class="grau">${esc(o.adr)}</span>${o.a ? `<span class="lbl k4-pan-a"><span class="punkt"></span>Ausstellung läuft</span><span>${esc(o.a)}</span>` : ''}<a href="${esc(o.url)}" class="lbl pf k4-pan-l">Zum Ort</a><button type="button" class="k4-pan-x" aria-label="Schließen">×</button>`
				: `<span class="lbl grau">Skulptur Projekte ${esc(w.j)}${w.weg ? ' · nicht mehr vorhanden' : ''}</span><span class="k4-pan-t">${esc(w.n)}</span><span class="grau">${esc(w.k)}</span>${w.ort ? `<span class="grau">${esc(w.ort)}</span>` : ''}<button type="button" class="k4-pan-x" aria-label="Schließen">×</button>`;
			pan.querySelector('.k4-pan-x').addEventListener('click', () => { st.wahl = null; st.swahl = null; zeichne(); });
		};

		const zeichne = () => {
			const v = ansicht(), s = st.sicht, zl = ZL(), zi = zl.indexOf(v.z);
			gk.src = D.gk[s];
			Object.assign(gk.style, { left: ((-52 - v.cx) * v.z + 50) + '%', top: ((-51.22 - v.cy) * v.z + 50) + '%', width: (204 * v.z) + '%', height: (202.3 * v.z) + '%' });
			lblEl.innerHTML = (D.lbl[s] || []).filter((b) => b.k !== 'mark' || v.z >= 2).map((b) => {
				const q = P([b.x, b.y], v), t = LBL[b.k] || LBL.stadt;
				return `<span class="k4-lbl" style="left:${q[0]}%;top:${q[1]}%;font-size:${t[0]}px;font-weight:${t[1]};letter-spacing:${t[2]}px;font-style:${t[3]};color:${t[4]};text-transform:${t[5]}">${esc(b.n)}</span>`;
			}).join('');
			let h = sichtbar().map((o) => {
				const q = P(o[s], v), gross = o.id === st.wahl, gelb = !!o.a || gross;
				const d = gross ? 26 : (gelb ? 18 : 13);
				const of = st.uw && st.j ? offen(o, st.j) : null, matt = of && of.k !== 'offen' && !gross;
				return `<button type="button" class="k4-punkt${o.a ? ' lebt' : ''}" data-o="${o.id}" aria-label="${esc(o.n + (o.t ? ', ' + o.t : '') + (o.a ? ', Ausstellung läuft' : '') + (of ? ', ' + of.txt : ''))}" style="left:${q[0]}%;top:${q[1]}%;z-index:${gross ? 3 : (gelb ? 2 : 1)}${matt ? ';opacity:.3' : ''}"><span style="width:${d}px;height:${d}px;background:${gelb ? '#effe56' : '#000'};border:${gelb ? '2px solid #000' : '0'}"></span></button>`;
			}).join('');
			if (s === 'ms' && st.skulp) {
				h += D.werke.map((w) => {
					const q = P(w.ms, v), an = w.id === st.swahl, d = an ? 16 : 11;
					return `<button type="button" class="k4-punkt" data-w="${w.id}" aria-label="${esc(w.n + ', ' + w.k + ' ' + w.j)}" style="left:${q[0]}%;top:${q[1]}%;z-index:${an ? 4 : 1}"><span style="width:${d}px;height:${d}px;border-radius:0;background:${an ? '#effe56' : '#fff'};border:${w.weg ? '1.5px dashed #8a8a8a' : '2px solid #000'};transform:rotate(45deg)"></span></button>`;
				}).join('');
			}
			if (st.uw && st.ich) {
				const l = lage(st.ich[0], st.ich[1]);
				if (l[s]) { const q = P(l[s], v); h += `<span class="k4-ich" style="left:${q[0]}%;top:${q[1]}%" role="img" aria-label="Dein Standort"></span>`; }
			}
			pktEl.innerHTML = h;
			const m = MASS[s].find((x) => x[0] === v.z) || MASS[s][0];
			$('[data-k-mass] span').textContent = m[1];
			$('[data-k-mass] i').style.width = MASS_W[s] + 'cqw';
			$('[data-k-rein]').style.opacity = zi < zl.length - 1 ? 1 : 0.35;
			$('[data-k-raus]').style.opacity = zi > 0 ? 1 : 0.35;
			el.querySelectorAll('[data-k-sicht]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.kSicht === s ? 'true' : 'false'));
			const sk = $('[data-k-skulp]');
			sk.hidden = s !== 'ms';
			sk.setAttribute('aria-pressed', st.skulp ? 'true' : 'false');
			$('[data-k-leg-s]').hidden = !(s === 'ms' && st.skulp);
			fl.style.cursor = v.z > 1 ? 'grab' : 'default';
			fl.style.touchAction = v.z > 1 ? 'none' : 'pan-y'; // vergrößert: ein Finger verschiebt die Karte, sonst scrollt die Seite
			vor.hidden = true;
			if (uwk) uwk.setAttribute('aria-pressed', st.uw ? 'true' : 'false');
			panel();
			uwListe();
		};

		// Unterwegs-Modus (Plus): eigener Standort, was jetzt offen hat, die nächsten Ziele mit Weg. Standort bleibt im Browser.
		const K = () => window.swKonto || {};
		const uwListe = () => {
			if (!uwp) return;
			if (!st.uw || st.wahl || st.swahl) { uwp.hidden = true; return; }
			uwp.hidden = false;
			const zu = '<button type="button" class="k4-pan-x" aria-label="Unterwegs-Modus beenden">×</button>';
			if (!K().plus) {
				uwp.innerHTML = `<span class="lbl grau">SEHENSWERT Plus</span><span class="k4-pan-t">Unterwegs-Modus</span><span class="grau">Dein Standort auf der Art Map, was gerade geöffnet hat und der Weg zur nächsten Ausstellung.</span><a href="/plus/" class="lbl pf k4-pan-l">Was Plus kann</a>${zu}`;
			} else if (!st.ich) {
				uwp.innerHTML = `<span class="lbl grau">Unterwegs</span><span class="grau" role="status">${esc(st.geo || 'Standort wird ermittelt …')}</span>${zu}`;
			} else {
				const j = st.j, nah = D.orte.map((o) => ({ o, d: dist(st.ich, [o.la, o.lo]), of: offen(o, j) })).filter((x) => x.of && x.of.k === 'offen').sort((a, b) => (a.d - (a.o.a ? 0.6 : 0)) - (b.d - (b.o.a ? 0.6 : 0))).slice(0, 5);
				const sk = st.skulp ? D.werke.filter((w) => !w.weg && w.la).map((w) => ({ w, d: dist(st.ich, [w.la, w.lo]) })).sort((a, b) => a.d - b.d)[0] : null;
				const fern = nah.length && nah[0].d > 60;
				uwp.innerHTML = `<span class="lbl grau">Unterwegs · jetzt geöffnet</span>${nah.length ? `<ol class="k4-uw-l">${nah.map((x) => `<li><button type="button" data-uw-o="${x.o.id}">${esc(x.o.n)}</button><span class="grau">${esc(x.of.txt)} · ${esc(weit(x.d))}</span>${x.o.a ? `<span class="k4-uw-a"><span class="punkt"></span>${esc(x.o.a)}</span>` : ''}<a href="${esc(wegUrl(x.o.la, x.o.lo, x.d))}" target="_blank" rel="noopener" class="lbl">Weg</a></li>`).join('')}</ol>` : '<span class="grau">Gerade hat kein Haus mit bekannten Öffnungszeiten geöffnet. Die Skulpturen im Stadtraum sind immer da.</span>'}${sk ? `<span class="grau k4-uw-s">Nächste Skulptur: <button type="button" data-uw-w="${sk.w.id}">${esc(sk.w.n)}</button> · ${esc(weit(sk.d))}</span>` : ''}${fern ? '<span class="grau">Du bist gerade weit weg vom Münsterland. Die Liste zeigt trotzdem das Nächste.</span>' : ''}<span class="grau k4-uw-h">Öffnungszeiten ohne Gewähr, Standort bleibt auf deinem Gerät.</span>${zu}`;
			}
			uwp.querySelector('.k4-pan-x').addEventListener('click', () => uwAus());
			uwp.querySelectorAll('[data-uw-o]').forEach((b) => b.addEventListener('click', () => { const o = D.orte.find((x) => x.id === Number(b.dataset.uwO)); if (!o[st.sicht]) st.sicht = o.ms ? 'ms' : 'rg'; st.wahl = o.id; st.swahl = null; flieg(o[st.sicht]); }));
			uwp.querySelectorAll('[data-uw-w]').forEach((b) => b.addEventListener('click', () => { const w = D.werke.find((x) => x.id === Number(b.dataset.uwW)); st.sicht = 'ms'; st.swahl = w.id; st.wahl = null; flieg(w.ms); }));
		};
		let erstePos = true, uhrTakt = null;
		const uwAus = () => { st.uw = false; if (st.geo_id != null) navigator.geolocation.clearWatch(st.geo_id); st.geo_id = null; clearInterval(uhrTakt); zeichne(); };
		const uwAn = () => {
			st.uw = true; st.j = jetzt(); st.wahl = null; st.swahl = null;
			clearInterval(uhrTakt); uhrTakt = setInterval(() => { st.j = jetzt(); zeichne(); }, 60000);
			if (K().plus) {
				if (!navigator.geolocation) { st.geo = 'Dein Browser gibt keinen Standort heraus.'; }
				else {
					st.geo = null; erstePos = true;
					st.geo_id = navigator.geolocation.watchPosition((p) => {
						st.ich = [p.coords.latitude, p.coords.longitude]; st.geo = null;
						if (erstePos) { erstePos = false; const l = lage(st.ich[0], st.ich[1]); st.sicht = l.ms ? 'ms' : 'rg'; setV({ z: 2, cx: l[st.sicht][0], cy: l[st.sicht][1] + (window.innerWidth <= 700 ? 14 : 0) }); return; }
						zeichne();
					}, () => { st.geo = 'Den Standort konnten wir nicht abfragen. Erlaube ihn bitte in den Einstellungen deines Browsers.'; zeichne(); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
				}
			}
			zeichne();
		};
		if (uwk) {
			uwk.hidden = !(K().plus || K().pv);
			uwk.addEventListener('click', () => (st.uw ? uwAus() : uwAn()));
		}

		// Klicks und Vorschau.
		pktEl.addEventListener('click', (e) => {
			const b = e.target.closest('.k4-punkt'); if (!b) return;
			if (b.dataset.o) { const o = D.orte.find((x) => x.id === Number(b.dataset.o)); st.wahl = o.id; st.swahl = null; flieg(o[st.sicht]); }
			if (b.dataset.w) { const w = D.werke.find((x) => x.id === Number(b.dataset.w)); st.swahl = w.id; st.wahl = null; flieg(w.ms); }
		});
		const zeigVor = (b) => {
			const v = ansicht();
			let html = '', q = null;
			if (b.dataset.o) { const o = D.orte.find((x) => x.id === Number(b.dataset.o)); q = P(o[st.sicht], v); html = `${o.b ? `<span class="k4-vor-b" style="background-image:url('${esc(o.b)}')"></span>` : ''}<span class="k4-vor-t"><span class="lbl grau">${esc([o.t, o.st].filter(Boolean).join(' · '))}</span><span class="k4-vor-n">${esc(o.n)}</span>${o.a ? `<span class="k4-vor-a">${esc(o.a)}</span>` : ''}</span>`; }
			if (b.dataset.w) { const w = D.werke.find((x) => x.id === Number(b.dataset.w)); q = P(w.ms, v); html = `<span class="k4-vor-t"><span class="lbl grau">Skulptur Projekte ${esc(w.j)}${w.weg ? ' · nicht mehr vorhanden' : ''}</span><span class="k4-vor-n">${esc(w.n)}</span><span class="k4-vor-a">${esc(w.k)}</span></span>`; }
			if (!q) return;
			vor.innerHTML = html; vor.hidden = false;
			vor.classList.toggle('unten', q[1] < 42);
			vor.style.left = q[0] + '%'; vor.style.top = q[1] + '%';
		};
		pktEl.addEventListener('pointerover', (e) => { const b = e.target.closest('.k4-punkt'); if (b && e.pointerType === 'mouse') zeigVor(b); });
		pktEl.addEventListener('pointerout', (e) => { if (e.target.closest('.k4-punkt')) vor.hidden = true; });
		pktEl.addEventListener('focusin', (e) => { const b = e.target.closest('.k4-punkt'); if (b) zeigVor(b); });
		pktEl.addEventListener('focusout', () => { vor.hidden = true; });

		// Bedienung.
		el.querySelectorAll('[data-k-sicht]').forEach((b) => b.addEventListener('click', () => { st.sicht = b.dataset.kSicht; zeichne(); }));
		$('[data-k-skulp]').addEventListener('click', () => { st.skulp = !st.skulp; st.swahl = null; zeichne(); });
		$('[data-k-rein]').addEventListener('click', () => { const v = ansicht(), zl = ZL(), i = zl.indexOf(v.z); if (i < zl.length - 1) setV({ z: zl[i + 1], cx: v.cx, cy: v.cy }); });
		$('[data-k-raus]').addEventListener('click', () => { const v = ansicht(), zl = ZL(), i = zl.indexOf(v.z); if (i > 0) setV({ z: zl[i - 1], cx: v.cx, cy: v.cy }); });

		// Zoomen um einen Punkt der Box (Anteil 0..1): Kartenpunkt unter dem Finger bleibt stehen.
		const naechsteStufe = (z) => ZL().reduce((a, b) => (Math.abs(Math.log2(b) - Math.log2(z)) < Math.abs(Math.log2(a) - Math.log2(z)) ? b : a));
		const zoomUm = (vAlt, z, ax, ay, bx = ax, by = ay) => {
			const px = vAlt.cx + (ax * 100 - 50) / vAlt.z, py = vAlt.cy + (ay * 100 - 50) / vAlt.z;
			setV({ z, cx: px - (bx * 100 - 50) / z, cy: py - (by * 100 - 50) / z });
		};

		// Zwei-Finger-Zoom: während der Geste nur die Box skalieren, am Ende auf die nächste Stufe einrasten.
		const finger = new Map();
		let pinch = null;
		const pinchStart = () => {
			const [a, b] = [...finger.values()], r = box.getBoundingClientRect();
			pinch = { d0: Math.hypot(a.x - b.x, a.y - b.y) || 1, m0: { x: (a.x + b.x) / 2 - r.left, y: (a.y + b.y) / 2 - r.top }, r, v: ansicht(), s: 1, m: null };
			if (zug) { zug = null; box.style.transform = ''; }
			el.classList.add('k4-ohne');
			box.style.transformOrigin = `${pinch.m0.x}px ${pinch.m0.y}px`;
		};
		const pinchEnde = () => {
			const p = pinch; pinch = null;
			box.style.transform = ''; box.style.transformOrigin = '';
			const zl = ZL(), z = naechsteStufe(Math.min(zl[zl.length - 1], Math.max(1, p.v.z * p.s)));
			const m1 = p.m || p.m0;
			zoomUm(p.v, z, p.m0.x / p.r.width, p.m0.y / p.r.height, m1.x / p.r.width, m1.y / p.r.height);
			requestAnimationFrame(() => el.classList.remove('k4-ohne'));
		};
		fl.addEventListener('pointerdown', (e) => {
			if (e.pointerType !== 'touch') return;
			finger.set(e.pointerId, { x: e.clientX, y: e.clientY });
			if (finger.size === 2) pinchStart();
		});
		fl.addEventListener('pointermove', (e) => {
			if (!finger.has(e.pointerId)) return;
			finger.set(e.pointerId, { x: e.clientX, y: e.clientY });
			if (!pinch || finger.size < 2) return;
			e.preventDefault();
			const [a, b] = [...finger.values()], zl = ZL();
			pinch.s = Math.min(zl[zl.length - 1] / pinch.v.z * 1.25, Math.max(0.8 / pinch.v.z, Math.hypot(a.x - b.x, a.y - b.y) / pinch.d0));
			pinch.m = { x: (a.x + b.x) / 2 - pinch.r.left, y: (a.y + b.y) / 2 - pinch.r.top };
			box.style.transform = `translate(${pinch.m.x - pinch.m0.x}px, ${pinch.m.y - pinch.m0.y}px) scale(${pinch.s})`;
		});
		const fingerWeg = (e) => {
			if (!finger.delete(e.pointerId)) return;
			if (pinch && finger.size < 2) pinchEnde();
		};
		fl.addEventListener('pointerup', fingerWeg);
		fl.addEventListener('pointercancel', fingerWeg);

		// Doppeltippen oder Doppelklick: eine Stufe hinein, an dieser Stelle.
		fl.addEventListener('dblclick', (e) => {
			if (e.target.closest('button')) return;
			const v = ansicht(), zl = ZL(), i = zl.indexOf(v.z), r = box.getBoundingClientRect();
			if (i >= zl.length - 1) return;
			zoomUm(v, zl[i + 1], (e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height);
		});
		// Strg/Cmd + Mausrad oder Trackpad-Spreizen: stufenweise zoomen (normales Scrollen bleibt der Seite).
		let rad = 0, radZeit = 0;
		fl.addEventListener('wheel', (e) => {
			if (!e.ctrlKey && !e.metaKey) return;
			e.preventDefault();
			rad += e.deltaY;
			if (Math.abs(rad) < 40 || Date.now() - radZeit < 350) return;
			const v = ansicht(), zl = ZL(), i = zl.indexOf(v.z), r = box.getBoundingClientRect();
			const j = rad < 0 ? Math.min(zl.length - 1, i + 1) : Math.max(0, i - 1);
			rad = 0; radZeit = Date.now();
			if (j !== i) zoomUm(v, zl[j], (e.clientX - r.left) / r.width, (e.clientY - r.top) / r.height);
		}, { passive: false });

		// Ziehen (ohne Neuzeichnen der Punkte während der Bewegung: Box verschieben, am Ende übernehmen).
		let zug = null;
		fl.addEventListener('pointerdown', (e) => {
			if (pinch || finger.size > 1) return;
			if (e.target.closest('button') || (e.pointerType === 'mouse' && e.button !== 0)) return;
			const v = ansicht(); if (v.z === 1) return;
			const r = box.getBoundingClientRect();
			zug = { x: e.clientX, y: e.clientY, v, w: r.width, h: r.height, los: false, id: e.pointerId };
		});
		fl.addEventListener('pointermove', (e) => {
			if (!zug || e.pointerId !== zug.id || pinch) return;
			const dx = e.clientX - zug.x, dy = e.clientY - zug.y;
			if (!zug.los && Math.abs(dx) + Math.abs(dy) < 4) return;
			if (!zug.los) { zug.los = true; el.classList.add('k4-ohne'); fl.setPointerCapture(e.pointerId); fl.style.cursor = 'grabbing'; }
			zug.dx = dx; zug.dy = dy;
			box.style.transform = `translate(${dx}px, ${dy}px)`;
		});
		const ende = () => {
			if (!zug) return;
			const z = zug; zug = null;
			box.style.transform = '';
			if (z.los) {
				st.v[st.sicht] = { z: z.v.z, cx: Math.min(100, Math.max(0, z.v.cx - (z.dx || 0) / z.w * 100 / z.v.z)), cy: Math.min(100, Math.max(0, z.v.cy - (z.dy || 0) / z.h * 100 / z.v.z)) };
				zeichne();
				requestAnimationFrame(() => el.classList.remove('k4-ohne'));
			}
		};
		fl.addEventListener('pointerup', ende);
		fl.addEventListener('pointercancel', ende);

		// Filter von außen (Orte-Seite).
		if (opt.filter) {
			document.addEventListener('sw-karte-nur', (e) => {
				nur = e.detail ? new Set(e.detail) : null;
				const l = sichtbar();
				if (nur && l.length === 0 && st.sicht === 'ms') { const r = D.orte.filter((o) => o.rg && nur.has(o.id)); if (r.length) { st.sicht = 'rg'; } }
				if (st.wahl && nur && !nur.has(st.wahl)) st.wahl = null;
				zeichne();
			});
		}
		// Sprung auf ein Werk (#werk-ID, z. B. aus der Suche).
		const zumWerk = () => {
			const m = /^#werk-(\d+)$/.exec(location.hash); if (!m) return;
			const w = D.werke.find((x) => x.id === Number(m[1])); if (!w) return;
			st.sicht = 'ms'; st.skulp = true; st.swahl = w.id; st.wahl = null;
			st.v.ms = { z: 2, cx: w.ms[0], cy: w.ms[1] };
			zeichne();
			el.scrollIntoView({ block: 'center' });
		};
		if (D.werke.length && opt.skulpturen) { window.addEventListener('hashchange', zumWerk); zumWerk(); }
		zeichne();
	};

	document.querySelectorAll('[data-sw-karte]').forEach(karte);
})();
