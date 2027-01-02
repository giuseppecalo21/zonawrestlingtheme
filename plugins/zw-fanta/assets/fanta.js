/* FANTA ZW: tutto il gioco lato lettore. Nessuna libreria. */
(function () {
	'use strict';
	var root = document.getElementById('zwf'), conf = window.ZWF || {};
	if (!root || !conf.api) return;

	/* ---------- Attrezzi ---------- */
	var mem = {
		get: function (k) { try { return localStorage.getItem('zwf-' + k); } catch (e) { return null; } },
		set: function (k, v) { try { v === null ? localStorage.removeItem('zwf-' + k) : localStorage.setItem('zwf-' + k, v); } catch (e) { /* senza memoria si gioca lo stesso */ } }
	};
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	var W = null, ME = null, code = mem.get('code') || '', skew = 0;
	var S = { view: 'ring', team: [], cap: '', dirty: false, filter: 'tutti', sort: 'forma', q: '', album: 'tutti', league: 0, rank: {}, arcade: null, modal: null, busy: false, old: false };
	var p2 = JSON.parse(mem.get('p2') || '{}');
	var ST = window.ZWFStili || null; // Stili in prova (assets/stili): senza, il gioco ha la grafica di sempre.
	var TIER = { oro: 'Oro', argento: 'Argento', bronzo: 'Bronzo', grigio: 'Grigio' };
	var METER = [1, 2, 3];

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
	function now() { return Date.now() / 1000 + skew; }
	function R(k) { return W.roster[k] || { n: k, t: 'grigio', c: 10, tr: 0, f: [], i: '', i2: '', ch: 0, m: 1, l: [] }; }
	function avg(k) { var f = R(k).f, s = 0; f.forEach(function (x) { s += x || 0; }); return f.length ? s / f.length : 0; }
	function plural(n, a, b) { return n + ' ' + (n === 1 ? a : b); }
	function cost(t) { return t.reduce(function (s, k) { return s + R(k).c; }, 0); }
	function sprite(k, cls, extra) {
		var r = R(k), src = p2[k] && r.i2 && ME && (ME.cards[k] || 0) >= 3 ? r.i2 : r.i;
		if (ST) src = ST.img(r.m ? '_sagoma' : k, src, /is-bust/.test(cls || ''));
		return '<img class="zwf-spr ' + (cls || '') + '" src="' + esc(src) + '" alt="" width="48" height="64" decoding="async" ' + (extra || '') + '>';
	}
	function weekDates(w) { // "2026-W53" → "28 dic – 3 gen"
		var y = +w.slice(0, 4), n = +w.slice(6), d = new Date(Date.UTC(y, 0, 4));
		d.setUTCDate(d.getUTCDate() - ((d.getUTCDay() + 6) % 7) + (n - 1) * 7);
		var e = new Date(d.getTime() + 6 * 864e5), o = { day: 'numeric', month: 'short', timeZone: 'UTC' };
		return d.toLocaleDateString('it-IT', o) + ' – ' + e.toLocaleDateString('it-IT', o);
	}
	function left(t) {
		var s = Math.max(0, Math.floor(t - now())), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
		return d ? d + 'g ' + h + 'h' : h ? h + 'h ' + m + 'm' : m + 'm ' + (s % 60) + 's';
	}
	function when(t) { return new Date(t * 1000).toLocaleString('it-IT', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit', timeZone: 'Europe/Rome' }); }

	/* Icone disegnate a pixel: una lettera = un colore. */
	var PAL = { y: '#ffd84a', o: '#c8861c', w: '#ffffff', r: '#e0243a', d: '#8a1024', k: '#10121f', b: '#3f63e0', l: '#9fb4ff', g: '#8c96b8', a: '#dfff00', n: '#6b4423', s: '#f0b48a' };
	var ICON = {
		coin: ['..yyyy..', '.ywwyyo.', 'ywyooyyo', 'ywyoyyyo', 'yyyoyyyo', 'yyyooyyo', '.yyyyyo.', '..oooo..'],
		pack: ['wrwrwrwr', 'rrrrrrrr', 'rraaaarr', 'rrrrarrr', 'rrrarrrr', 'rraaaarr', 'dddddddd', 'wdwdwdwd'],
		star: ['...yy...', '...yy...', 'yyyyyyyy', '.yyyyyy.', '..yyyy..', '.yyyyyy.', '.yyooyy.', 'yo....oy'],
		belt: ['..........', 'nn.yyyy.nn', 'nnyywwyynn', 'nnywrrwynn', 'nnywrrwynn', 'nnyywwyynn', 'nn.yyyy.nn', '..........'],
		ring: ['g......g', 'rrrrrrrr', 'g......g', 'wwwwwwww', 'g......g', 'llllllll', 'bbbbbbbb', 'kkkkkkkk'],
		team: ['.ss..ss.', '.ss..ss.', 'rrrrbbbb', 'rrrrbbbb', 's.rrbb.s', '..kkkk..', '..k..k..', '..k..k..'],
		vs: ['l.l..rrr', 'l.l.r...', 'l.l.r...', 'l.l..rr.', 'l.l....r', 'l.l....r', '.l..rrr.', '........'],
		album: ['bbbwwbbb', 'bwwwwwwb', 'bwrwwawb', 'bwwwwwwb', 'bwawwrwb', 'bwwwwwwb', 'bwwwwwwb', 'bbbbbbbb'],
		joy: ['...rr...', '..rrrr..', '...rr...', '...gg...', '...gg...', 'kkkkkkkk', 'krkkakkk', 'kkkkkkkk'],
		book: ['.ww..ww.', 'wwwwwwww', 'wggwwggw', 'wwwwwwww', 'wggwwggw', 'wwwwwwww', 'bbwbbwbb', '..b..b..'],
		lock: ['..gggg..', '.gg..gg.', '.g....g.', 'yyyyyyyy', 'yyykkyyy', 'yyykkyyy', 'yyyyyyyy', 'oooooooo'],
		on: ['...w..w.', '..ww...w', 'wwww.w.w', 'wwww.w.w', 'wwww.w.w', 'wwww.w.w', '..ww...w', '...w..w.'],
		off: ['...g....', '..gg....', 'gggg.r.r', 'gggg.rrr', 'gggg..r.', 'gggg.rrr', '..gg.r.r', '...g....']
	};
	function icon(n, s) {
		if (ST && ST.icon(n, s)) return ST.icon(n, s);
		var g = ICON[n], out = '', w = g[0].length;
		g.forEach(function (row, y) { for (var x = 0; x < w; x++) if (row[x] !== '.') out += '<path fill="' + PAL[row[x]] + '" d="M' + x + ' ' + y + 'h1v1h-1z"/>'; });
		return '<svg class="zwf-ico" viewBox="0 0 ' + w + ' ' + g.length + '" width="' + (s || 16) * w / 8 + '" height="' + (s || 16) + '" shape-rendering="crispEdges" aria-hidden="true">' + out + '</svg>';
	}

	/* Suoni: onde quadre, spenti finché il lettore non li accende. */
	var ac = null, sound = mem.get('sound') === '1';
	function beep(seq) {
		if (!sound) return;
		try {
			ac = ac || new (window.AudioContext || window.webkitAudioContext)();
			var t = ac.currentTime;
			seq.forEach(function (n) {
				var o = ac.createOscillator(), g = ac.createGain();
				o.type = n[2] || 'square'; o.frequency.value = n[0];
				g.gain.setValueAtTime(0.05, t); g.gain.exponentialRampToValueAtTime(0.0001, t + n[1]);
				o.connect(g); g.connect(ac.destination); o.start(t); o.stop(t + n[1]); t += n[1] * 0.8;
			});
		} catch (e) { /* senza audio */ }
	}
	var SFX = { ok: [[523, .07], [784, .12]], move: [[330, .05]], no: [[160, .12], [110, .18]], card: [[440, .06], [660, .08]], gold: [[523, .09], [659, .09], [784, .09], [1047, .3]], bell: [[1180, .25, 'triangle'], [1180, .25, 'triangle'], [1180, .6, 'triangle']] };

	/* ---------- Server ---------- */
	function call(path, body) {
		var h = { 'Content-Type': 'application/json' };
		if (code) h['X-ZWF'] = code;
		if (conf.nonce) h['X-WP-Nonce'] = conf.nonce;
		return fetch(conf.api + path, body === undefined ? { headers: conf.nonce ? { 'X-WP-Nonce': conf.nonce } : {} } : { method: 'POST', headers: h, body: JSON.stringify(body), credentials: 'same-origin' })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) { var e = new Error(j.code === 'zwf' && j.message ? j.message : 'Il server non risponde: riprova tra poco.'); e.status = r.status; throw e; }
				return j;
			}); }, function () { throw new Error('Connessione assente: riprova tra poco.'); });
	}
	function loadWorld() { return call('world').then(function (w) { W = w; W.at = Date.now(); skew = Math.abs(w.now - Date.now() / 1000) > 120 ? w.now - Date.now() / 1000 : 0; }); }
	function setMe(m) {
		ME = m;
		if (Array.isArray(ME.cards)) ME.cards = {};
		['picks', 'charge'].forEach(function (k) { if (Array.isArray(ME[k])) ME[k] = {}; });
		if (!S.dirty) { S.team = (m.team || []).filter(function (k) { return W.roster[k] && m.cards[k]; }); S.cap = S.team.indexOf(m.captain) < 0 ? '' : m.captain; }
	}
	function act(path, body, after) { // Una richiesta alla volta.
		if (S.busy) return;
		S.busy = true; root.classList.add('is-busy'); root.querySelector('.zwf-toast').className = 'zwf-toast';
		return call(path, body || {}).then(function (r) { if (r.me) setMe(r.me); S.busy = false; after(r.res || r, r); }, function (e) {
			S.busy = false; beep(SFX.no); toast(e.message, 1);
			if (e.status === 401 && ME) { ME = null; render(); }
		}).then(function () { root.classList.remove('is-busy'); });
	}
	var tt;
	function toast(msg, bad) {
		var t = root.querySelector('.zwf-toast');
		t.textContent = msg; t.className = 'zwf-toast is-on' + (bad ? ' is-bad' : '');
		clearTimeout(tt); tt = setTimeout(function () { t.className = 'zwf-toast'; }, 3800);
	}

	/* ---------- Palazzetto disegnato a pixel ---------- */
	function arena(cv, bare) {
		var w = 256, h = 176, c = cv.getContext('2d'), x, y, s = 7;
		function rnd() { s = (s * 16807) % 2147483647; return s / 2147483647; }
		function box(f, a, b, l, m) { c.fillStyle = f; c.fillRect(a, b, l, m); }
		cv.width = w; cv.height = h;
		var sky = ['#0a0a1e', '#10102e', '#181640', '#221c54', '#2e2468'];
		for (y = 0; y < 96; y++) for (x = 0; x < w; x += 2) { var v = y / 96 * 4, b = Math.floor(v); box(sky[Math.min(4, b + ((v - b) > ((x / 2 + y) % 2 ? .66 : .33) ? 1 : 0))], x, y, 2, 1); }
		// Maxischermo
		box('#05060f', 84, 8, 88, 40); box('#3b4680', 84, 8, 88, 2); box('#3b4680', 84, 46, 88, 2); box('#3b4680', 84, 8, 2, 40); box('#3b4680', 170, 8, 2, 40);
		for (y = 10; y < 46; y++) box(y % 2 ? '#7a0f1c' : '#a51226', 86, y, 84, 1);
		var Z = ['11111 1...1', '...1. 1...1', '..1.. 1.1.1', '.1... 11.11', '11111 1...1'];
		if (!bare) Z.forEach(function (r, j) { for (var i = 0; i < r.length; i++) if (r[i] === '1') { box('#3a0509', 101 + i * 5 + 1, 16 + j * 5 + 1, 5, 5); box('#fff', 101 + i * 5, 16 + j * 5, 5, 5); } });
		// Fari
		[[30, -18], [74, -6], [182, 6], [226, 18]].forEach(function (f) {
			for (y = 4; y < 100; y++) { var k = y / 100, cx = f[0] + f[1] * -k * 2.4, l = 2 + k * 22; for (x = Math.round(cx - l); x < cx + l; x++) if ((x + y) % 2 === 0 && (y % 2 || k < .5)) box('rgba(160,180,255,.20)', x, y, 1, 1); }
			box('#dfe6ff', f[0] - 4, 2, 8, 3); box('#6f7bb8', f[0] - 5, 0, 10, 2);
		});
		// Pubblico
		var skin = ['#f0b48a', '#c98a5c', '#8a5634', '#e8a070'], cloth = ['#3c4fa8', '#7a1f38', '#2c3468', '#5a3c84', '#26603f', '#8a8fb0'];
		for (var r = 0; r < 6; r++) for (x = -4 + (r % 2) * 4; x < w; x += 8) {
			y = 54 + r * 8; var dk = r < 2, sk = skin[Math.floor(rnd() * 4)], cl = cloth[Math.floor(rnd() * 6)];
			box(cl, x, y + 4, 7, 6); box(sk, x + 2, y, 4, 4); box(['#1a1020', '#4a2a18', '#a8702c'][Math.floor(rnd() * 3)], x + 2, y - 1, 4, 2);
			if (rnd() > .8) box(sk, x + 6, y - 3, 1, 6);
			if (dk) box('rgba(10,10,40,' + (r ? .35 : .6) + ')', x, y - 3, 8, 14);
			if (rnd() > .965) { box('#fff', x - 1, y - 6, 9, 5); box('#d7182a', x + 1, y - 4, 5, 1); }
		}
		box('#0b0d1c', 0, 100, w, 76);
		// Ring: tappeto in prospettiva, corde, paletti, grembiule
		for (y = 104; y < 156; y++) { var q = (y - 104) / 52, lx = 38 - q * 30; box(y % 2 ? '#c3cbe6' : '#b7c0de', lx, y, w - lx * 2, 1); }
		for (y = 112; y < 148; y++) for (x = 90; x < 166; x++) { var ex = (x - 128) / 38, ey = (y - 130) / 17, e = ex * ex + ey * ey; if (e < 1 && e > .78) box('#d7182a', x, y, 1, 1); }
		[['#d7182a', 80], ['#f2f4ff', 88], ['#dfff00', 96]].forEach(function (o) { box(o[0], 38, o[1], 180, 2); box('rgba(0,0,0,.35)', 38, o[1] + 2, 180, 1); });
		[[34, '#d7182a'], [216, '#3f63e0']].forEach(function (o) { box('#555f8c', o[0], 76, 6, 30); box('#9aa5d0', o[0], 76, 2, 30); box(o[1], o[0] - 1, 78, 8, 5); box(o[1], o[0] - 1, 86, 8, 5); box(o[1], o[0] - 1, 94, 8, 5); });
		for (y = 156; y < 176; y++) box(y < 158 ? '#e8ecff' : y % 2 ? '#141a3e' : '#10142f', 8, y, 240, 1);
		c.fillStyle = '#dfff00'; for (x = 14; x < 244; x += 12) c.fillRect(x, 160, 6, 2);
	}

	/* ---------- Pezzi di interfaccia ---------- */
	function win(title, body, cls) { return '<section class="zwf-win ' + (cls || '') + '">' + (title ? '<h2>' + title + '</h2>' : '') + body + '</section>'; }
	function btn(label, a, cls, attr) { return '<button type="button" class="zwf-btn ' + (cls || '') + '" data-act="' + a + '" ' + (attr || '') + '>' + label + '</button>'; }
	function bars(k) {
		var f = R(k).f, max = 30;
		return '<span class="zwf-bars" role="img" aria-label="Punti nelle ultime settimane: ' + f.map(function (x) { return x == null ? 'assente' : x; }).join(', ') + '">' + f.map(function (x) { return '<i class="' + (x == null ? 'no' : '') + '" style="height:' + (x == null ? 2 : Math.max(4, Math.min(1, x / max) * 22)) + 'px"></i>'; }).join('') + '</span>';
	}
	function meter(n) { return '<span class="zwf-sp" title="Barra SPECIAL"><i class="' + (n > 0 ? 'on' : '') + '"></i><i class="' + (n > 1 ? 'on' : '') + '"></i></span>'; }
	function stage(list, badge, bare) { // list: chiavi, la prima davanti al centro.
		var g = ST && ST.stage(), pos = g ? g.pos : [[128, 168], [70, 164], [186, 164], [98, 140], [158, 140]], w = g ? g.w : 48, html = '';
		list.slice(0, 5).map(function (k, i) { return [k, i]; }).reverse().forEach(function (p) {
			var k = p[0], i = p[1];
			html += '<button type="button" class="zwf-fig' + (i === 0 ? ' is-cap' : '') + '" style="' + (g ? 'width:' + w / 2.56 + '%;' : '') + 'left:' + (pos[i][0] - w / 2) / 2.56 + '%;top:' + (pos[i][1] - w * 4 / 3) / 1.76 + '%;--d:' + i * .17 + 's" data-act="info" data-k="' + esc(k) + '" aria-label="' + esc(R(k).n) + '">' + sprite(k) + (badge ? badge(k, i) : '') + '</button>';
		});
		return '<div class="zwf-arena"><canvas data-arena="' + (bare ? 1 : '') + '" aria-hidden="true"></canvas><span class="zwf-flash" aria-hidden="true"></span>' + html + '</div>';
	}
	function order(team, cap) { return [cap].concat(team.filter(function (k) { return k !== cap; })).filter(Boolean); }

	/* ---------- Schermate ---------- */
	var V = {};

	V.title = function () {
		var gold = Object.keys(W.roster).filter(function (k) { return !W.roster[k].m && W.roster[k].t === 'oro'; }).slice(0, 5);
		return '<div class="zwf-title">' + stage(gold, null, 1) + '<p class="zwf-logo"><b>FANTA</b> <i>ZW</i></p></div>' +
			win('', (S.old
				? '<form data-form="login"><label for="zwf-code">La tua password</label><input id="zwf-code" name="code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XXXX-XXXX" required maxlength="24"><button class="zwf-btn is-go">CONTINUA</button></form><p class="zwf-alt">' + btn('Comincia una partita nuova', 'old', 'is-link') + '</p>'
				: '<form data-form="new"><label for="zwf-name">Come si chiama la tua stable?</label><input id="zwf-name" name="name" autocomplete="off" required minlength="3" maxlength="20" placeholder="Per esempio: I Terribili 5"><button class="zwf-btn is-go">PREMI START</button></form><p class="zwf-alt">Niente email, niente account. ' + btn('Ho già una password', 'old', 'is-link') + '</p>'), 'is-start') +
			'<ol class="zwf-steps"><li>' + icon('pack', 32) + '<b>APRI</b><span>Un pacchetto al giorno, tre wrestler.</span></li><li>' + icon('ring', 32) + '<b>SCHIERA</b><span>Cinque in squadra. I punti arrivano dai match veri della settimana.</span></li><li>' + icon('vs', 32) + '<b>PRONOSTICA</b><span>Tre duelli, e nelle settimane dei PLE la schedina.</span></li></ol>';
	};

	V.ring = function () {
		var l = ME.live, has = l && l.team.length, team = has ? order(l.team, l.captain) : order(ME.team, ME.captain);
		var det = {}, out;
		if (has) (l.detail.cards || []).forEach(function (c) { det[c.k] = c; });
		out = '<div class="zwf-top">' + stage(team, has ? function (k) { var d = det[k] || {}; return '<span class="zwf-pts' + (d.base == null ? ' is-wait' : '') + '">' + (d.base == null ? '…' : '+' + d.pts) + '</span>'; } : null);
		out += '<div class="zwf-score"><p><span>' + esc(ME.name) + '</span>' + (has || l ? (W.final ? 'RISULTATO' : 'IN CORSO') + '<small>' + weekDates(W.live) + '</small>' : 'PROSSIMA SETTIMANA<small>' + weekDates(W.open) + '</small>') + '</p><strong>' + (l ? l.points : 0) + '<small>PUNTI</small></strong></div></div>';
		if (!ME.team.length) out += win('SI COMINCIA', '<p>Apri il primo pacchetto, poi scegli i tuoi cinque: entrano in gara <b>' + esc(when(W.lock)) + '</b>.</p><p class="zwf-row">' + btn(icon('pack') + ' Apri il pacchetto', 'pack', 'is-go') + btn('Scegli la squadra', 'go', '', 'data-v="squadra"') + '</p>', 'is-hot');
		else if (!l || !has) out += win('', '<p>La squadra è pronta: entra in gara <b>' + esc(when(W.lock)) + '</b>. Intanto puoi provarla nell’Arcade.</p>');

		var n = Object.keys(ME.picks).filter(function (i) { return W.duels.concat(W.card).some(function (d) { return d.id === i; }); }).length, tot = W.duels.length + W.card.length;
		out += '<div class="zwf-menu">' +
			tile('pack', 'PACCHETTO', ME.daily ? 'Quello di oggi è pronto' : ME.packs ? plural(ME.packs, 'extra da aprire', 'extra da aprire') : 'Il prossimo a mezzanotte', 'pack', '', ME.daily || ME.packs > 0) +
			tile('vs', 'PRONOSTICI', n + ' su ' + tot + ' fatti', 'go', 'pronostici', n < tot) +
			tile('team', 'SQUADRA', ME.team.length ? 'Chiude tra <span data-left="' + W.lock + '">' + left(W.lock) + '</span>' : 'Da scegliere', 'go', 'squadra', !ME.team.length) +
			tile('joy', 'ARCADE', 'Rigioca una settimana vera', 'go', 'arcade', false) + '</div>';

		if (has) {
			var rows = team.map(function (k) {
				var d = det[k] || {}, ev = R(k).l || [], ch = ME.charge[k] || 0;
				return '<li><button type="button" data-act="info" data-k="' + esc(k) + '">' + sprite(k, 'is-bust') + '</button><div><b>' + esc(R(k).n) + (k === l.captain ? ' <em>CAPITANO ×2</em>' : '') + (d.meter > 1 ? ' <em class="sp">SPECIAL ×' + d.meter + '</em>' : '') + '</b>' +
					(ev.length ? ev.map(function (e) { return '<a href="' + esc(conf.home + '?p=' + e.post) + '">' + esc(e.show) + ': ' + esc(e.why) + ' <span>+' + e.pts + '</span></a>'; }).join('') : '<small>' + (W.final ? 'Non ha lottato' : 'Non ha ancora lottato') + (ch ? ': se resta fermo e lo tieni in squadra, la prossima volta vale ×' + METER[ch] : '') + '</small>') + '</div><strong>' + (d.base == null ? '–' : d.pts) + '</strong></li>';
			}).join('');
			var hit = l.detail.hit || 0;
			out += win('CHI HA FATTO PUNTI', '<ul class="zwf-log">' + rows + (Object.keys(l.picks).length ? '<li class="is-pick"><span>' + icon('vs', 24) + '</span><div><b>Pronostici</b><small>' + (W.final || hit ? plural(hit, 'indovinato', 'indovinati') : 'I duelli si decidono a fine settimana') + '</small></div><strong>' + hit * 5 + '</strong></li>' : '') + '</ul>' + (W.shows.length ? '<p class="zwf-note">Report già contati: ' + esc(W.shows.join(', ')) + '. I punti si aggiornano quando esce un report in Risultati.</p>' : '<p class="zwf-note">Nessun report ancora contato per questa settimana.</p>'));
		}
		return out;
	};
	function tile(ic, t, sub, a, v, hot) { return '<button type="button" class="zwf-tile' + (hot ? ' is-hot' : '') + '" data-act="' + a + '" data-v="' + v + '">' + icon(ic, 32) + '<b>' + t + '</b><small>' + sub + '</small></button>'; }

	function sorted(keys) {
		return keys.sort(function (a, b) {
			if (S.sort === 'nome') return R(a).n.localeCompare(R(b).n, 'it');
			if (S.sort === 'prezzo') return R(b).c - R(a).c || avg(b) - avg(a);
			return avg(b) - avg(a) || R(b).c - R(a).c;
		});
	}
	function found(k) { return !S.q || R(k).n.toLowerCase().indexOf(S.q.toLowerCase()) >= 0; }
	function cell(k, o) {
		var r = R(k), own = !!ME.cards[k];
		return '<button type="button" class="zwf-cell t-' + r.t + (o.on ? ' is-on' : '') + (o.off ? ' is-off' : '') + (own ? '' : ' is-miss') + '" data-act="' + o.act + '" data-k="' + esc(k) + '"' + (o.pressed === undefined ? '' : ' aria-pressed="' + o.pressed + '"') + ' aria-label="' + esc(r.n + ', ' + TIER[r.t] + ', ' + r.c + ' crediti' + (own ? '' : ', ti manca')) + '">' +
			'<span class="zwf-cost">' + r.c + (r.tr ? '<i class="' + (r.tr > 0 ? 'up' : 'dn') + '"></i>' : '') + '</span>' + (o.tag || '') + sprite(k, '', 'loading="lazy"') + '<b>' + esc(r.n) + '</b>' + (o.bars === false ? '' : bars(k)) + '</button>';
	}
	function tools(extra) {
		return '<div class="zwf-tools"><label><span class="zwf-sr">Cerca</span><input type="search" data-in="q" value="' + esc(S.q) + '" placeholder="Cerca un nome"></label><label><span class="zwf-sr">Ordina</span><select data-in="sort">' + [['forma', 'In forma'], ['prezzo', 'Più cari'], ['nome', 'A-Z']].map(function (o) { return '<option value="' + o[0] + '"' + (S.sort === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label>' + (extra || '') + '</div>';
	}

	V.squadra = function () {
		var spent = cost(S.team), full = S.team.length === 5, over = spent > W.cap, slots = '';
		for (var i = 0; i < 5; i++) {
			var k = S.team[i];
			slots += k ? '<div class="zwf-slot t-' + R(k).t + '"><button type="button" class="zwf-x" data-act="toggle" data-k="' + esc(k) + '" aria-label="Togli ' + esc(R(k).n) + '">×</button>' + sprite(k) + '<b>' + esc(R(k).n) + '</b>' + (ME.charge[k] ? '<em class="sp">×' + METER[ME.charge[k]] + '</em>' : '') +
				'<button type="button" class="zwf-cap' + (S.cap === k ? ' is-on' : '') + '" data-act="cap" data-k="' + esc(k) + '" aria-pressed="' + (S.cap === k) + '" aria-label="Capitano: ' + esc(R(k).n) + '">' + icon('star', 16) + '<span>×2</span></button></div>' : '<div class="zwf-slot is-empty"><span>' + (i + 1) + 'P</span></div>';
		}
		var msg = over ? 'Sei fuori di ' + (spent - W.cap) + ' crediti' : !full ? 'Te ne mancano ' + (5 - S.team.length) : !S.cap ? 'Scegli il capitano: tocca una stella' : S.dirty ? 'Ricordati di confermare' : 'Squadra confermata';
		var own = sorted(Object.keys(ME.cards).filter(function (k) { return W.roster[k] && found(k); }));
		return win('SCEGLI LA SQUADRA', '<div class="zwf-slots">' + slots + '</div><div class="zwf-gauge' + (over ? ' is-over' : '') + '"><i style="width:' + Math.min(100, spent / W.cap * 100) + '%"></i><span>' + spent + ' / ' + W.cap + ' CREDITI</span></div><p class="zwf-msg" role="status">' + msg + '</p><p class="zwf-row">' + btn('CONFERMA', 'save', 'is-go' + (S.dirty && full && !over && S.cap ? ' is-blink' : ''), full && !over && S.cap && S.dirty ? '' : 'disabled') + btn('Suggerisci', 'auto') + '</p><p class="zwf-note">Vale per la settimana ' + weekDates(W.open) + '. Si può cambiare fino a <b>' + esc(when(W.lock)) + '</b>. Chi non cambia nulla gioca con la stessa squadra.</p>', 'is-sel') +
			tools() + '<div class="zwf-grid">' + (own.map(function (k) { var on = S.team.indexOf(k) >= 0; return cell(k, { act: 'toggle', on: on, pressed: on, off: !on && S.team.length < 5 && spent + R(k).c > W.cap }); }).join('') || '<p>Nessun wrestler con questo nome.</p>') + '</div><p class="zwf-note">Le barrette sono i punti fatti nelle ultime sei settimane. Il prezzo segue la forma e si aggiorna ogni lunedì.</p>';
	};
	function suggest() { // La squadra migliore entro il tetto, guardando la forma e la barra SPECIAL.
		var best = {}; best['0,0'] = [0, []];
		Object.keys(ME.cards).filter(function (k) { return W.roster[k]; }).forEach(function (k) {
			var v = avg(k) * METER[ME.charge[k] || 0] + .01, add = {};
			Object.keys(best).forEach(function (s) {
				var p = s.split(','), n = +p[0] + 1, c = +p[1] + R(k).c, id = n + ',' + c, val = best[s][0] + v;
				if (n <= 5 && c <= W.cap && (!best[id] || best[id][0] < val) && (!add[id] || add[id][0] < val)) add[id] = [val, best[s][1].concat(k)];
			});
			Object.keys(add).forEach(function (s) { best[s] = add[s]; });
		});
		var top = null;
		Object.keys(best).forEach(function (s) { if (s[0] === '5' && (!top || best[s][0] > top[0])) top = best[s]; });
		if (!top) return toast('Non hai cinque wrestler che stiano in ' + W.cap + ' crediti.', 1);
		S.team = top[1].slice().sort(function (a, b) { return avg(b) * METER[ME.charge[b] || 0] - avg(a) * METER[ME.charge[a] || 0]; });
		S.cap = S.team[0]; S.dirty = true; beep(SFX.ok); render();
		toast('Ecco la squadra più in forma che puoi permetterti.');
	}

	V.pronostici = function () {
		function side(d, s, mine, res) {
			var k = d[s], r = R(k), cls = mine === s ? ' is-on' : '';
			if (res) cls += res === s || res === 'x' ? ' is-win' : ' is-lose';
			var inner = sprite(k, s === 'b' ? 'is-flip' : '') + '<b>' + esc(r.n) + '</b>' + (res !== undefined ? '<small>' + d['p' + s] + ' punti</small>' : bars(k));
			return res !== undefined ? '<div class="zwf-side' + cls + '">' + inner + '</div>' : '<button type="button" class="zwf-side' + cls + '" data-act="pick" data-id="' + d.id + '" data-c="' + s + '" aria-pressed="' + (mine === s) + '">' + inner + '</button>';
		}
		var open = W.duels.map(function (d) { return '<div class="zwf-duel">' + side(d, 'a', ME.picks[d.id]) + '<span class="zwf-vs">VS</span>' + side(d, 'b', ME.picks[d.id]) + '</div>'; }).join('');
		var out = win('CHI VINCE IL DUELLO?', '<p>Tocca chi farà più punti nella settimana ' + weekDates(W.open) + '. Ogni pronostico giusto vale <b>+5</b>, tutti giusti valgono un <b>pacchetto</b>.</p>' + open + '<p class="zwf-note">Si può cambiare idea fino a ' + esc(when(W.lock)) + '. Se finisce pari, o se non lotta nessuno dei due, è buono per tutti.</p>');
		var live = (W.lcard || []).filter(function (c) { return c.lock > now(); }).map(function (c) { return [c, (ME.live || { picks: {} }).picks]; }).concat(W.card.map(function (c) { return [c, ME.picks]; }));
		if (live.length) out += win('SCHEDINA ' + esc(live[0][0].event), live.map(function (x) {
			var c = x[0], shut = c.lock <= now();
			return '<fieldset class="zwf-card"><legend>' + esc(c.title) + '</legend>' + c.options.map(function (o, i) { return '<button type="button" class="zwf-opt' + (String(x[1][c.id]) === String(i) ? ' is-on' : '') + '" data-act="pick" data-id="' + esc(c.id) + '" data-c="' + i + '"' + (shut ? ' disabled' : '') + '>' + o.keys.slice(0, 3).map(function (k) { return sprite(k, 'is-bust'); }).join('') + '<b>' + esc(o.n) + '</b></button>'; }).join('') + '</fieldset>';
		}).join('') + '<p class="zwf-note">Si chiude all’inizio dell’evento: ' + esc(when(live[0][0].lock)) + '.</p>');
		var mine = ME.live ? ME.live.picks : {};
		if (Object.keys(mine).length || W.final) out += win((W.final ? 'I RISULTATI' : 'DUELLI IN CORSO') + ' <small>' + weekDates(W.live) + '</small>', W.ldue.map(function (d) {
			var m = mine[d.id], ok = d.r && m && (d.r === 'x' || d.r === m);
			return '<div class="zwf-duel is-past">' + side(d, 'a', m, d.r) + '<span class="zwf-vs">' + (d.r && m ? (ok ? '<b class="ok">+5</b>' : '<b class="ko">NO</b>') : 'VS') + '</span>' + side(d, 'b', m, d.r) + '</div>';
		}).join('') + (W.lcard || []).filter(function (c) { return mine[c.id] !== undefined; }).map(function (c) { return '<p class="zwf-res">' + esc(c.title) + ': hai detto <b>' + esc(c.options[mine[c.id]].n) + '</b> ' + (c.r === '' ? '· in attesa del report' : c.r === 'x' || String(c.r) === String(mine[c.id]) ? '<b class="ok">+5</b>' : '<b class="ko">NO</b>') + '</p>'; }).join(''));
		return out;
	};

	V.album = function () {
		var all = Object.keys(W.roster), have = all.filter(function (k) { return ME.cards[k]; }).length;
		var list = sorted(all.filter(function (k) { return found(k) && (S.album === 'tutti' || (S.album === 'miei' ? ME.cards[k] : S.album === 'mancanti' ? !ME.cards[k] : R(k).t === S.album)); }));
		return win('ALBUM', '<div class="zwf-gauge is-album"><i style="width:' + have / all.length * 100 + '%"></i><span>' + have + ' / ' + all.length + '</span></div><p class="zwf-row">' + btn(icon('pack') + ' Apri' + (ME.daily || ME.packs ? ' <em>' + ((ME.daily ? 1 : 0) + ME.packs) + '</em>' : ''), 'pack', 'is-go', ME.daily || ME.packs ? '' : 'disabled') + btn('Pacchetto: ' + icon('coin') + ' ' + W.pack, 'buy', '', 'data-k="pack"' + (ME.coins < W.pack ? ' disabled' : '')) + '</p><p class="zwf-note">Giorni di fila: <b>' + ME.streak + '</b>. Ogni settimo giorno una carta d’argento o d’oro è sicura.</p>') +
			tools('<label><span class="zwf-sr">Mostra</span><select data-in="album">' + [['tutti', 'Tutti'], ['miei', 'Miei'], ['mancanti', 'Mancanti'], ['oro', 'Oro'], ['argento', 'Argento'], ['bronzo', 'Bronzo'], ['grigio', 'Grigio']].map(function (o) { return '<option value="' + o[0] + '"' + (S.album === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label>') +
			'<div class="zwf-grid is-album">' + (list.map(function (k) { return cell(k, { act: 'info', bars: false, tag: ME.cards[k] > 1 ? '<span class="zwf-n">×' + ME.cards[k] + '</span>' : '' }); }).join('') || '<p>Nessun wrestler qui.</p>') + '</div>';
	};

	V.leghe = function () {
		var id = S.league, r = S.rank[id], cur = ME.leagues.filter(function (l) { return l.id === id; })[0];
		if (!r) { loadRank(id); }
		var tabs = '<div class="zwf-tabs" role="tablist">' + [{ id: 0, name: 'Tutto il sito' }].concat(ME.leagues).map(function (l) { return '<button type="button" role="tab" aria-selected="' + (l.id === id) + '" data-act="league" data-id="' + l.id + '">' + esc(l.name) + '</button>'; }).join('') + '</div>';
		var body = !r ? '<p>Caricamento…</p>' :
			(r.champ ? '<div class="zwf-champ">' + icon('belt', 48) + '<p><small>CAMPIONE IN CARICA</small><b>' + esc(r.champ.n) + '</b><small>' + (r.champ.weeks > 1 ? 'da ' + r.champ.weeks + ' settimane di fila' : 'fresco di titolo') + '</small></p></div>' : '<div class="zwf-champ is-vacant">' + icon('belt', 48) + '<p><small>CINTURA</small><b>VACANTE</b><small>Va a chi fa più punti questa settimana</small></p></div>') +
			'<table class="zwf-hi"><thead><tr><th>#</th><th>STABLE</th><th>SETT.</th><th>TOTALE</th></tr></thead><tbody>' + r.rows.map(function (x, i) { return '<tr class="' + (x.me ? 'is-me' : '') + '"><td>' + (i + 1) + '</td><td>' + (x.c && W.roster[x.c] ? sprite(x.c, 'is-bust') : '<span class="zwf-spr is-bust"></span>') + '<span>' + esc(x.n) + (x.belt ? icon('belt', 12) : '') + '</span></td><td>' + x.w + '</td><td>' + x.s + '</td></tr>'; }).join('') + '</tbody></table>' +
			(r.history.length ? '<h3>ALBO D’ORO</h3><ul class="zwf-hall">' + r.history.map(function (h) { return '<li><span>' + weekDates(h.w) + '</span><b>' + esc(h.n) + '</b><i>' + h.p + '</i></li>'; }).join('') + '</ul>' : '');
		return win('CLASSIFICHE <small>' + esc(W.season) + '</small>', tabs + (cur ? '<p class="zwf-inv">Codice della lega: <b>' + esc(cur.code) + '</b> ' + btn('Invita', 'invite', 'is-small', 'data-c="' + esc(cur.code) + '" data-n="' + esc(cur.name) + '"') + '</p>' : '') + body) +
			win('LA TUA LEGA', '<p>Gioca con gli amici: ogni settimana la cintura passa a chi fa più punti.</p><div class="zwf-two"><form data-form="join"><label for="zwf-join">Ho un codice</label><input id="zwf-join" name="code" required maxlength="6" autocapitalize="characters" autocomplete="off" value="' + esc(S.invite || '') + '" placeholder="ABC234"><button class="zwf-btn">ENTRA</button></form><form data-form="league"><label for="zwf-lname">Creane una</label><input id="zwf-lname" name="name" required minlength="3" maxlength="20" autocomplete="off" placeholder="Nome della lega"><button class="zwf-btn">CREA</button></form></div>');
	};
	function loadRank(id) { call('rank', { league: id }).then(function (r) { S.rank[id] = r; if (S.view === 'leghe') render(); }, function (e) { toast(e.message, 1); S.league = 0; }); }

	V.arcade = function () {
		var a = S.arcade, hi = +(mem.get('hi') || 0), out;
		if (!W.past) return win('ARCADE', '<p>Non ci sono ancora settimane da rigiocare.</p>');
		if (!a) {
			out = stage(order(S.team, S.cap)) + win('ARCADE', '<p>La tua squadra finisce in una <b>settimana vera del passato</b>, scelta a caso. Quanti punti avrebbe fatto?</p><p class="zwf-row">' + (S.team.length === 5 && S.cap ? btn('SUONA IL GONG', 'gong', 'is-go') : btn('Prima scegli la squadra', 'go', 'is-go', 'data-v="squadra"')) + '</p><p class="zwf-note">Non dà gettoni e non tocca la classifica: serve a prenderci la mano. Record: <b>' + hi + '</b></p>');
			return out;
		}
		var done = a.step >= 5;
		out = '<div class="zwf-top">' + stage(a.cards.map(function (c) { return c.k; }), function (k, i) { return i < a.step ? '<span class="zwf-pts' + (a.cards[i].base == null ? ' is-wait' : '') + '">' + (a.cards[i].base == null ? '0' : '+' + a.cards[i].pts) + '</span>' : ''; }) +
			'<div class="zwf-score"><p>SETTIMANA<small>' + weekDates(a.week) + ' ' + (a.week.slice(0, 4)) + '</small></p><strong>' + a.cards.slice(0, a.step).reduce(function (s, c) { return s + c.pts; }, 0) + '<small>PUNTI</small></strong></div></div>';
		out += win(done ? (a.total > a.hi ? 'NUOVO RECORD!' : 'FINE') : 'ROUND ' + (a.step + 1), '<ul class="zwf-log">' + a.cards.slice(0, a.step).map(function (c) {
			return '<li><span>' + sprite(c.k, 'is-bust') + '</span><div><b>' + esc(R(c.k).n) + (c.cap > 1 ? ' <em>CAPITANO ×2</em>' : '') + '</b>' + ((a.log[c.k] || []).map(function (e) { return '<a href="' + esc(conf.home + '?p=' + e.post) + '">' + esc(e.show) + ': ' + esc(e.why) + ' <span>+' + e.pts + '</span></a>'; }).join('') || '<small>Quella settimana non ha lottato</small>') + '</div><strong>' + c.pts + '</strong></li>';
		}).join('') + '</ul>' + (done ? '<p>Il migliore di quella settimana: <b>' + esc(a.mvp.n) + '</b>, ' + a.mvp.pts + ' punti.</p><p class="zwf-row">' + btn('ANCORA', 'gong', 'is-go') + btn('Cambia squadra', 'go', '', 'data-v="squadra"') + '</p>' : ''));
		return out;
	};

	V.regole = function () {
		function row(a, b) { return '<tr><td>' + a + '</td><td>' + b + '</td></tr>'; }
		return win('COME SI GIOCA', '<ol class="zwf-rules"><li><b>Apri</b> un pacchetto al giorno: tre wrestler. I doppioni diventano gettoni da spendere nell’album.</li><li><b>Schiera</b> cinque wrestler entro ' + W.cap + ' crediti, con un capitano che vale doppio. Si chiude il lunedì alle 20.</li><li><b>Pronostica</b> tre duelli. Quando c’è un PLE arriva anche la schedina.</li></ol>') +
			win('I PUNTI', '<table class="zwf-tab"><tbody>' + row('Vittoria', '10') + row('Match senza vincitore', '5') + row('Sconfitta', '3') + row('Titolo conquistato', '+15') + row('Titolo difeso', '+5') + row('Royal Rumble, Money in the Bank, Elimination Chamber, finale di un torneo', '+15') + row('Tutto, se succede in un PLE', '×2') + row('Capitano', '×2') + row('Pronostico giusto', '+5') + '</tbody></table><p class="zwf-note">I punti arrivano dai report pubblicati in Risultati. Contano ' + (W.feds.indexOf('WWE') >= 0 ? 'Raw, SmackDown, NXT, gli speciali e i PLE della WWE' : '') + (W.feds.length > 1 ? ', più ' : '') + (W.feds.indexOf('AEW') >= 0 ? 'Dynamite, Collision e i pay-per-view della AEW' : '') + '.</p>') +
			win('LA BARRA SPECIAL', '<p>Il tuo wrestler non ha lottato? Se lo tieni in squadra la barra si carica: al match dopo i suoi punti valgono <b>×2</b>, dopo due settimane <b>×3</b>. Se lo togli, si azzera.</p>') +
			win('LA CINTURA', '<p>In ogni lega, e nella classifica del sito, la cintura va ogni settimana a chi fa più punti. A parità resta al campione. Un quinto dei punti fatti diventa gettoni.</p>') +
			win('LA TUA PASSWORD', '<p>È l’unico modo per ritrovare la partita su un altro telefono o computer. Nessuno, nemmeno la redazione, può recuperarla.</p><p class="zwf-pass" data-pass>' + (S.showCode ? esc(code.replace(/[^A-Z0-9]/g, '').replace(/(.{4})(?=.)/g, '$1-')) : '••••-••••-••••-••••') + '</p><p class="zwf-row">' + btn(S.showCode ? 'Nascondi' : 'Mostra', 'showcode') + btn('Copia', 'copycode') + btn('Esci da questo dispositivo', 'logout', 'is-dim') + '</p>');
	};

	/* ---------- Finestre ---------- */
	var M = {};
	M.code = function () {
		return '<h2 id="zwf-mt">SALVA LA PASSWORD</h2><p>Come nei giochi di una volta: con questa ritrovi la tua stable ovunque. Scrivila o copiala, perché non si può recuperare.</p><p class="zwf-pass">' + esc(S.modal.code) + '</p><p class="zwf-row">' + btn('COPIA', 'copycode') + btn('L’HO SALVATA', 'saved', 'is-go') + '</p>';
	};
	M.pack = function () {
		var m = S.modal, c = m.cards, left = c.length - m.n;
		return '<h2 id="zwf-mt">' + (m.kind === 'giorno' ? 'GIORNO ' + m.streak : 'PACCHETTO EXTRA') + '</h2>' + (m.good ? '<p>Sette giorni di fila: carta d’argento o d’oro sicura!</p>' : '') + '<div class="zwf-draw">' + c.map(function (x, i) {
			var r = R(x.k);
			return i < m.n ? '<div class="zwf-pull t-' + x.t + (i === m.n - 1 ? ' is-new' : '') + '"><span class="zwf-cost">' + r.c + '</span>' + sprite(x.k) + '<b>' + esc(r.n) + '</b><small>' + (x.new ? 'NUOVO!' : 'DOPPIONE +' + x.coins) + '</small></div>' : '<button type="button" class="zwf-pull is-back" data-act="flip" aria-label="Gira la carta ' + (i + 1) + '">' + icon('pack', 48) + '</button>';
		}).join('') + '</div><p class="zwf-row">' + (left ? btn('GIRA', 'flip', 'is-go') : (ME.packs ? btn('Apri un altro (' + ME.packs + ')', 'pack') : '') + (ME.team.length ? btn('OK', 'close', 'is-go') : btn('SCEGLI LA SQUADRA', 'go', 'is-go', 'data-v="squadra"'))) + '</p>';
	};
	M.info = function () {
		var k = S.modal.k, r = R(k), n = ME.cards[k] || 0, t = W.tiers[r.t];
		return '<h2 id="zwf-mt">' + esc(r.n) + '</h2><div class="zwf-info t-' + r.t + '"><div class="zwf-plate' + (n ? '' : ' is-miss') + '">' + sprite(k) + '</div><dl><dt>Fascia</dt><dd>' + TIER[r.t] + ' · ' + r.c + ' crediti' + (r.tr ? r.tr > 0 ? ' (in salita)' : ' (in calo)' : '') + '</dd><dt>Ultime sei settimane</dt><dd>' + bars(k) + '</dd><dt>Punti di media</dt><dd>' + avg(k).toFixed(1).replace('.', ',') + '</dd>' + (r.ch ? '<dt>Campione</dt><dd>' + icon('belt', 16) + ' secondo i nostri report</dd>' : '') + '<dt>Copie</dt><dd>' + n + '</dd></dl></div>' +
			(r.l.length ? '<ul class="zwf-log">' + r.l.map(function (e) { return '<li><div><a href="' + esc(conf.home + '?p=' + e.post) + '">' + esc(e.show) + ': ' + esc(e.why) + ' <span>+' + e.pts + '</span></a></div></li>'; }).join('') + '</ul>' : '') +
			(r.m ? '<p class="zwf-note">Il suo personaggio è ancora da disegnare.</p>' : '') +
			'<p class="zwf-row">' + (n ? (r.i2 ? btn(n >= 3 ? 'Cambia colori' : 'Colori alternativi: ' + n + ' copie su 3', 'colors', '', n >= 3 ? 'data-k="' + esc(k) + '"' : 'disabled') : '') : btn('Ingaggia: ' + icon('coin') + ' ' + t.price, 'buy', 'is-go', 'data-k="' + esc(k) + '"' + (ME.coins < t.price ? ' disabled' : ''))) + btn('Chiudi', 'close') + '</p>';
	};

	/* ---------- Disegno della pagina ---------- */
	var NAV = [['ring', 'RING', 'ring'], ['squadra', 'SQUADRA', 'team'], ['pronostici', 'PRONOSTICI', 'vs'], ['album', 'ALBUM', 'album'], ['leghe', 'LEGHE', 'belt']];
	function render() {
		var f = document.activeElement, keep = f && root.contains(f) ? [f.dataset.act, f.dataset.k, f.dataset.v, f.dataset.id, f.dataset.c, f.dataset.in, f.selectionStart] : null, t = root.querySelector('.zwf-toast'), typed = {};
		root.querySelectorAll('input[id]').forEach(function (i) { typed[i.id] = i.value; }); // Quello che si sta scrivendo non va perso.
		var on = ME ? S.view : 'title', hud = ME ? '<header class="zwf-hud"><button type="button" class="zwf-logo is-small" data-act="go" data-v="ring" aria-label="FANTA ZW, al ring"><b>FANTA</b> <i>ZW</i></button><p class="zwf-who">' + esc(ME.name) + '</p><p class="zwf-coins" aria-label="' + ME.coins + ' gettoni">' + icon('coin') + ME.coins + '</p><button type="button" class="zwf-ib" data-act="go" data-v="regole" aria-label="Regole e password">' + icon('book') + '</button><button type="button" class="zwf-ib" data-act="sound" aria-pressed="' + sound + '" aria-label="Suoni">' + icon(sound ? 'on' : 'off') + '</button></header>' : '';
		root.innerHTML = '<div class="zwf-in v-' + on + '">' + hud + (ME ? '<nav class="zwf-nav" aria-label="Gioco">' + NAV.map(function (n) { return '<button type="button" data-act="go" data-v="' + n[0] + '"' + (on === n[0] ? ' aria-current="page"' : '') + '>' + icon(n[2], n[2] === 'belt' ? 19 : 24) + '<span>' + n[1] + '</span></button>'; }).join('') + '</nav>' : '') + '<div class="zwf-view">' + V[on]() + '</div></div>' +
			(S.modal ? '<div class="zwf-modal" role="dialog" aria-modal="true" aria-labelledby="zwf-mt"><div class="zwf-win">' + M[S.modal.type]() + '</div></div>' : '') + '<div class="zwf-toast" role="status" aria-live="polite"></div>';
		if (ST) ST.mount(root, render);
		if (t && t.className.indexOf('is-on') > 0) root.replaceChild(t, root.lastChild);
		root.querySelectorAll('[data-arena]').forEach(function (c) { if (ST && ST.scene(c)) return; if (c.dataset.arena) return arena(c, 1); if (!arena.cv) arena(arena.cv = document.createElement('canvas')); c.width = 256; c.height = 176; c.getContext('2d').drawImage(arena.cv, 0, 0); });
		root.querySelectorAll('input[id]').forEach(function (i) { if (typed[i.id]) i.value = typed[i.id]; });
		var target = null;
		if (keep) target = [].filter.call(root.querySelectorAll('[data-act],[data-in]'), function (e) { return e.dataset.act === keep[0] && e.dataset.k === keep[1] && e.dataset.v === keep[2] && e.dataset.id === keep[3] && e.dataset.c === keep[4] && e.dataset.in === keep[5]; })[0];
		if (f && f.id && f.tagName === 'INPUT' && keep) target = document.getElementById(f.id) || target;
		if (S.modal && !(target && target.closest('.zwf-modal'))) target = root.querySelector('.zwf-modal .is-go:not([disabled])') || root.querySelector('.zwf-modal button:not([disabled])');
		if (target && (keep || S.modal)) { target.focus({ preventScroll: true }); if (keep && keep[5] === 'q') try { target.setSelectionRange(keep[6], keep[6]); } catch (e) { /* */ } }
	}
	function go(v, silent) {
		if (!V[v] || v === 'title') v = 'ring';
		if (S.view === 'squadra' && v !== 'squadra' && S.dirty && S.team.length !== 5) { S.dirty = false; setMe(ME); }
		S.view = v; S.modal = null; S.q = ''; if (v === 'arcade') S.arcade = null; if (v === 'leghe') S.rank = {};
		render();
		if (!silent) { if (location.hash !== '#' + v) history.pushState(null, '', '#' + v); var y = root.getBoundingClientRect().top; if (y < 0) window.scrollTo(0, window.scrollY + y); }
	}
	function copy(s, ok) {
		var done = function () { beep(SFX.ok); toast(ok); };
		if (navigator.clipboard) navigator.clipboard.writeText(s).then(done, function () { toast('Copia non riuscita: seleziona il testo a mano.', 1); });
		else toast('Copia non riuscita: seleziona il testo a mano.', 1);
	}

	var A = {
		go: function (d) { beep(SFX.move); go(d.v); },
		old: function () { S.old = !S.old; render(); },
		sound: function () { sound = !sound; mem.set('sound', sound ? '1' : '0'); beep(SFX.ok); render(); },
		info: function (d) { S.modal = { type: 'info', k: d.k }; beep(SFX.move); render(); },
		close: function () { S.modal = null; render(); },
		saved: function () { S.modal = null; render(); A.pack(); },
		copycode: function () { copy(code.replace(/[^A-Z0-9]/gi, '').toUpperCase().replace(/(.{4})(?=.)/g, '$1-'), 'Password copiata.'); },
		showcode: function () { S.showCode = !S.showCode; render(); },
		logout: function () { if (window.confirm('Hai salvato la password? Senza non potrai più rientrare con questa stable.')) { code = ''; mem.set('code', null); ME = null; S.dirty = false; S.view = 'ring'; render(); } },
		pack: function () {
			if (!ME.daily && !ME.packs) return toast('Il prossimo pacchetto arriva a mezzanotte.');
			act('pack', {}, function (r) { S.modal = { type: 'pack', cards: r.cards, kind: r.kind, streak: r.streak, good: r.good, n: 0 }; beep(SFX.move); render(); });
		},
		flip: function () { var m = S.modal; if (!m || m.n >= m.cards.length) return; m.n++; beep(m.cards[m.n - 1].t === 'oro' ? SFX.gold : SFX.card); render(); },
		buy: function (d) { act('buy', { what: d.k }, function () { if (d.k === 'pack') { A.pack(); } else { beep(SFX.gold); toast(R(d.k).n + ' è nella tua stable!'); render(); } }); },
		colors: function (d) { p2[d.k] ? delete p2[d.k] : p2[d.k] = 1; mem.set('p2', JSON.stringify(p2)); beep(SFX.ok); render(); },
		toggle: function (d) {
			var i = S.team.indexOf(d.k);
			if (i >= 0) { S.team.splice(i, 1); if (S.cap === d.k) S.cap = ''; }
			else if (S.team.length >= 5) { beep(SFX.no); return toast('Sono già cinque: prima togline uno.', 1); }
			else if (cost(S.team) + R(d.k).c > W.cap) { beep(SFX.no); return toast(R(d.k).n + ' costa ' + R(d.k).c + ': te ne restano ' + (W.cap - cost(S.team)) + '.', 1); }
			else S.team.push(d.k);
			S.dirty = true; beep(SFX.move); render();
		},
		cap: function (d) { S.cap = d.k; S.dirty = true; beep(SFX.ok); render(); },
		auto: suggest,
		save: function () { act('team', { team: S.team, captain: S.cap }, function (r, all) { S.dirty = false; setMe(all.me); beep(SFX.gold); render(); toast('Squadra confermata. In bocca al lupo!'); }); },
		pick: function (d) { act('pick', { id: d.id, choice: d.c }, function () { beep(SFX.ok); render(); }); },
		league: function (d) { S.league = +d.id; render(); },
		invite: function (d) {
			var url = conf.page + '#lega=' + d.c, text = 'Ti sfido a FANTA ZW nella lega «' + d.n + '»: entra con il codice ' + d.c;
			if (navigator.share) navigator.share({ title: 'FANTA ZW', text: text, url: url }).catch(function () { /* annullato */ });
			else copy(text + ' ' + url, 'Invito copiato.');
		},
		gong: function () {
			act('arcade', { team: S.team, captain: S.cap }, function (r) {
				r.cards.sort(function (a, b) { return b.cap - a.cap; });
				r.step = calm ? 5 : 0; r.hi = +(mem.get('hi') || 0); S.arcade = r; beep(SFX.bell); render();
				if (r.total > r.hi) mem.set('hi', r.total);
				(function next() { if (S.arcade !== r || r.step >= 5) return; setTimeout(function () { if (S.arcade !== r || S.view !== 'arcade') return; r.step++; beep(r.step === 5 ? SFX.gold : r.cards[r.step - 1].pts ? SFX.card : SFX.no); render(); next(); }, 750); })();
			});
		}
	};
	function clear() { root.querySelectorAll('input[id]').forEach(function (i) { i.value = ''; }); }
	var F = {
		'new': function (v) { act('new', { name: v.name }, function (r) { code = r.code; mem.set('code', code); S.view = S.invite ? 'leghe' : 'ring'; S.modal = { type: 'code', code: code }; beep(SFX.gold); render(); }); },
		login: function (v) { var old = code; code = v.code.trim().toUpperCase(); S.busy = true; call('me', {}).then(function (r) { S.busy = false; mem.set('code', code); setMe(r.me); beep(SFX.gold); go(S.invite ? 'leghe' : 'ring'); }, function (e) { S.busy = false; code = old; beep(SFX.no); toast(e.message, 1); }); },
		join: function (v) { act('league', { code: v.code }, function (r) { clear(); S.invite = ''; S.league = r.id; S.rank = {}; beep(SFX.gold); render(); toast('Sei dentro!'); }); },
		league: function (v) { act('league', { name: v.name }, function (r) { clear(); var l = ME.leagues.filter(function (x) { return x.code === r.code; })[0]; S.league = l ? l.id : 0; S.rank = {}; beep(SFX.gold); render(); toast('Lega creata: il codice è ' + r.code); }); }
	};
	root.addEventListener('click', function (e) {
		if (e.target.classList.contains('zwf-modal') && S.modal && S.modal.type === 'info') return A.close();
		var b = e.target.closest('[data-act]');
		if (b && !b.disabled && A[b.dataset.act]) A[b.dataset.act](b.dataset);
	});
	root.addEventListener('submit', function (e) {
		var f = e.target.closest('[data-form]'), v = {};
		if (!f) return;
		e.preventDefault();
		[].forEach.call(f.elements, function (x) { if (x.name) v[x.name] = x.value; });
		if (S.busy) return;
		F[f.dataset.form](v);
	});
	root.addEventListener('input', function (e) { var k = e.target.dataset.in; if (k) { S[k] = e.target.value; render(); } });
	root.addEventListener('keydown', function (e) {
		if (!S.modal) return;
		if (e.key === 'Escape' && S.modal.type !== 'code') { e.preventDefault(); A.close(); }
		if (e.key === 'Tab') { // Il tabulatore resta nella finestra.
			var f = root.querySelectorAll('.zwf-modal a, .zwf-modal button:not([disabled])'), a = f[0], z = f[f.length - 1];
			if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
		}
	});
	function route() {
		var m = location.hash.match(/^#lega=([a-z0-9]{6})$/i);
		if (m) { S.invite = m[1].toUpperCase(); return 'leghe'; }
		return location.hash.slice(1);
	}
	window.addEventListener('popstate', function () { if (ME) go(route() || 'ring', true); });
	setInterval(function () { root.querySelectorAll('[data-left]').forEach(function (e) { e.textContent = left(+e.dataset.left); }); }, 1000);
	document.addEventListener('visibilitychange', function () { // Al ritorno sulla pagina, punti aggiornati.
		if (!document.hidden && W && Date.now() - W.at > 3e5 && !S.modal && !S.busy) loadWorld().then(function () { return ME ? call('me', {}).then(function (r) { setMe(r.me); }) : 0; }).then(render, function () { /* alla prossima */ });
	});

	function start() {
		loadWorld().then(function () {
			var v = route();
			if (!code) { S.view = v || 'ring'; return render(); }
			return call('me', {}).then(function (r) { setMe(r.me); go(v || 'ring', true); }, function (e) { if (e.status !== 401) throw e; code = ''; S.old = true; render(); toast('Password non riconosciuta: inseriscila di nuovo.', 1); });
		}).catch(function (e) { root.innerHTML = '<div class="zwf-boot"><p class="zwf-logo"><b>FANTA</b> <i>ZW</i></p><p>' + esc(e.message) + '</p><button type="button" class="zwf-btn is-go">RIPROVA</button></div>'; root.querySelector('button').onclick = start; });
	}
	start();
})();
