/* Prova degli stili: cambia grafica e personaggi senza toccare il gioco. Si accende con l'opzione "stili". */
(function () {
	'use strict';
	var URL0 = window.ZWFStiliURL;
	var G = [['console', 'Console 16 bit', 'pupazzi'], ['cabinato', 'Sala giochi', 'picchiaduro'], ['album', 'Album di figurine', 'figurina'], ['negozio', 'Negozio di giocattoli', 'vinile']];
	var P = [['pupazzi', 'Pupazzi a 16 bit'], ['picchiaduro', 'Picchiaduro'], ['figurina', 'Figurina a fumetto'], ['vinile', 'Vinile 3D']];
	function has(l, v) { return l.some(function (x) { return x[0] === v; }); }
	function mem(k, v) { try { if (v === undefined) return localStorage.getItem('zwf-' + k); localStorage.setItem('zwf-' + k, v); } catch (e) { /* */ } }
	var q = new URLSearchParams(location.search), g = q.get('grafica') || mem('grafica'), p = q.get('personaggi') || (q.get('grafica') ? '' : mem('personaggi'));
	if (!has(G, g)) g = 'console';
	if (!has(P, p)) p = G.filter(function (x) { return x[0] === g; })[0][2];
	var W = { pupazzi: 48, picchiaduro: 74, figurina: 78, vinile: 62 };

	/* Icone piene per le grafiche non a pixel. */
	var F = ' fill-rule="evenodd"', I = {
		coin: '<circle cx="12" cy="12" r="11" fill="#26145c"/><circle cx="12" cy="12" r="9" fill="#ffc400"/><path fill="#26145c" d="M15.5 9.6 14 8.1a5 5 0 1 0 0 7.8l1.5-1.5-1.6-1.5a2.6 2.6 0 1 1 0-1.8z"/>',
		pack: '<path' + F + ' d="M4 2h16v3l-1 1.5L20 8v14H4V8l1-1.5L4 5zm4 7v2.4h4.4L8 17v2h8v-2.4h-4.4L16 11V9z"/>',
		star: '<path d="m12 1.8 3.1 6.6 7.2.9-5.3 5 1.4 7.1L12 17.8l-6.4 3.6L7 14.3l-5.3-5 7.2-.9z"/>',
		belt: '<path' + F + ' d="M1 8.5 6 7.6C7.3 5.5 9.5 4 12 4s4.700 1.500 6 3.600l5 .900v7l-5 .900c-1.300 2.100-3.500 3.600-6 3.600s-4.700-1.500-6-3.600l-5-.900zM12 7l-1.500 3.300-3.500.400 2.600 2.400-.700 3.600L12 14.900l3.100 1.800-.700-3.600 2.600-2.400-3.500-.400z"/>',
		ring: '<path' + F + ' d="M2 3h3v3h14V3h3v14h1v4H1v-4h1zm3 5.200v1.800h14V8.200zm0 4v1.800h14v-1.800z"/>',
		team: '<circle cx="8" cy="7" r="4"/><circle cx="17" cy="8.500" r="3.200"/><path d="M1 21c0-5 3-8 7-8s7 3 7 8zm16 0c0-3-.800-5.500-2.400-7.300.800-.300 1.600-.500 2.400-.500 3.400 0 6 2.800 6 7.800z"/>',
		vs: '<path d="M.500 5h4l2 8.500L8.500 5h4L8.800 19H4.200zM21 9.200c-1.200-.800-2.400-1.200-3.500-1.200-.800 0-1.200.300-1.200.800 0 1.500 6.700.800 6.700 5.700 0 2.900-2.300 4.700-5.700 4.700-2 0-3.800-.600-5.100-1.600l1.500-2.900c1.200.800 2.500 1.300 3.700 1.300.900 0 1.400-.300 1.400-.900 0-1.600-6.600-.900-6.600-5.700 0-2.700 2.200-4.500 5.400-4.500 1.700 0 3.400.500 4.700 1.300z"/>',
		album: '<path' + F + ' d="M3 2h17a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H3zm4 3.500v6h4v-6zm6 0v6h5v-6zm-6 8v5h4v-5zm6 0v5h5v-5z"/>',
		joy: '<circle cx="12" cy="5.500" r="4"/><path d="M10.700 9h2.600v5h7.200L22 21H2l1.500-7h7.200z"/>',
		book: '<path' + F + ' d="M12 5C9.500 3.300 6 2.700 1.500 3v16c4.500-.300 8 .300 10.500 2 2.500-1.700 6-2.300 10.500-2V3C18 2.700 14.500 3.300 12 5zm-1.200 1.800v11C9 17 6.700 16.600 4 16.600v-11c2.800 0 5 .400 6.800 1.200z"/>',
		lock: '<path' + F + ' d="M6.500 10V7.500a5.500 5.500 0 0 1 11 0V10H20v12H4V10zm3 0h5V7.500a2.500 2.500 0 0 0-5 0z"/>',
		on: '<path d="M1 8.500h4.500L12 3v18l-6.500-5.500H1z"/><path fill="none" stroke="currentColor" stroke-width="2.400" stroke-linecap="round" d="M15.500 8.500a5 5 0 0 1 0 7M18.700 5.500a9.300 9.300 0 0 1 0 13"/>',
		off: '<path d="M1 8.500h4.500L12 3v18l-6.500-5.500H1z"/><path fill="none" stroke="currentColor" stroke-width="2.600" stroke-linecap="round" d="m16 9 6 6m0-6-6 6"/>'
	};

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

	window.ZWFStili = {
		icon: function (n, s) { s = (s || 16) * 1.15; return g === 'album' || g === 'negozio' ? '<svg class="zwf-ico" viewBox="0 0 24 24" width="' + s + '" height="' + s + '" fill="currentColor" aria-hidden="true">' + I[n] + '</svg>' : ''; },
		img: function (k, src, bust) { return p === 'pupazzi' ? src : URL0 + 'img/' + p + '/' + k.replace(/ /g, '-') + (p === 'picchiaduro' ? (bust ? '-v.png' : '.png') : '.webp'); },
		stage: function () {
			var half = p === 'figurina', w = W[p], S = {
				console: [[128, 168], [70, 164], [186, 164], [98, 140], [158, 140]], cabinato: [[128, 173], [66, 168], [190, 168], [30, 156], [226, 156]],
				album: [[128, 166], [76, 166], [180, 166], [30, 166], [226, 166]], negozio: [[128, 121], [72, 120], [184, 120], [99, 100], [157, 100]]
			}[g].map(function (a) { return a.slice(); });
			if (g === 'album') { w = half ? 78 : p === 'picchiaduro' ? 82 : 60; S = half ? [[128, 176], [62, 176], [194, 176], [95, 142], [161, 142]] : S; }
			else if (half) { w = 70; S = [[128, 172], [66, 172], [190, 172], [97, 146], [159, 146]]; if (g === 'negozio') { w = 62; S = [[128, 123], [70, 122], [186, 122], [98, 104], [158, 104]]; } }
			else if (g === 'console' && w > 48) S = [[128, 172], [64, 168], [192, 168], [95, 146], [161, 146]];
			if (g === 'negozio' && !half) w = p === 'pupazzi' ? 46 : p === 'vinile' ? 54 : 60;
			return { w: w, pos: S };
		},
		scene: function (c) { if (g === 'console') return false; if (g === 'cabinato') pier(c); else c.hidden = true; return true; },
		mount: function (root, render) {
			root.className = 'zwf g-' + g + ' p-' + p;
			var bar = document.createElement('div'); bar.className = 'zwf-prova'; bar.setAttribute('role', 'group'); bar.setAttribute('aria-label', 'Prova degli stili');
			function sel(id, name, list, val) { return '<label for="' + id + '">' + name + '</label><select id="' + id + '">' + list.map(function (x) { return '<option value="' + x[0] + '"' + (x[0] === val ? ' selected' : '') + '>' + x[1] + '</option>'; }).join('') + '</select>'; }
			bar.innerHTML = '<div>' + sel('zwf-g', 'Grafica', G, g) + '</div><div>' + sel('zwf-p', 'Personaggi', P, p) + '</div>';
			bar.onchange = function (e) {
				e.stopPropagation(); var id = e.target.id;
				if (id === 'zwf-g') { g = e.target.value; p = G.filter(function (x) { return x[0] === g; })[0][2]; } else p = e.target.value;
				mem('grafica', g); mem('personaggi', p); var y = window.scrollY; render(); window.scrollTo(0, y); var f = document.getElementById(id); if (f) f.focus({ preventScroll: true });
			};
			root.insertBefore(bar, root.firstChild);
		}
	};
})();
