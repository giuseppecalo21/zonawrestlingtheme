/* Prova degli stili: cambia interfaccia e disegno dei personaggi senza toccare il gioco. Si accende con l'opzione "stili". */
(function () {
	'use strict';
	var EXT = window.ZWFStiliExt || {};
	var G = [['console', 'Console (attuale)'], ['diretta', 'Diretta TV'], ['gdr', 'Gioco di ruolo'], ['tascabile', 'Console portatile'], ['cabinato', 'Sala giochi']];
	var P = [['pupazzi', 'Originali'], ['sfumato', 'Ombre morbide'], ['arena', 'Luci d’arena'], ['tascabile', 'Tascabile'], ['trentadue', '32 bit'], ['liscio', 'Senza pixel']];
	function has(l, v) { return l.some(function (x) { return x[0] === v; }); }
	function mem(k, v) { try { if (v === undefined) return localStorage.getItem('zwf-' + k); localStorage.setItem('zwf-' + k, v); } catch (e) { /* */ } }
	var q = new URLSearchParams(location.search), g = q.get('grafica') || mem('grafica'), p = q.get('personaggi') || mem('personaggi');
	if (!has(G, g)) g = 'console';
	if (!has(P, p)) p = 'pupazzi';

	function pen(cv, seed) { // Tela 256×176 e casualità ripetibile: il fondale viene uguale a ogni visita.
		var c = cv.getContext('2d'), s = seed; cv.width = 256; cv.height = 176;
		return {
			box: function (f, a, b, l, m) { c.fillStyle = f; c.fillRect(Math.round(a), Math.round(b), Math.round(l), Math.round(m)); },
			rnd: function () { s = s * 16807 % 2147483647; return s / 2147483647; }
		};
	}
	function bands(d, cols, y0, y1) { // Cielo a fasce con il retino.
		for (var y = y0; y < y1; y++) for (var x = 0; x < 256; x += 2) { var v = (y - y0) / (y1 - y0) * (cols.length - 1), b = Math.floor(v), t = [.2, .7, .9, .45][(x / 2 % 2) + (y % 2) * 2]; d.box(cols[Math.min(cols.length - 1, b + (v - b > t ? 1 : 0))], x, y, 2, 1); }
	}
	function ring(d, o) { // Stesso ring del gioco, con altri materiali.
		var y, x, i;
		for (y = 104; y < 156; y++) { var k = (y - 104) / 52, lx = 38 - k * 30; d.box(o.mat[y % 2], lx, y, 256 - lx * 2, 1); d.box(o.edge, lx, y, 2, 1); d.box(o.edge, 254 - lx, y, 2, 1); }
		for (i = 0; i < 46; i++) d.box(o.mat[2], 50 + d.rnd() * 156, 108 + d.rnd() * 44, 3 + d.rnd() * 8, 1);
		o.ropes.forEach(function (c, n) { y = 80 + n * 8; d.box(c[0], 38, y, 180, 2); d.box(c[1], 38, y + 2, 180, 1); });
		[34, 216].forEach(function (a, n) { d.box(o.post[0], a - 1, 73, 8, 34); d.box(o.post[1], a, 74, 6, 32); d.box(o.post[2], a + 1, 74, 2, 32); o.ropes.forEach(function (c, j) { d.box(o.post[0], a - 2, 77 + j * 8, 10, 7); d.box(o.pad[n], a - 1, 78 + j * 8, 8, 5); d.box('rgba(255,255,255,.4)', a - 1, 78 + j * 8, 8, 1); }); });
		for (y = 156; y < 176; y++) d.box(y < 157 ? o.apron[2] : y < 159 ? o.apron[3] : o.apron[y % 2], 8, y, 240, 1);
		for (x = 14; x < 226; x += o.step) o.skirt(x);
	}

	/* Diretta TV: palazzetto con rampa, maxischermo e fuochi. */
	function diretta(cv) {
		var d = pen(cv, 23), box = d.box, rnd = d.rnd, x, y, i;
		bands(d, ['#050608', '#0c1014', '#151c22', '#1f2a31'], 0, 104);
		// Americane
		[6, 15].forEach(function (b) { box('#5b6870', 0, b, 256, 1); }); for (x = 0; x < 256; x += 6) for (i = 0; i < 8; i++) box('#39444b', x + (x / 6 % 2 ? i * .75 : 6 - i * .75), 7 + i, 1, 1);
		[18, 52, 86, 170, 204, 238].forEach(function (a, n) { box('#2a3238', a - 4, 14, 9, 6); box('#f4f8ff', a - 3, 19, 7, 2); for (y = 21; y < 78; y++) { var l = 2 + (y - 21) * .15, cx = a + (128 - a) * (y - 21) / 170; for (x = Math.round(cx - l); x < cx + l; x++) if ((x + y) % 2 === 0 && (y % 2 || y < 44)) box(n % 2 ? 'rgba(255,226,150,.2)' : 'rgba(220,236,255,.2)', x, y, 1, 1); } });
		// Maxischermo a tre pannelli
		[[58, 26, 32, 40], [94, 20, 68, 46], [166, 26, 32, 40]].forEach(function (b, n) {
			box('#05070a', b[0], b[1], b[2], b[3]); box('#8fa0aa', b[0], b[1], b[2], 1); box('#4b585f', b[0], b[1] + b[3] - 1, b[2], 1); box('#8fa0aa', b[0], b[1], 1, b[3]); box('#4b585f', b[0] + b[2] - 1, b[1], 1, b[3]);
			for (y = 2; y < b[3] - 2; y++) for (x = 2; x < b[2] - 2; x++) { var s = (x + y * .6 + n * 9) % 22; box(s < 9 ? (y % 2 ? '#c5121f' : '#a50d19') : s < 11 ? '#ffce3a' : (y % 2 ? '#5c0910' : '#4b070d'), b[0] + x, b[1] + y, 1, 1); }
		});
		['111111.11...11', '...11..11...11', '..11...11.1.11', '.11....1111111', '111111..11.11.'].forEach(function (r, j) { for (i = 0; i < r.length; i++) if (r[i] === '1') { box('#2b0307', 100 + i * 4 + 1, 30 + j * 5 + 2, 4, 5); } });
		['111111.11...11', '...11..11...11', '..11...11.1.11', '.11....1111111', '111111..11.11.'].forEach(function (r, j) { for (i = 0; i < r.length; i++) if (r[i] === '1') box(j < 2 ? '#ffffff' : j < 3 ? '#dfe7ec' : '#a9b7bf', 100 + i * 4, 30 + j * 5, 4, 5); });
		// Palco e fontane di scintille
		box('#39444b', 52, 66, 152, 2); box('#10161a', 52, 68, 152, 6); for (x = 54; x < 204; x += 5) box('#c5121f', x, 70, 3, 2);
		[56, 200].forEach(function (a) { for (i = 0; i < 90; i++) { var h = rnd(), sp = (1 - h) * 4 + h * h * 11; box(h > .8 ? '#ff7a1c' : rnd() > .4 ? '#ffe27a' : '#ffffff', a + (rnd() - .5) * sp * 2, 66 - h * 40, 1, rnd() > .6 ? 2 : 1); } });
		// Pubblico: file fitte, qualche telefono e cartello
		for (var r = 0; r < 5; r++) for (x = -3 + r % 2 * 3; x < 256; x += 6) { y = 70 + r * 7; if (r < 2 && x > 48 && x < 204) continue; if (x > 112 && x < 142) continue; var sh = ['#1c252b', '#232e35', '#2c3941', '#364650', '#40525d'][r]; box(sh, x, y + 3, 6, 7); box(r > 2 ? ['#a87653', '#7c5237', '#c08e69', '#5b3b28'][Math.floor(rnd() * 4)] : '#3b4a52', x + 1, y, 3, 4); box('#0e1316', x + 1, y - 1, 3, 1); if (rnd() > .93) box('#e9f6ff', x + 4, y - 2, 1, 2); if (rnd() > .97) { box('#f4f4ee', x - 1, y - 6, 9, 5); box('#c5121f', x + 1, y - 4, 5, 1); } }
		for (y = 74; y < 104; y++) { var w = 7 + (y - 74) * .32; box(y % 3 ? '#4b585f' : '#5f6e77', 128 - w, y, w * 2, 1); box('#ffce3a', 128 - w, y, 1, 1); box('#ffce3a', 127 + w, y, 1, 1); }
		box('#0a0d10', 0, 104, 256, 72); for (y = 108; y < 176; y += 4) box('#12181c', 0, y, 256, 1);
		ring(d, { mat: ['#aeb9bf', '#b9c4ca', '#94a1a8'], edge: '#1a2126', ropes: [['#e3192a', '#6a0a13'], ['#f4f8fa', '#7c8990'], ['#e3192a', '#6a0a13']], post: ['#0a0d10', '#55636b', '#b8c6ce'], pad: ['#e3192a', '#1d242a'], apron: ['#15191c', '#1b2124', '#f4f8fa', '#e3192a'], step: 19, skirt: function (x) { box('#e3192a', x, 163, 9, 2); box('#ffce3a', x, 166, 9, 1); } });
	}

	/* Gioco di ruolo: la piazza davanti al castello, di giorno. */
	function gdr(cv) {
		var d = pen(cv, 41), box = d.box, rnd = d.rnd, x, y, i;
		bands(d, ['#3f8fd0', '#5fabdf', '#8cc8ea', '#c4e6f0', '#eef6e0'], 0, 72);
		[[30, 20, 40], [88, 11, 26], [206, 17, 46], [150, 27, 22]].forEach(function (o) { for (i = -o[2] / 2; i < o[2] / 2; i++) { var h = Math.round(Math.abs(Math.sin(i * .42 + o[0])) * 4 + 5 - Math.abs(i) / o[2] * 8); if (h > 0) { box('#ffffff', o[0] + i, o[1] - h, 1, h + 2); box('#cfe6f2', o[0] + i, o[1], 1, 2); } } });
		for (x = 0; x < 256; x++) { var m = 50 + Math.round(Math.sin(x * .035 + 1) * 6 + Math.sin(x * .11) * 2); box('#7fb6a0', x, m, 1, 40); box('#9ccbb0', x, m, 1, 2); }
		// Castello
		function wall(a, b, l, h, hi, lo) { box('#3b3550', a - 1, b - 1, l + 2, h + 1); for (y = 0; y < h; y++) for (x = 0; x < l; x++) { var j = Math.floor(y / 4), mort = y % 4 === 3 || (x + (j % 2) * 4) % 8 === 7; box(mort ? lo : x < l * .3 ? hi : x > l * .8 ? lo : '#b9b2c2', a + x, b + y, 1, 1); } for (x = 0; x < l; x += 6) { box('#3b3550', a + x - 1, b - 5, 5, 5); box(hi, a + x, b - 4, 3, 4); } }
		wall(66, 40, 124, 40, '#d8d2da', '#8f87a0'); wall(56, 26, 20, 54, '#e4dfe2', '#9a91a9'); wall(180, 26, 20, 54, '#e4dfe2', '#9a91a9'); wall(106, 20, 44, 60, '#e4dfe2', '#9a91a9');
		[[66, 12], [190, 12]].forEach(function (t) { for (y = 0; y < 15; y++) { box('#3b1f2b', t[0] - y * .8 - 1, t[1] + y - 4, y * 1.6 + 2, 1); box(y % 3 === 2 ? '#8e2a2c' : '#c6453a', t[0] - y * .8, t[1] + y - 4, y * 1.6, 1); } });
		box('#3b3550', 118, 46, 20, 34); box('#2a2238', 120, 48, 16, 32); for (y = 48; y < 80; y += 4) box('#6b6480', 120, y, 16, 1); for (x = 122; x < 136; x += 4) box('#6b6480', x, 48, 1, 32);
		[[62, 42], [186, 42], [113, 34], [137, 34]].forEach(function (f) { box('#3b3550', f[0], f[1], 7, 9); box('#f5c542', f[0] + 1, f[1] + 1, 5, 7); box('#3b3550', f[0] + 3, f[1], 1, 9); });
		[[88, 44, '#2f5fb0'], [160, 44, '#b5322f']].forEach(function (b) { box('#3b1f2b', b[0] - 1, b[1] - 1, 12, 23); box(b[2], b[0], b[1], 10, 20); box('#f5c542', b[0], b[1], 10, 2); box('#f5c542', b[0] + 3, b[1] + 7, 4, 4); box(b[2], b[0], b[1] + 20, 3, 2); box(b[2], b[0] + 7, b[1] + 20, 3, 2); });
		[[128, -4], [76, -2], [180, -2]].forEach(function (f, n) { if (n) return; box('#3b3550', 128, 4, 1, 14); for (i = 0; i < 14; i++) box(n ? '#2f5fb0' : '#c6453a', 129 + i, 5 + Math.round(Math.sin(i * .6)), 1, 6); });
		// Prato, alberi, paesani dietro lo steccato
		for (y = 78; y < 176; y++) box(y % 6 === 0 ? '#5d9a3c' : '#68a843', 0, y, 256, 1); for (i = 0; i < 260; i++) box(rnd() > .5 ? '#7fbf52' : '#4f8a34', rnd() * 256, 80 + rnd() * 96, 1 + rnd() * 2, 1);
		for (y = 80; y < 104; y++) { var w = 9 + (y - 80) * .7; box(y % 3 ? '#dcb97c' : '#c9a468', 128 - w, y, w * 2, 1); }
		[[14, 66], [38, 72], [220, 71], [244, 65]].forEach(function (t) { box('#4a2f22', t[0] - 2, t[1] + 8, 5, 14); for (y = -16; y < 12; y++) { var l = Math.sqrt(Math.max(0, 200 - y * y * 1.1)); for (x = -l; x < l; x += 2) box(x + y < -9 ? '#7fbf52' : (x + y + 40) % 8 < 2 ? '#2f6b34' : x + y > 8 ? '#2f6b34' : '#418a3b', t[0] + x, t[1] + y, 2, 1); } });
		var skin = ['#f0b48a', '#c98a5c', '#8a5634', '#f4c6a0'], tun = ['#b5322f', '#2f5fb0', '#d9952b', '#6a4a8c', '#3d7a4a', '#e6dcc4'], hat = ['#5a3a22', '#d9952b', '#3b3550', '#8e2a2c'];
		for (var r = 0; r < 2; r++) for (x = -2 + r * 6; x < 256; x += 12) { if (x > 102 && x < 146) continue; y = 82 + r * 8; box('#3b2a30', x, y, 8, 15); box(tun[Math.floor(rnd() * 6)], x + 1, y + 6, 6, 9); box(skin[Math.floor(rnd() * 4)], x + 1, y + 1, 6, 5); box(hat[Math.floor(rnd() * 4)], x + 1, y, 6, 2); box('#2a1a20', x + 2, y + 3, 1, 1); box('#2a1a20', x + 5, y + 3, 1, 1); if (rnd() > .7) box('#f0b48a', x + 8, y - 2, 2, 8); }
		for (x = 0; x < 256; x += 8) { if (x > 104 && x < 148) continue; box('#4a2f22', x, 96, 4, 12); box('#9a6a3c', x + 1, 97, 2, 10); } [99, 104].forEach(function (b) { box('#4a2f22', 0, b, 106, 3); box('#b98449', 0, b, 106, 1); box('#4a2f22', 150, b, 106, 3); box('#b98449', 150, b, 106, 1); });
		ring(d, { mat: ['#e6cf9c', '#dfc690', '#c9ac72'], edge: '#4a2f22', ropes: [['#b5322f', '#5a1a1c'], ['#f2e6c8', '#8c7a58'], ['#2f5fb0', '#1a3260']], post: ['#3a2218', '#8a5a32', '#c48d52'], pad: ['#f5c542', '#f5c542'], apron: ['#7a4c2a', '#855531', '#e0b070', '#4a2f22'], step: 24, skirt: function (x) { box('#4a2f22', x + 20, 159, 1, 17); box('#c48d52', x + 21, 159, 1, 17); box('#4a2f22', x + 17, 162, 1, 1); } });
	}

	/* Console portatile: la palestra, con pochi colori chiari. */
	function tascabile(cv) {
		var d = pen(cv, 5), box = d.box, rnd = d.rnd, x, y, i;
		box('#fff8e6', 0, 0, 256, 60); for (x = 0; x < 256; x += 32) { box('#f7e6c6', x, 0, 16, 60); }
		box('#5b4778', 0, 0, 256, 2); box('#a8d8cf', 0, 2, 256, 8); box('#7dbdb6', 0, 9, 256, 2); for (x = 4; x < 256; x += 16) box('#fff8e6', x, 5, 6, 2);
		[22, 78, 146, 202].forEach(function (a) { box('#5b4778', a - 1, 16, 34, 24); box('#9fdcf0', a, 17, 32, 22); box('#d6f3fa', a, 17, 32, 7); for (i = 0; i < 9; i++) box('#ffffff', a + 20 - i, 20 + i, 4, 1); box('#5b4778', a + 15, 17, 2, 22); box('#5b4778', a, 27, 32, 1); box('#ffffff', a - 2, 40, 36, 2); box('#5b4778', a - 2, 42, 36, 1); });
		// Festoni
		for (x = 0; x < 256; x += 10) { var h = 11 + Math.round(Math.sin(x / 256 * Math.PI * 4) * 2 + 2), cl = ['#ff7d6b', '#ffd25e', '#6fc3b8', '#b48be0'][x / 10 % 4]; for (i = 0; i < 6; i++) box(cl, x + i * .8, h + i, 9 - i * 1.6, 1); }
		// Gradinate
		box('#7dbdb6', 0, 52, 256, 50);
		for (var r = 0; r < 4; r++) {
			y = 50 + r * 13; box('#5b4778', 0, y + 12, 256, 1); box(r % 2 ? '#7dbdb6' : '#92cdc5', 0, y + 2, 256, 10); box('#c4ebe4', 0, y + 2, 256, 1);
			for (x = 2 + r % 2 * 7; x < 256; x += 14) { var sk = ['#ffd9b8', '#e8ab7c', '#a9704e'][Math.floor(rnd() * 3)], sh = ['#ff7d6b', '#ffd25e', '#b48be0', '#ffffff', '#5f8fe0'][Math.floor(rnd() * 5)], hr = ['#5b4778', '#8a5a3c', '#f2c14e'][Math.floor(rnd() * 3)], up = rnd() > .7 ? 2 : 0; box('#5b4778', x, y - 1 - up, 10, 11); box('#5b4778', x - 1, y + 5 - up, 12, 7 + up); box(sh, x, y + 6 - up, 10, 6 + up); box(sk, x + 1, y + 1 - up, 8, 5); box(hr, x + 1, y - up, 8, 2); box('#5b4778', x + 2, y + 3 - up, 1, 2); box('#5b4778', x + 7, y + 3 - up, 1, 2); if (up) { box(sk, x - 2, y - 1, 2, 5); box(sk, x + 10, y - 1, 2, 5); } }
		}
		box('rgba(196,235,228,.42)', 0, 48, 256, 54);
		for (y = 102; y < 176; y++) box(y % 8 < 7 ? '#f6c98a' : '#e5b070', 0, y, 256, 1); for (x = 0; x < 256; x += 22) for (y = 102; y < 176; y += 8) box('#e5b070', x + (y / 8 | 0) % 2 * 11, y, 1, 7); box('#5b4778', 0, 101, 256, 2);
		ring(d, { mat: ['#ffffff', '#fdf7ff', '#eadff5'], edge: '#5b4778', ropes: [['#ff7d6b', '#5b4778'], ['#ffd25e', '#5b4778'], ['#6fc3b8', '#5b4778']], post: ['#5b4778', '#d9c8ec', '#ffffff'], pad: ['#ff7d6b', '#5f8fe0'], apron: ['#6fc3b8', '#6fc3b8', '#5b4778', '#c4ebe4'], step: 20, skirt: function (x) { box('#ffffff', x + 2, 164, 6, 6); box('#6fc3b8', x + 2, 164, 1, 1); box('#6fc3b8', x + 7, 164, 1, 1); box('#6fc3b8', x + 2, 169, 1, 1); box('#6fc3b8', x + 7, 169, 1, 1); } });
	}

	/* Molo al tramonto, disegnato a pixel: il fondale della Sala giochi. */
	function pier(cv) {
		var w = 256, h = 176, c = cv.getContext('2d'), x, y, s = 11; cv.width = w; cv.height = h;
		function rnd() { s = s * 16807 % 2147483647; return s / 2147483647; }
		function box(f, a, b, l, m) { c.fillStyle = f; c.fillRect(Math.round(a), Math.round(b), Math.round(l), Math.round(m)); }
		var sky = ['#3a1450', '#6d1c5c', '#a82a56', '#dd4a3c', '#f5862c', '#ffc447', '#ffe98a'];
		for (y = 0; y < 92; y++) for (x = 0; x < w; x += 2) { var v = y / 92 * 6, b = Math.floor(v), t = [.2, .7, .9, .45][(x / 2 % 2) + (y % 2) * 2]; box(sky[Math.min(6, b + (v - b > t ? 1 : 0))], x, y, 2, 1); }
		for (y = -22; y <= 22; y++) { var l = Math.sqrt(484 - y * y); if (y < 4 || y % 4 > 1) box(y < -6 ? '#fff6c8' : '#ffe98a', 176 - l, 68 + y, l * 2, 1); }
		[[20, 30, 34], [44, 24, 20], [96, 34, 26], [214, 27, 34]].forEach(function (o) { for (var i = 0; i < 5; i++) box(i < 2 ? '#ffb05a' : '#c8405a', o[0] - o[2] / 2 + i * 3 + rnd() * 4, o[1] + i * 2, o[2] - i * 5, 2); });
		// Città e gru controluce
		for (x = 0; x < w; ) { var bw = 9 + rnd() * 15, bh = 9 + rnd() * 25; box('#7c2450', x, 92 - bh, bw, bh); if (rnd() > .5) box('#7c2450', x + bw / 2, 88 - bh, 1, 5); for (var i = 0; i < 5; i++) if (rnd() > .45) box('#ffc447', x + 2 + rnd() * (bw - 4), 94 - bh + rnd() * (bh - 4), 1, 2); x += bw; }
		box('#4a1440', 24, 26, 4, 68); box('#4a1440', 4, 30, 68, 3); box('#4a1440', 24, 18, 4, 12); for (i = 0; i < 9; i++) box('#4a1440', 28 + i * 4, 21 + i, 4, 1); for (i = 0; i < 6; i++) box('#4a1440', 23 - i * 3, 21 + i * 1.5, 3, 1); box('#4a1440', 58, 33, 1, 20); box('#4a1440', 53, 52, 11, 7); for (y = 34; y < 90; y += 6) for (i = 0; i < 6; i++) box('#7c2450', 24 + (y / 6 % 2 ? i * .7 : 3 - i * .7), y + i, 1, 1);
		// Mare
		for (y = 92; y < 112; y++) for (x = 0; x < w; x += 2) { var d = Math.abs(x - 176), r = rnd(); box(d < 30 - (y - 92) * .4 && r > .4 ? (r > .75 ? '#fff6c8' : '#ffc447') : r > .84 ? '#dd4a3c' : (x / 2 + y) % 2 ? '#5a1a52' : '#4a1648', x, y, 2, 1); }
		// Pubblico di spalle alle transenne
		for (x = -3; x < w; x += 9) { var k = 99 + rnd() * 5, cl = ['#26104a', '#3b1450', '#1d0f3c'][Math.floor(rnd() * 3)]; if (x > 92 && x < 158) continue; box(cl, x, k + 5, 9, 20); box(cl, x + 2, k, 5, 6); if (rnd() > .62) { box(cl, x + 7, k - 6, 2, 12); } box('#f5862c', x + 6, k, 1, 5); }
		box('#d9d4e8', 0, 113, w, 2); box('#8f86ac', 0, 119, w, 1); for (x = 4; x < w; x += 14) box('#8f86ac', x, 113, 2, 11);
		// Assito in prospettiva
		for (y = 122; y < 176; y++) { var n = (y - 122) / 54; box(y % 9 === 2 ? '#5f2a2c' : n < .2 ? '#8c4434' : n < .6 ? '#a85a3a' : '#bb6a42', 0, y, w, 1); }
		c.strokeStyle = '#5f2a2c'; for (i = -14; i <= 14; i++) { for (y = 122; y < 176; y++) box('#6e3230', 128 + i * (9 + (y - 122) * .42), y, 1, 1); }
		for (i = 0; i < 120; i++) box(rnd() > .5 ? '#d08850' : '#7c3a32', rnd() * w, 124 + rnd() * 52, 3 + rnd() * 7, 1);
		box('#3a1420', 0, 122, w, 2);
		[[6, 96], [238, 96]].forEach(function (o) { box('#3a1420', o[0] - 1, o[1], 14, 44); box('#7c3a32', o[0], o[1] + 1, 12, 42); box('#bb6a42', o[0] + 1, o[1] + 1, 3, 42); box('#dfff00', o[0], o[1] + 10, 12, 4); box('#dfff00', o[0], o[1] + 30, 12, 4); box('#e8c9a0', o[0] - 1, o[1] - 2, 14, 4); });
	}

	var SCENE = { diretta: diretta, gdr: gdr, tascabile: tascabile, cabinato: pier }, done = {}, watch = false;
	window.ZWFStili = {
		icon: function () { return ''; },
		img: function (k, src) { // Stesso file, nella cartella dello stile.
			if (p === 'pupazzi' || !EXT[p]) return src;
			var i = src.lastIndexOf('/');
			return src.slice(0, i) + '/' + p + src.slice(i).replace(/png$/, EXT[p]);
		},
		stage: function () { return { w: 48, pos: g === 'cabinato' ? [[128, 173], [72, 168], [184, 168], [34, 156], [222, 156]] : [[128, 168], [70, 164], [186, 164], [98, 140], [158, 140]] }; },
		scene: function (c) {
			if (!SCENE[g]) return false;
			if (!done[g]) SCENE[g](done[g] = document.createElement('canvas'));
			c.width = 256; c.height = 176; c.getContext('2d').drawImage(done[g], 0, 0);
			return true;
		},
		mount: function (root, render) {
			root.className = 'zwf ' + (g === 'console' ? '' : 'g16 ') + 'g-' + g + ' p-' + p;
			if (!watch) { // Immagine non ancora pronta in quello stile: resta il pupazzo originale.
				watch = true;
				root.addEventListener('error', function (e) { var t = e.target; if (t.tagName === 'IMG' && !t.dataset.re) { t.dataset.re = 1; t.src = t.src.replace(/\/(sfumato|arena|tascabile|trentadue|liscio)\/([^/]+)\.\w+$/, '/$2.png'); } }, true);
			}
			var bar = document.createElement('div'); bar.className = 'zwf-prova'; bar.setAttribute('role', 'group'); bar.setAttribute('aria-label', 'Prova degli stili');
			function sel(id, name, list, val) { return '<label for="' + id + '">' + name + '</label><select id="' + id + '">' + list.map(function (x) { return '<option value="' + x[0] + '"' + (x[0] === val ? ' selected' : '') + '>' + x[1] + '</option>'; }).join('') + '</select>'; }
			bar.innerHTML = '<div>' + sel('zwf-g', 'Interfaccia', G, g) + '</div><div>' + sel('zwf-p', 'Personaggi', P, p) + '</div>';
			bar.onchange = function (e) {
				e.stopPropagation(); var id = e.target.id;
				if (id === 'zwf-g') g = e.target.value; else p = e.target.value;
				mem('grafica', g); mem('personaggi', p); var y = window.scrollY; render(); window.scrollTo(0, y); var f = document.getElementById(id); if (f) f.focus({ preventScroll: true });
			};
			root.insertBefore(bar, root.firstChild);
		}
	};
})();
