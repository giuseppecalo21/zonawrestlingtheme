/*
 * Personaggi in tre dimensioni, dalla stessa scheda del gioco (data/characters.json).
 * Due resse: "vinile" (pupazzo lucido) e "picchiaduro" (atleta, ridotto poi a pixel).
 * Unità = pixel della tela di draw.php: x=0 al centro, y verso il basso. Il modello 3D usa le stesse misure.
 */
(function () {
  'use strict';
  const T = window.THREE;
  const SKINS = { molto_chiara: '#f8d8c0', chiara: '#f0c098', rosata: '#f0b090', abbronzata: '#d89860', olivastra: '#c88850', ambrata: '#b07040', bruna: '#8a5230', scura: '#6a3c24', molto_scura: '#4c2a1c' };
  const DIMS = { snello: [9, 6.5, 7, 4], normale: [10, 7.5, 7.5, 4], muscoloso: [12, 7.5, 8, 5], robusto: [12, 11, 10, 5], gigante: [14, 10, 10, 6], donna: [8, 5.5, 7.5, 3], donna_forte: [10, 6.5, 8, 4] };
  const sm = (a, b, v) => { const t = Math.max(0, Math.min(1, (v - a) / (b - a))); return t * t * (3 - 2 * t); };
  const line = (p, d) => { let q = p[0]; for (const k of p) { if (d <= k[0]) return k[0] === q[0] ? k[1] : q[1] + (k[1] - q[1]) * (d - q[0]) / (k[0] - q[0]); q = k; } return q[1]; };
  const rgb = h => { h = h.replace('#', ''); return [0, 2, 4].map(i => parseInt(h.substr(i, 2), 16)); };
  const mix = (a, b, t) => '#' + rgb(a).map((v, i) => Math.round(v + (rgb(b)[i] - v) * t).toString(16).padStart(2, '0')).join('');
  const lum = h => { const c = rgb(h); return (c[0] * 3 + c[1] * 6 + c[2]) / 10; };

  /* ---------- Geometrie ---------- */
  /* Solido "squadrato" con spessore variabile: capelli e barba crescono dalla testa. */
  function blob(r, n, f, seg) {
    const g = new T.BoxGeometry(2, 2, 2, seg || 64, seg || 64, seg || 64), p = g.attributes.position;
    for (let i = 0; i < p.count; i++) {
      let x = p.getX(i), y = p.getY(i), z = p.getZ(i);
      const l = Math.pow(Math.pow(Math.abs(x), n) + Math.pow(Math.abs(y), n) + Math.pow(Math.abs(z), n), 1 / n); x /= l; y /= l; z /= l;
      const t = f ? f(x, y, z) : 0, q = Array.isArray(t) ? t : [t, t, t];
      p.setXYZ(i, x * (r[0] + q[0]), y * (r[1] + q[1]), z * (r[2] + q[2]));
    }
    g.deleteAttribute('normal'); g.deleteAttribute('uv');
    return weld(g);
  }
  function weld(g) { // Unisce i vertici uguali: superficie liscia.
    const p = g.attributes.position, m = new Map(), pos = [], idx = [], src = g.index.array, map = [];
    for (let i = 0; i < p.count; i++) { const k = [p.getX(i), p.getY(i), p.getZ(i)].map(v => Math.round(v * 1e4)).join(); if (!m.has(k)) { m.set(k, pos.length / 3); pos.push(p.getX(i), p.getY(i), p.getZ(i)); } map[i] = m.get(k); }
    for (let i = 0; i < src.length; i += 3) { const a = map[src[i]], b = map[src[i + 1]], c = map[src[i + 2]]; if (a !== b && b !== c && a !== c) idx.push(a, b, c); }
    const o = new T.BufferGeometry(); o.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); o.setIndex(idx); o.computeVertexNormals(); return o;
  }
  /* Corpo per sezioni: [y, semilarghezza, semiprofondità, spostamento z, spostamento x]. y verso il basso. */
  function loft(rows, n, cx) {
    const pos = [], idx = [], S = 40, R = []; n = n || 2.4;
    for (let i = 0; i < rows.length - 1; i++) for (let k = 0; k < 6; k++) { // Curva morbida tra le sezioni.
      const a = rows[Math.max(0, i - 1)], b = rows[i], c = rows[i + 1], d = rows[Math.min(rows.length - 1, i + 2)], t = k / 6;
      R.push([0, 1, 2, 3, 4].map(j => { const A = a[j] || 0, B = b[j] || 0, C = c[j] || 0, D = d[j] || 0; return j === 0 ? B + (C - B) * t : .5 * (2 * B + (C - A) * t + (2 * A - 5 * B + 4 * C - D) * t * t + (3 * B - A - 3 * C + D) * t * t * t); }));
    }
    R.push(rows[rows.length - 1].concat(0, 0).slice(0, 5));
    R.forEach(r => { for (let s = 0; s < S; s++) { const a = s / S * Math.PI * 2, c = Math.cos(a), q = Math.sin(a), l = Math.pow(Math.pow(Math.abs(c), n) + Math.pow(Math.abs(q), n), -1 / n); pos.push((cx || 0) + (r[4] || 0) + Math.max(.05, r[1]) * c * l, -r[0], (r[3] || 0) + Math.max(.05, r[2]) * q * l); } });
    for (let i = 0; i < R.length - 1; i++) for (let s = 0; s < S; s++) { const a = i * S + s, b = i * S + (s + 1) % S, c = a + S, d = b + S; idx.push(a, b, c, b, d, c); }
    [[0, 1], [R.length - 1, 0]].forEach(([i, up]) => { const m = pos.length / 3; pos.push((cx || 0) + (R[i][4] || 0), -R[i][0], R[i][3] || 0); for (let s = 0; s < S; s++) { const a = i * S + s, b = i * S + (s + 1) % S; up ? idx.push(m, b, a) : idx.push(m, a, b); } });
    const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); g.setIndex(idx); g.computeVertexNormals(); return g;
  }
  function tube(pts, r, seg) { // Ciocca: raggio r(t) lungo la curva.
    const c = new T.CatmullRomCurve3(pts.map(p => new T.Vector3(p[0], -p[1], p[2]))), n = seg || 26, g = new T.TubeGeometry(c, n, 1, 12, false), p = g.attributes.position;
    for (let i = 0; i <= n; i++) { const q = c.getPointAt(i / n), k = r(i / n); for (let j = 0; j <= 12; j++) { const m = i * 13 + j; p.setXYZ(m, q.x + (p.getX(m) - q.x) * k, q.y + (p.getY(m) - q.y) * k, q.z + (p.getZ(m) - q.z) * k); } }
    g.deleteAttribute('uv'); g.computeVertexNormals(); return g;
  }
  const ball = (x, y, z, a, b, c) => { const g = new T.SphereGeometry(1, 32, 24); g.scale(a, b || a, c || a); g.translate(x, -y, z); g.deleteAttribute('uv'); return g; };
  function planar(g, W, H) { const p = g.attributes.position, u = []; for (let i = 0; i < p.count; i++) u.push(p.getX(i) / W + .5, 1 + p.getY(i) / H); g.setAttribute('uv', new T.Float32BufferAttribute(u, 2)); return g; }
  function paint(g, f) { const p = g.attributes.position, c = [], k = new T.Color(); for (let i = 0; i < p.count; i++) { k.set(f(p.getX(i), -p.getY(i), p.getZ(i))); c.push(k.r, k.g, k.b); } g.setAttribute('color', new T.Float32BufferAttribute(c, 3)); return g; }

  /* ---------- Pittura: tutto quello che è disegnato sulla superficie ---------- */
  function sheet(W, H, k) { const c = document.createElement('canvas'); c.width = W * k; c.height = H * k; const x = c.getContext('2d'); x.scale(k, k); x.translate(W / 2, 0); return [c, x]; }
  const poly = (x, p) => { x.beginPath(); p.forEach((q, i) => i ? x.lineTo(q[0], q[1]) : x.moveTo(q[0], q[1])); x.closePath(); };
  const both = (x, f) => { f(1); x.save(); x.scale(-1, 1); f(-1); x.restore(); };
  const ell = (x, a, b, c, d, r) => { x.beginPath(); x.ellipse(a, b, c, d, r || 0, 0, 7); };
  function star(x, cx, cy, r, k) { x.beginPath(); for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, q = i % 2 ? r * (k || .42) : r; x.lineTo(cx + Math.cos(a) * q, cy + Math.sin(a) * q); } x.closePath(); }
  function ink(x, seed, x0, y0, w, h, col, k) { // Tatuaggi: tratti tribali leggibili anche da lontano.
    let s = seed; const R = () => (s = s * 16807 % 2147483647) / 2147483647; x.save(); x.beginPath(); x.rect(x0, y0, w, h); x.clip(); if (k) { x.scale(k, k); x0 /= k; y0 /= k; w /= k; h /= k; } x.globalAlpha = .62; x.strokeStyle = x.fillStyle = col; x.lineWidth = .55; x.lineCap = 'round';
    for (let i = 0; i < w * h / 2.6; i++) { const a = x0 + R() * w, b = y0 + R() * h, q = R(); x.beginPath(); if (q < .3) x.ellipse(a, b, .5 + R() * .7, .4 + R() * .5, R() * 3, 0, 7), x.fill(); else { x.moveTo(a, b); x.quadraticCurveTo(a + R() * 3 - 1.5, b + R() * 3 - 1.5, a + R() * 4 - 2, b + R() * 4 - 2); x.stroke(); } } x.restore();
  }
  function symbol(x, t, cy, k, col) {
    x.save(); x.translate(0, cy); x.scale(k, k); x.fillStyle = x.strokeStyle = col; x.lineWidth = .9; x.lineJoin = x.lineCap = 'round';
    const P = { fulmine: [[1.6, -3], [-2, .6], [0, .6], [-1.4, 3.4], [2.4, -.6], [.4, -.6]], triangolo: 0, corona: [[-3.4, 2], [-3.4, -2], [-1.5, 0], [0, -2.6], [1.5, 0], [3.4, -2], [3.4, 2]], fiamma: [[0, -3.4], [2.6, .4], [1.6, 3], [-1.6, 3], [-2.6, .4], [-1, .2]], corvo: [[-4, -2], [-1.4, -.6], [0, -2], [1.4, -.6], [4, -2], [2.4, 1.2], [.8, 1], [0, 3], [-.8, 1], [-2.4, 1.2]] };
    if (P[t]) { poly(x, P[t]); x.fill(); } else if (t === 'stella') { star(x, 0, 0, 3.6); x.fill(); } else if (t === 'cuore') { x.beginPath(); x.moveTo(0, 3); x.bezierCurveTo(-6, -1, -2.6, -4.6, 0, -1.6); x.bezierCurveTo(2.6, -4.6, 6, -1, 0, 3); x.fill(); }
    else if (t === 'croce') { x.fillRect(-.9, -3, 1.8, 6); x.fillRect(-3, -.9, 6, 1.8); } else if (t === 'x') { x.lineWidth = 1.5; x.beginPath(); x.moveTo(-2.4, -2.4); x.lineTo(2.4, 2.4); x.moveTo(2.4, -2.4); x.lineTo(-2.4, 2.4); x.stroke(); }
    else if (t === 'triangolo') { poly(x, [[0, -3], [3.2, 2.6], [-3.2, 2.6]]); x.stroke(); } else if (t === 'righe') { [-2.4, 0, 2.4].forEach(y => x.fillRect(-3.4, y - .5, 6.8, 1)); }
    else if (t === 'teschio') { ell(x, 0, -.8, 3, 2.6); x.fill(); x.fillRect(-1.7, 1, 3.4, 1.9); x.globalCompositeOperation = 'destination-out'; x.globalCompositeOperation = 'source-over'; x.fillStyle = '#111'; ell(x, -1.2, -.6, .8, .9); x.fill(); ell(x, 1.2, -.6, .8, .9); x.fill(); }
    x.restore();
  }

  /* Viso in coordinate della tela a pixel (testa 30×25, centro 0,20). simple = tratti essenziali per gli sprite piccoli. */
  function face(x, r, c, mode) { // mode: '' pupazzo, 'pixel' sprite, 'base' solo maschera e pittura
    const pix = mode === 'pixel', fem = c.fem, M = r.maschera, full = M && M.tipo !== 'mezza', P = r.pittura, dark = '#140e1a';
    x.fillStyle = c.skin; x.fillRect(-24, 0, 48, 40);
    if (!full && mode !== 'base') { x.fillStyle = mix(c.skin, '#e0503c', .22); both(x, () => { ell(x, 9.6, 26, 2.6, 1.7); x.globalAlpha = .55; x.fill(); x.globalAlpha = 1; }); }
    if (P) {
      const p = P.colore || '#101014', q = P.colore2 || '#c01820'; x.fillStyle = p;
      if (P.tipo === 'occhi') { poly(x, [[-15, 18.5], [-5, 17], [0, 20], [5, 17], [15, 18.5], [15, 24], [6, 27], [0, 23.5], [-6, 27], [-15, 24]]); x.fill(); }
      if (P.tipo === 'lacrime') both(x, () => { poly(x, [[4.5, 24], [6.2, 24], [5.6, 30.5]]); x.fill(); poly(x, [[7.6, 24], [9, 23.6], [8.6, 29]]); x.fill(); });
      if (P.tipo === 'meta') x.fillRect(0, 0, 24, 40);
      if (P.tipo === 'bianca') { x.fillStyle = '#f2f0ee'; x.fillRect(-24, 0, 48, 40); x.fillStyle = p; both(x, () => { poly(x, [[6.5, 15], [10.6, 18], [12, 22], [10, 25.5], [7.4, 29.5], [5.8, 26], [2.6, 24.6], [2, 21], [3.6, 17.6]]); x.fill(); }); }
      if (P.tipo === 'demone') { x.fillStyle = q; x.fillRect(-24, 0, 48, 19); x.fillStyle = p; x.fillRect(-24, 17, 48, 8); x.fillRect(-13, 26, 26, 6); }
      if (P.tipo === 'guerra') both(x, () => { x.fillRect(7.5, 25.6, 6.5, 1.3); x.fillRect(7, 27.8, 6, 1.3); });
      if (P.tipo === 'stella') { star(x, 6.5, 20.5, 7.4); x.fill(); }
    }
    if (M) {
      const a = M.colore, b = M.colore2 || '#f0f0f0', d = M.colore3 || b; x.fillStyle = a;
      if (full) x.fillRect(-24, 0, 48, 40); else { poly(x, [[-16, 17], [0, 18.4], [16, 17], [16, 23], [8, 26.6], [3, 24.6], [0, 23], [-3, 24.6], [-8, 26.6], [-16, 23]]); x.fill(); }
      x.fillStyle = b;
      const D = {
        fiamme: () => both(x, () => { x.beginPath(); x.moveTo(1.6, 17); x.bezierCurveTo(1, 12, 4, 10, 6, 7.6); x.bezierCurveTo(6, 11, 9, 10.6, 11.6, 9); x.bezierCurveTo(11, 12.6, 14, 13, 16, 13); x.lineTo(16, 17.4); x.bezierCurveTo(11, 15, 7, 15, 1.6, 17); x.fill(); x.beginPath(); x.moveTo(16, 25); x.bezierCurveTo(11, 26, 9, 28, 6.4, 32); x.lineTo(11, 33); x.lineTo(16, 29); x.fill(); }),
        croce: () => { x.fillRect(-1.4, 8, 2.8, 10); x.fillRect(-5, 11, 10, 2.8); },
        ali: () => both(x, () => { x.beginPath(); x.moveTo(0, 19.5); x.bezierCurveTo(2, 14, 7, 13, 10, 8.6); x.bezierCurveTo(11, 11, 14, 12, 16, 11.6); x.lineTo(15, 15.6); x.bezierCurveTo(9, 14.6, 4, 16, 1.4, 20.6); x.fill(); poly(x, [[16, 25.5], [9.6, 27.4], [13, 30]]); x.fill(); }),
        teschio: () => { both(x, () => { ell(x, 7, 13.5, 5.6, 1.6, -.2); x.fill(); }); for (let i = -4; i <= 4; i++) x.fillRect(i * 2 - .7, 27.4, 1.4, 3.4); },
        strisce: () => { x.fillRect(-1.4, 0, 2.8, 17); both(x, () => { poly(x, [[5, 0], [7.6, 0], [8.4, 16], [6, 16.6]]); x.fill(); poly(x, [[11, 0], [13.6, 0], [14, 15.6], [11.8, 16]]); x.fill(); }); },
        stella: () => { star(x, 0, 12.4, 6.6); x.fill(); },
        ragnatela: () => { x.strokeStyle = b; x.lineWidth = .7; for (let i = 0; i < 9; i++) { x.beginPath(); x.moveTo(0, 20); x.lineTo(Math.cos(Math.PI + i * Math.PI / 8) * 20, 20 + Math.sin(Math.PI + i * Math.PI / 8) * 20); x.stroke(); } [5, 9, 13].forEach(k => { ell(x, 0, 20, k, k * .9); x.stroke(); }); },
        denti: () => { x.fillRect(-9, 26.4, 18, 4.6); x.fillStyle = a; for (let i = -4; i <= 4; i++) x.fillRect(i * 2 - .22, 26.8, .44, 3.8); x.fillRect(-9, 28.5, 18, .5); }
      };
      if (D[M.disegno]) D[M.disegno]();
      x.fillStyle = d; both(x, () => { poly(x, [[2.2, 23.8], [2.6, 20.4], [5.6, 17.6], [11, 16.8], [13.2, 18.4], [12, 22.4], [9, 25.4], [5, 26]]); x.lineJoin = 'round'; x.fill(); });
      if (M.tipo === 'intera' || !M.tipo) { x.fillStyle = c.skin; ell(x, 0, 29, 5.4, 2.5); x.fill(); }
    }
    if (mode === 'base') return;
    const O = r.occhi || {}, white = O.bianchi, mk = O.trucco;
    if (mk && !full) { x.fillStyle = mk; both(x, () => { ell(x, 7, 20.6, 4.9, 3.5, -.12); x.fill(); }); }
    const ey = 22.2;
    if (pix) { // Occhi da atleta: bianco, iride, palpebra pesante.
      both(x, () => { x.fillStyle = white ? '#ffffff' : '#f4f0ea'; ell(x, 6.4, ey, 3.5, 1.9); x.fill(); if (!white) { x.fillStyle = dark; ell(x, 5.8, ey, 1.7, 1.9); x.fill(); } x.fillStyle = dark; x.fillRect(2.6, ey - 2.5, 7.6, 1.2); });
    } else both(x, side => {
      x.fillStyle = white ? '#fbfbff' : dark; ell(x, 6.5, ey, 2.75, 3.15); x.fill();
      if (!white) { x.fillStyle = '#fff'; ell(x, side > 0 ? 5.5 : 7.5, ey - 1.15, .85, .95); x.fill(); x.fillStyle = 'rgba(150,140,200,.65)'; ell(x, side > 0 ? 7.4 : 5.6, ey + 1.6, .8, .6); x.fill(); }
      if ((O.ciglia === undefined ? fem : O.ciglia) && !full) { x.strokeStyle = dark; x.lineCap = 'round'; x.lineWidth = .7; x.beginPath(); x.moveTo(8.3, ey - 2.3); x.quadraticCurveTo(10, ey - 2.9, 10.7, ey - 3.9); x.moveTo(8.9, ey - 1.2); x.quadraticCurveTo(10.6, ey - 1.5, 11.4, ey - 2.2); x.stroke(); }
    });
    const bw = O.sopracciglia || (fem ? 'sottili' : 'normali');
    if (!full && bw !== 'nessuna' && !(P && /bianca|demone/.test(P.tipo))) {
      x.strokeStyle = c.brow; x.lineCap = 'round'; x.lineWidth = { folte: 1.9, sottili: .8 }[bw] || 1.35; if (pix) x.lineWidth *= 1.25;
      const k = bw === 'arrabbiate' ? 1.5 : 0;
      both(x, s => { const u = bw === 'alzata' && s > 0 ? 1.7 : 0; x.beginPath(); x.moveTo(3.6, 17.6 + k - u); x.quadraticCurveTo(7, 15.7 - u + k * .3, 10.2, 16.9 - u - k * .5); x.stroke(); });
    }
    if (!full) { x.strokeStyle = mix(c.skin, '#5a1830', .34); x.lineWidth = pix ? 1 : .6; x.lineCap = 'round'; x.beginPath(); x.moveTo(-1.5, 25.5); x.quadraticCurveTo(0, 26.5, 1.5, 25.5); x.stroke(); }
    const B = r.barba;
    if (B && !full && B.stile === 'ombra') { x.save(); x.globalAlpha = .34; x.fillStyle = c.beard; poly(x, [[-16, 21], [-12.4, 23], [-9.4, 26.6], [-4, 26.4], [4, 26.4], [9.4, 26.6], [12.4, 23], [16, 21], [16, 40], [-16, 40]]); x.fill(); x.restore(); }
    if (!M || M.tipo !== 'chiusa') {
      const lip = r.rossetto || (fem ? mix(c.skin, '#c8283c', .55) : mix(c.skin, '#3a0c1a', .72)), m = r.bocca || 'seria', my = 28.3; x.fillStyle = x.strokeStyle = lip; x.lineWidth = .8; x.lineCap = 'round'; x.beginPath();
      if (m === 'seria' || m === 'nessuna') { if (m === 'seria') { x.moveTo(-2, my); x.quadraticCurveTo(0, my - .25, 2, my); x.stroke(); if (fem) { ell(x, 0, my + .6, 1.3, .6); x.fill(); } } }
      else if (m === 'sorriso') { x.moveTo(-3.7, my - .8); x.quadraticCurveTo(0, my + 4, 3.7, my - .8); x.closePath(); x.fillStyle = '#fff'; x.fill(); x.stroke(); }
      else if (m === 'ghigno') { x.moveTo(-2.4, my + .2); x.quadraticCurveTo(1, my + .7, 3.6, my - 1.3); x.stroke(); }
      else if (m === 'urlo') { ell(x, 0, my + .5, 3.3, 2.3); x.fillStyle = '#4a1020'; x.fill(); x.fillStyle = '#fff'; x.fillRect(-2.3, my - 1.4, 4.6, 1); }
      else if (m === 'rossetto') { x.moveTo(-3, my); x.quadraticCurveTo(-1.2, my - 1.5, 0, my - .8); x.quadraticCurveTo(1.2, my - 1.5, 3, my); x.quadraticCurveTo(0, my + 2.6, -3, my); x.fill(); }
      else if (m === 'lingua') { x.fillStyle = '#4a1020'; x.moveTo(-3.2, my - .6); x.quadraticCurveTo(0, my + 2, 3.2, my - .6); x.closePath(); x.fill(); x.fillStyle = '#ea6684'; ell(x, .2, my + 1.5, 1.4, 1.7); x.fill(); }
    }
    if ((r.tatuaggi || []).includes('viso')) { x.fillStyle = '#22283f'; x.fillRect(11, 24.6, 1.6, .8); x.fillRect(11, 26, .9, .8); }
  }

  /* Corpo: vestiti, tatuaggi e muscoli sulla tela L (misure della ressa). */
  function clothes(x, r, c, L, only) { // only 'braccia' = niente vestiti del busto
    const fem = c.fem, S = r.sopra || {}, top = S.tipo || (fem ? 'top' : 'nudo'), a = S.colore || '#202028', b = S.colore2, D = r.sotto || {}, tat = r.tatuaggi || [], u = L.u;
    x.fillStyle = c.skin; x.fillRect(-60, 0, 120, 200);
    const t = y => L.yS + (L.yW - L.yS) * y, sh = L.sh; // t(0)=spalle, t(1)=vita
    const sd = mix(c.skin, '#4a1838', .3);
    x.strokeStyle = sd; x.lineCap = 'round'; x.lineWidth = .7 * u; x.beginPath();
    if (!fem) { both(x, () => { x.beginPath(); x.moveTo(.4, t(.44)); x.quadraticCurveTo(sh * .5, t(.52), sh * .78, t(.34)); x.stroke(); }); x.beginPath(); x.moveTo(0, t(.2)); x.lineTo(0, t(.44)); if (!/robusto|gigante/.test(r.corpo)) { x.moveTo(0, t(.56)); x.lineTo(0, t(.95)); [.64, .8].forEach(k => { x.moveTo(-sh * .28, t(k)); x.quadraticCurveTo(0, t(k + .03), sh * .28, t(k)); }); } x.stroke(); }
    else { x.beginPath(); x.moveTo(0, t(.86)); x.lineTo(0, t(.9)); x.stroke(); }
    const ic = r.colore_tatuaggi || (lum(c.skin) < 90 ? '#120c14' : '#22283f'), h = t(1) - t(0);
    if (tat.includes('petto')) ink(x, 11, -sh, t(.02), sh * 2, h * .5, ic, L.tk);
    if (tat.includes('petto_sx')) ink(x, 12, -sh, t(0), sh, h * .6, ic, L.tk);
    if (tat.includes('petto_dx')) ink(x, 13, 0, t(0), sh, h * .6, ic, L.tk);
    if (tat.includes('collo')) ink(x, 14, -5 * u, t(-.2), 10 * u, h * .24, ic, L.tk);
    const a0 = L.ax - L.ar * .9, aw = L.ar * 1.8;
    if (tat.includes('braccio_sx')) ink(x, 15, -a0 - aw, L.yS, aw, L.yH - L.yS, ic, L.tk);
    if (tat.includes('braccio_dx')) ink(x, 16, a0, L.yS, aw, L.yH - L.yS, ic, L.tk);
    // Sopra
    if (only !== 'braccia') {
    x.fillStyle = a; const edge = p => { if (!b) return; x.strokeStyle = b; x.lineWidth = .9 * u; x.beginPath(); p.forEach((q, i) => i ? x.lineTo(q[0], q[1]) : x.moveTo(q[0], q[1])); x.stroke(); };
    const V = { canotta: [[-sh * .62, -.3], [-sh * .36, -.3], [-sh * .2, .26], [sh * .2, .26], [sh * .36, -.3], [sh * .62, -.3], [sh * .8, .34], [sh + 3, .5], [sh + 3, 1.4], [-sh - 3, 1.4], [-sh - 3, .5], [-sh * .8, .34]], singlet: [[-sh * .56, -.3], [-sh * .36, -.3], [-sh * .3, .36], [0, .56], [sh * .3, .36], [sh * .36, -.3], [sh * .56, -.3], [sh * .7, .44], [sh + 3, .7], [sh + 3, 1.4], [-sh - 3, 1.4], [-sh - 3, .7], [-sh * .7, .44]], monospalla: [[-sh * .7, -.3], [-sh * .3, -.3], [sh * .6, .62], [sh + 3, .66], [sh + 3, 1.4], [-sh - 3, 1.4], [-sh - 3, .5], [-sh * .8, .3]], top: [[-sh * .66, -.3], [-sh * .46, -.3], [-sh * .36, .2], [0, .27], [sh * .36, .2], [sh * .46, -.3], [sh * .66, -.3], [sh * .84, .24], [sh + 3, .3], [sh + 3, .58], [-sh - 3, .58], [-sh - 3, .3], [-sh * .84, .24]], corsetto: [[-sh - 3, .24], [-sh * .4, .18], [0, .3], [sh * .4, .18], [sh + 3, .24], [sh + 3, 1.4], [-sh - 3, 1.4]] };
    V.body = V.canotta; V.top_maniche = V.top;
    if (V[top]) { const p = V[top].map(q => [q[0], t(q[1])]); poly(x, p); x.fill(); if (b) { x.strokeStyle = b; x.lineWidth = .9 * u; x.lineJoin = 'round'; x.save(); x.clip(); x.lineWidth = 1.7 * u; x.stroke(); x.restore(); } }
    if (top === 'maglietta' || top === 'giacca_chiusa') { x.beginPath(); x.moveTo(-sh - 9, t(-.4)); x.lineTo(-sh * .38, t(-.4)); x.quadraticCurveTo(0, t(.26), sh * .38, t(-.4)); x.lineTo(sh + 9, t(-.4)); x.lineTo(sh + 9, t(1.4)); x.lineTo(-sh - 9, t(1.4)); x.fill(); if (b) { x.strokeStyle = b; x.lineWidth = u; x.beginPath(); x.moveTo(-sh * .38, t(-.4)); x.quadraticCurveTo(0, t(.26), sh * .38, t(-.4)); x.stroke(); } if (top === 'giacca_chiusa') { x.fillStyle = mix(a, '#000000', .4); x.fillRect(-.3 * u, t(0), .6 * u, h * 1.3); x.fillStyle = a; } }
    if (/^(smanicato|giacca|cappotto)$/.test(top)) both(x, () => { x.fillStyle = a; poly(x, [[sh * .4, t(-.4)], [sh + 9, t(-.4)], [sh + 9, t(1.4)], [sh * .34, t(1.4)], [sh * .24, t(.5)]]); x.fill(); if (b) edge([[sh * .4, t(-.4)], [sh * .24, t(.5)], [sh * .34, t(1.4)]]); });
    if (top === 'rete') { x.strokeStyle = a; x.lineWidth = .28 * u; for (let i = -40; i < 40; i++) { x.beginPath(); x.moveTo(i * 1.3 * u, t(0)); x.lineTo(i * 1.3 * u + h * 1.2, t(1.2)); x.moveTo(i * 1.3 * u, t(0)); x.lineTo(i * 1.3 * u - h * 1.2, t(1.2)); x.stroke(); } }
    if (top === 'corsetto') { x.strokeStyle = b || '#ddd'; x.lineWidth = .5 * u; [.42, .58, .74, .9].forEach(k => { x.beginPath(); x.moveTo(-1.4 * u, t(k)); x.lineTo(1.4 * u, t(k + .1)); x.moveTo(1.4 * u, t(k)); x.lineTo(-1.4 * u, t(k + .1)); x.stroke(); }); }
    if (S.simbolo && S.simbolo !== 'nessuno') symbol(x, S.simbolo, t(.56), u * 1.05, S.colore_simbolo || '#ffffff');
    if ((r.extra || []).includes('bretelle')) { x.fillStyle = (r.colori_extra || {}).bretelle || '#c02020'; both(x, () => x.fillRect(sh * .42, t(-.3), 1.5 * u, h * 1.5)); }
    }
    // Maniche e polsi
    const arm = (y0, y1, col, side) => { x.fillStyle = col; [-1, 1].forEach(s => { if (!side || side === 'entrambi' || (side === 'dx') === (s > 0)) x.fillRect(s > 0 ? L.ax - L.ar * 1.5 : -L.ax - L.ar * 1.5, y0, L.ar * 3, y1 - y0); }); };
    const sl = { maglietta: .36, giacca: 1, giacca_chiusa: 1, cappotto: 1, top_maniche: 1 }[top], A = k => L.yS + (L.yH - L.yS) * k;
    if (sl) { arm(L.yS - 9, A(sl === 1 ? .92 : sl), a); if (b) arm(A(sl === 1 ? .85 : sl - .08), A(sl === 1 ? .92 : sl), b); }
    if (r.polsi) { const q = { nastro: [.72, .9], polsiere: [.6, .9], guanti: [.72, 1.6], gomitiere: [.42, .58], maniche: [.42, .95] }[r.polsi.tipo || 'nastro']; arm(A(q[0]), A(q[1]), r.polsi.colore || '#f4f4f8', r.polsi.lato); }
    // Sotto
    const k = D.tipo || (fem ? 'calzamaglia' : 'slip'), d1 = D.colore || '#202028', d2 = D.colore2, cr = L.yC, kn = L.yK, hi = L.hi, pat = D.disegno || 'liscio', end = { slip: cr + 1 * u, pantaloncini: cr + (kn - cr) * .55, gonna: cr + (kn - cr) * .45 }[k] || L.yF;
    x.save(); x.beginPath(); if (k === 'slip') { x.moveTo(-hi - 3, L.yW); x.lineTo(hi + 3, L.yW); x.lineTo(hi + 3, L.yW + (cr - L.yW) * .5); x.quadraticCurveTo(hi * .4, cr - .4 * u, .9 * u, cr + 2.2 * u); x.lineTo(-.9 * u, cr + 2.2 * u); x.quadraticCurveTo(-hi * .4, cr - .4 * u, -hi - 3, L.yW + (cr - L.yW) * .5); } else if (k === 'mezza') { x.rect(-hi - 3, L.yW, hi * 2 + 6, cr - L.yW + u); x.rect(0, cr, hi + 4, L.yF - cr); } else x.rect(-hi - 5, L.yW, hi * 2 + 10, end - L.yW);
    x.fillStyle = d1; x.fill(); x.clip();
    if (d2) { x.fillStyle = d2; const H = L.yF - cr;
      if (pat === 'banda') both(x, () => x.fillRect(hi * .66, L.yW, hi * .3, 200)); if (pat === 'bicolore') x.fillRect(0, L.yW, 60, 200);
      if (pat === 'righe') for (let y = L.yW; y < L.yF; y += 2.6 * u) { poly(x, [[-hi - 4, y], [0, y + 1.6 * u], [hi + 4, y], [hi + 4, y + 1 * u], [0, y + 2.6 * u], [-hi - 4, y + 1 * u]]); x.fill(); }
      if (pat === 'stelle') for (let i = 0; i < 26; i++) { star(x, -hi + (i * 5.3 * u) % (hi * 2), L.yW + 1.5 * u + i * (end - L.yW) / 26, 1.3 * u); x.fill(); }
      if (pat === 'mimetico') for (let i = 0; i < 70; i++) { ell(x, -hi + (i * 7.7) % (hi * 2), L.yW + (i * 4.3) % (L.yF - L.yW), 1.6 * u, 1 * u, i); x.fillStyle = i % 3 ? d2 : mix(d1, '#000000', .45); x.fill(); }
      if (pat === 'fiamme') { const base = Math.min(end, L.yB) + .5; both(x, () => { x.beginPath(); x.moveTo(0, base); const n = 4, w = (hi + 1.5) / n, fh = Math.min(7 * u, (base - L.yW) * .7); for (let i = 0; i < n; i++) { const q = fh * (.6 + .4 * ((i * 7) % 3) / 2); x.quadraticCurveTo(i * w + w * .1, base - q * .6, i * w + w * .5, base - q); x.quadraticCurveTo(i * w + w * .7, base - q * .4, (i + 1) * w, base - fh * .2); } x.lineTo(hi + 2, base); x.fill(); }); }
      if (pat === 'liscio') x.fillRect(-hi - 4, L.yW, hi * 2 + 8, 1.5 * u); }
    x.restore();
    if (r.ginocchiere) { x.fillStyle = r.ginocchiere; x.fillRect(-hi - 4, kn - 2 * u, hi * 2 + 8, 4 * u); }
    if (!/pantaloni|jeans/.test(k)) { const B = r.stivali || {}, low = B.alti === false; x.fillStyle = B.colore || '#18181c'; x.fillRect(-hi - 8, low ? L.yB + (L.yF - L.yB) * .55 : L.yB, hi * 2 + 16, 60); if (!low) { x.strokeStyle = B.colore2 || '#d8d8e0'; x.lineWidth = .6 * u; both(x, () => { for (let y = L.yB + 1.2 * u; y < L.yF - 2 * u; y += 2.3 * u) { x.beginPath(); x.moveTo(L.lx - .8 * u, y); x.lineTo(L.lx + .8 * u, y + .7 * u); x.stroke(); } }); } }
  }

  /* ---------- Montaggio ---------- */
  function build(r, style, hair, opt) {
    opt = opt || {}; const fig = style === 'picchiaduro', fem = /^donna/.test(r.corpo || ''), root = new T.Group();
    const skin = SKINS[r.pelle] || r.pelle || SKINS.chiara, H = r.capelli || {}, hc = H.colore || '#2a1c14', bc = (r.barba || {}).colore || hc;
    const c = { skin, fem, beard: bc, brow: lum(bc) > 150 ? mix(bc, '#5a3010', .45) : mix(bc, '#08040c', .3) };
    const X = n => (r.extra || []).includes(n), XC = (n, d) => (r.colori_extra || {})[n] || d;
    let [sh, wa, hi, ar] = DIMS[r.corpo || 'normale'];
    const mats = []; let id = 0;
    const mk = o => { const m = fig ? new T.MeshLambertMaterial(o) : new T.MeshPhysicalMaterial(Object.assign({ roughness: .42, clearcoat: .55, clearcoatRoughness: .28, sheen: 0 }, o)); mats.push(m); return m; };
    const add = (g, m, parent, part) => { const s = new T.Mesh(g, m); s.castShadow = s.receiveShadow = true; s.userData.part = part || ++id; (parent || root).add(s); return s; };
    const tex = cv => { const t = new T.CanvasTexture(cv); t.colorSpace = T.SRGBColorSpace; t.anisotropy = 4; return t; };
    const flat = (col, o) => mk(Object.assign({ color: col }, o));

    /* Testa: sempre nelle stesse misure, poi ridotta per l'atleta. */
    const head = new T.Group(); root.add(head);
    const shape = r.testa || (fem ? 'ovale' : 'tonda'), hx = { tonda: 15, squadrata: 15.5, ovale: 14.5 }[shape] * (fig ? .86 : 1), hn = { tonda: 2.7, squadrata: 3.5, ovale: 2.4 }[shape], hy = fig ? 13.6 : 12.6, hz = fig ? 13 : 12.4;
    const [fc, fx] = sheet(48, 64, fig ? 8 : 20); fx.save(); if (fig) fx.scale(.9, 1); face(fx, r, c, fig ? 'pixel' : ''); fx.restore();
    const jaw = (x, y, z) => { const k = y < 0 ? -y : 0, w = fig ? (fem ? 3.6 : shape === 'squadrata' ? 1.2 : 2.4) : 0; return [-w * k * k, 0, fig && z > 0 ? -k * 1.2 : 0]; };
    const hg = blob([hx, hy, hz], hn, fig ? jaw : null, 40); hg.translate(0, -20, 0); add(planar(hg, 48, 64), mk({ map: tex(fc) }), head, 'testa');
    const M = r.maschera, full = M && M.tipo !== 'mezza', st = hair[H.stile || 'corto'] || {}, hm = flat('#ffffff', { vertexColors: true, roughness: st.slick ? .28 : .55, clearcoat: st.slick ? .8 : .25 });
    const two = H.colore2, w2 = H.dove2 || 'punte', long = st.back || st.tail || st.pigtails || st.braids;
    const hcol = (x, y, z) => { if (two) { const on = w2 === 'meta' ? x > 0 : w2 === 'ciuffo' ? Math.abs(x) < 11 && y < 13 && z > 0 : w2 === 'radici' ? y < 10 : long ? y > 29 + Math.sin(x * 1.4) * 1.5 : y < 7.5 + Math.sin(x * 2) * .6; if (on) return two; } return hc; };
    const hadd = (g, part) => add(paint(g, hcol), hm, head, part || 'capelli');
    const earY = 21.5, hides = st.back && !/lungo_dietro|rasatura|bagnato/.test(H.stile);
    if (!full && !hides) [-1, 1].forEach(s => { if (H.stile === 'rasatura' && s > 0) return; add(ball(s * hx * .99, earY, -.6, 1.7, 3, 2.2), flat(skin), head, 'orecchio' + s); add(ball(s * (hx * .99 + .7), earY, .5, .8, 1.7, 1.2), flat(mix(skin, '#6a1c30', .28)), head, 'orecchio' + s); });
    if (X('orecchini')) [-1, 1].forEach(s => add(ball(s * (hx + .4), 26, .8, 1.1), flat(XC('orecchini', '#f0c030'), { metalness: .7 }), head));
    if (!fig && !full) add(ball(0, 24.9, hz * .985, 1.15, .8, .9), flat(skin), head, 'testa');
    if (fig && !full) add(loft([[21, .7, 1], [24, 1.1, 2], [25.6, 1.9, 2.3], [26.4, 1, 1]].map(q => [q[0], q[1], q[2], hz * .93]), 2), flat(skin), head, 'testa');
    // Capelli
    if (!full && (st.line || st.mohawk || st.shade)) {
      const wide = st.wide || 0, up = st.up || 0, thin = st.fade || wide < 0;
      const ropes = (x, y, z) => st.ropes ? Math.abs(Math.sin(Math.atan2(x, z + .15) * 9)) * .9 - .4 : st.rows ? Math.abs(Math.sin(x * 11)) * .8 - .4 : st.curly ? (Math.sin(x * 13 + y * 5) * Math.sin(y * 14 + z * 7) * Math.sin(z * 13 + x * 4)) * 1.5 : st.slick ? Math.sin(x * 26) * .16 : Math.sin(x * 15 + Math.sin(y * 7 + z * 3) * 1.4) * (st.back && st.back[2] ? .45 : .26);
      const f = (X0, Y0, Z0) => {
        const d = Math.abs(X0) * 15, y = 20 - Y0 * 12.6; let cov = 0, th = 0;
        if (st.line) {
          let l = line(st.line, d) + 1.3; if (st.sweep) l += X0 * 1.8; if (st.spikes) l += Math.sin(X0 * 17) * 1.5;
          const front = sm(-.7, 1.1, l - y), side = sm(11.6, 13.4, d) * sm(-1, 1.4, (st.side || 17) - y) * sm(-.2, .1, .75 - Z0), back = sm(.16, -.1, Z0) * sm(-1.5, 2, (st.back ? 33 : 30) - y);
          cov = Math.max(front, side, back); if (st.onesided && X0 < -.2) cov *= sm(-.62, -.3, X0);
          const topk = sm(.1, .95, Y0), s = thin ? .35 : .3 + up * .2 + Math.max(0, wide) * .75; th = s + topk * up * .72;
          if (thin && d > 9) th = .35 + (th - .35) * sm(14, 9, d) + .1;
          if (st.sweep) th += sm(.35, .9, Y0) * sm(-.1, .6, Z0) * (1.5 + X0 * 2.2);
          th += ropes(X0, Y0, Z0);
          return cov < .02 ? -1.4 : -1.4 * (1 - cov) + Math.max(.3, th) * cov;
        }
        if (st.shade) { l0 = line([[0, 11], [9, 11], [13, 15], [16, 19]], d); cov = Math.max(sm(-.5, .5, l0 - y), sm(.1, -.1, Z0) * sm(0, 2, 30 - y)); return cov < .05 ? -1.4 : .12 * cov; }
        const w = st.mohawk > 5 ? 3.6 : 7; cov = sm(w + 1, w - 1, d) * Math.max(sm(0, 1.4, 13 - y), sm(.1, -.1, Z0) * sm(0, 2, 28 - y)); return cov < .02 ? -1.4 : -1.4 * (1 - cov) + (st.mohawk * .8 * sm(-.2, .9, Y0) + 1) * cov;
      };
      let l0; const g = blob([hx, hy, hz], hn, f, 96); g.translate(0, -20, 0);
      if (st.shade || (st.mohawk && 0)) { add(g, flat(mix(skin, hc, .45)), head, 'testa'); } else hadd(g);
      if (st.fade || st.mohawk || st.onesided) { const q = blob([hx, hy, hz], hn, (a, b, z) => { const d = Math.abs(a) * 15, y = 20 - b * 12.6, k = sm(10.4, 12, d) * sm(-1, 1, 19.6 - y) * sm(.95, .6, z) + sm(.1, -.1, z) * sm(0, 2, 29 - y); return (st.onesided && a > 0) || k < .1 ? -1.2 : .1 * Math.min(1, k); }, 48); q.translate(0, -20, 0); add(q, flat(mix(skin, hc, .5)), head, 'testa'); }
      if (st.spikes) for (let i = 0; i < 15; i++) { const a = -1.15 + (i % 5) * .575, z = [6, 0, -6][Math.floor(i / 5)], x = Math.sin(a) * 11.5, y0 = 20 - Math.cos(a) * 13.5 - up * .8; hadd(tube([[x * .8, y0 + 4, z * .8], [x * .98, y0 - .5, z], [x * 1.2 + Math.sin(i * 2.1) * 1.4, y0 - 5.6, z + 1.5]], t => 3.5 * (1 - t) + .15, 12)); }
      if (st.bun) { hadd(ball(0, 6.4 - up, -5, 4.6, 4, 4.6)); }
      if (st.top && st.ropes) for (let i = 0; i < 12; i++) { const a = i / 12 * 6.28; hadd(tube([[Math.cos(a) * 3, 8, Math.sin(a) * 3 - 2], [Math.cos(a) * 5, 2.5, Math.sin(a) * 5 - 2], [Math.cos(a) * 8.4, 4 + (i % 3), Math.sin(a) * 8 - 2]], t => 1.15 * (1 - t * .5), 12)); }
    }
    const scaleY = fig ? 1.0 : 1;
    if (!full && st.back) {
      const [bw, bb, wave] = st.back, n = st.ropes ? 15 : 9;
      for (let i = 0; i < n; i++) { const k = (i / (n - 1)) * 2 - 1, x = k * (bw - 3.2); if (st.onesided && k < .1) continue; const yb = bb * scaleY - Math.abs(k) * 2 - (i % 2) * 1.6, z = -5.5 - (1 - k * k) * 6, rr = st.ropes ? 1.5 : 3.5, w = wave ? 1.1 * wave : .15; const pts = []; for (let j = 0; j <= 7; j++) { const t = j / 7; pts.push([x * (.74 + .3 * sm(0, .35, t) + .05 * Math.sin(t * 3)) + Math.sin(t * 9 + i) * w * t, 11 + (yb - 11) * t, z + t * 2 + Math.cos(t * 8 + i * 2) * w * .5 * t]); } hadd(tube(pts, t => rr * (.3 + .7 * sm(0, .3, t)) * (t < .76 ? 1 : 1 - Math.pow((t - .76) / .24, 2) * .9) + .05, 34)); }
    }
    if (!full && st.lock) {
      const [d0, d1, yb] = st.lock, wave = st.back[2], n = st.ropes ? 4 : 3;
      [-1, 1].forEach(s => { if (st.onesided && s < 0) return; for (let i = 0; i < n; i++) { const x = s * (d0 + 1.2 + (d1 - d0 - .8) * i / (n - 1)), pts = [], rr = st.ropes ? 1.15 : (d1 - d0) * .46; for (let j = 0; j <= 7; j++) { const t = j / 7; pts.push([x * (.8 + .2 * sm(0, .3, t)) + Math.sin(t * 8.5 + i * 1.7) * .75 * wave * t - s * t * (fig ? 2.4 : .8), 10 + (yb - 10) * t - i * .8, 1.5 + Math.sin(t * 3.1) * (fig ? 1 : 3.2) + i * .5 + t * (fig ? -1 : 2.4)]); } hadd(tube(pts, t => rr * sm(-.05, .3, t) * (t < .74 ? 1 : 1 - Math.pow((t - .74) / .26, 2) * .92) + .05, 36)); } });
    }
    if (!full && st.tail) { const hiT = st.tail === 'alta', p = hiT ? [[3, 8, -9], [9, 4.5, -11], [16, 9, -7], [18.4, 20, -3], [17.6, 31, -1], [18.6, 41, 0]] : [[6, 26, -11], [13, 28, -7], [16.6, 33, 2], [16, 41, 4.5]]; [-1.3, 0, 1.3].forEach((o, i) => hadd(tube(p.map((q, j) => [q[0] + o * (j / 3), q[1] + Math.abs(o), q[2] + o]), t => (hiT ? 3.1 : 3) * (t < .7 ? .75 + t * .35 : (1 - (t - .7) * 3.1)) + .1, 36))); add(ball(hiT ? 8 : 12.6, hiT ? 5 : 27.8, hiT ? -11 : -7, 2.6), flat('#18181c'), head); }
    if (!full && st.pigtails) [-1, 1].forEach(s => { [-1, 0, 1].forEach(o => hadd(tube([[s * 12, 12, -2], [s * 18 + o, 11, -1], [s * 20.4 + o * 1.4, 18, 0], [s * 19.6 + o, 28, 1]], t => 2.8 * (t < .6 ? .6 + t * .7 : 1 - (t - .6) * 2.4) + .1))); add(ball(s * 14.6, 11.6, -1.4, 2.2), flat('#e04080'), head); });
    if (!full && st.braids) [-1, 1].forEach(s => { for (let i = 0; i < 9; i++) hadd(ball(s * (13.6 - i * .18 * (fig ? 2 : 1)), 23 + i * 2.35, 5 + Math.sin(i * .5) * 2, 2.1 - i * .09, 1.7, 1.9)); add(ball(s * 12, 44, 7, 1.3), flat('#18181c'), head); });
    // Barba
    const B = r.barba;
    if (B && B.stile !== 'ombra' && (!full || /lunga|piena/.test(B.stile))) {
      const s = B.stile, bm = flat(bc, { roughness: .6, clearcoat: .15 });
      const jawline = (th, chin) => (d, y) => Math.max(sm(-.8, .8, y - chin), sm(20, 22, y) * sm(-.9, .9, d - (th + Math.max(0, 24 - y) * .8 - Math.max(0, y - 25) * 1.2)));
      const must = (d, y) => sm(6.6, 4.6, d) * sm(-.7, .7, y - 25.9 - d * .12) * sm(.7, -.7, y - 27.7 - sm(2, 6, d) * 4), lip = (d, y) => sm(3.2, 1.8, d) * sm(1, .35, Math.abs(y - 28.5));
      const F = { corta: (d, y) => Math.max(jawline(12, 29.8)(d, y), must(d, y)) * (1 - lip(d, y)), piena: (d, y) => Math.max(jawline(10.8, 29.6)(d, y), must(d, y)) * (1 - lip(d, y)), pizzetto: (d, y) => Math.max(must(d, y) * sm(5.4, 4.4, d), sm(4.6, 3.4, d) * sm(-.5, .5, y - 29.6), sm(.9, .3, Math.abs(d - 4)) * sm(0, 1, y - 27)) * (1 - lip(d, y)), baffi: must, manubrio: (d, y) => Math.max(must(d, y), sm(1.5, .7, Math.abs(d - 5.2)) * sm(0, 1, y - 27) * sm(32, 31, y)), mosca: (d, y) => sm(1.9, 1, d) * sm(-.4, .4, y - 29.9) * sm(.4, -.4, y - 31.6), basette: (d, y) => sm(10.6, 12, d) * sm(18, 19, y) * sm(29, 27.4, y) }; F.lunga = F.piena;
      const g = blob([hx, hy, hz], hn, (a, b, z) => { const k = z < -.15 ? 0 : F[s](Math.abs(a) * 15, 20 - b * 12.6) * sm(-.15, .1, z), j = fig ? jaw(a, b, z) : [0, 0, 0], t = k < .04 ? -1.2 : -1.2 * (1 - k) + ({ piena: 1.9, lunga: 2, corta: .6 }[s] || .75) * k + (/piena|lunga/.test(s) ? Math.sin(a * 24) * .28 * k : 0); return [t + j[0], t, t + j[2]]; }, 110); g.translate(0, -20, 0); add(g, bm, head, 'barba');
      if (s === 'lunga') { for (let i = -2; i <= 2; i++) add(tube([[i * 3.6, 29.5, 8.6], [i * 3, 34, 11], [i * 1.7, 40.5 - Math.abs(i) * 1.7, 10.5]], t => 3.1 * (t < .5 ? 1 : 1.45 - t * .9) * (t > .9 ? .6 : 1), 20), bm, head, 'barba'); }
    }
    // Maschera: nastri e corna
    if (M && M.frange) [-1, 1].forEach(s => [0, 1, 2].forEach(i => add(tube([[s * 11, 17 + i, -7], [s * (15.6 + i), 25, -5], [s * (15 + i * .8), 35, -3], [s * (16.5 + i), 44 - i * 2, -2]], t => 1.25 * (1 - t * .5)), flat(M.colore2 || M.colore), head, 'nastri')));
    if (M && M.corna) [-1, 1].forEach(s => add(tube([[s * 8, 10, 1], [s * 12.6, 5, 1], [s * 14.6, -1, 2]], t => 2.5 * (1 - t) + .2), flat(M.colore2 || '#f0f0f0'), head));
    // Accessori
    const gl = (kind, col) => { const fr = flat(kind === 'sole' ? '#141018' : '#1c1820', { roughness: .25 }), len = flat(kind === 'sole' ? col : '#ffffff', { roughness: .08, clearcoat: 1, transparent: kind !== 'sole', opacity: kind === 'sole' ? 1 : .22 }); [-1, 1].forEach(s => { const sh0 = new T.Shape(); sh0.moveTo(-3.9, 2.4); sh0.quadraticCurveTo(0, 3.1, 3.9, 2.4); sh0.quadraticCurveTo(4.3, -2, 2, -3); sh0.quadraticCurveTo(0, -3.5, -2.2, -2.9); sh0.quadraticCurveTo(-4.3, -1.6, -3.9, 2.4); const g = new T.ExtrudeGeometry(sh0, { depth: .5, bevelSize: .45, bevelThickness: .4, bevelSegments: 4 }); g.translate(s * 5.9, -21.7, hz + .2); if (kind === 'sole') add(g, len, head, 'lenti'); if (kind !== 'sole') { const pt = sh0.getPoints(10).map(q => [q.x * 1.12 + s * 5.9, 21.7 - q.y * 1.12, hz + .3]); add(tube(pt, () => .5, 50), fr, head, 'montatura'); } const g2 = new T.ExtrudeGeometry(sh0, { depth: .3, bevelSize: .95, bevelThickness: .25, bevelSegments: 3 }); g2.translate(s * 5.9, -21.7, hz - .25); if (kind === 'sole') add(g2, fr, head, 'montatura'); add(tube([[s * 9.6, 20.2, hz - .2], [s * (hx + .7), 20.4, hz * .45], [s * (hx + .8), 21, -1]], () => .5), fr, head, 'montatura'); }); add(tube([[-1.9, 20.4, hz + .5], [0, 19.9, hz + .7], [1.9, 20.4, hz + .5]], () => .55), fr, head, 'montatura'); };
    if (X('occhiali_sole')) gl('sole', XC('occhiali_sole', '#1a1420')); if (X('occhiali')) gl('vista');
    const cap = (y, col, o) => { const g = blob([hx + 1.3 + Math.max(0, st.wide || 0) * .6, hy + 1.4 + (o.up || 0), hz + 1.4], hn, (a, b) => { const yy = 20 - b * 13; return sm(-.5, .5, y - yy) < .05 ? -4 : (o.f ? o.f(a, b) : 0); }, 64); g.translate(0, -20, 0); return add(g, flat(col, { roughness: .7, clearcoat: .1 }), head, 'cappello'); };
    if (X('bandana')) { const cc = XC('bandana', '#c02030'); cap(15, cc, { up: (st.up || 0) * .6 }); [0, 1].forEach(i => add(tube([[-hx, 15, -3], [-hx - 3, 18 + i * 2, -3], [-hx - 4 - i, 24 + i, -2]], t => 1.3 * (1 - t * .6)), flat(cc), head)); for (let i = 0; i < 14; i++) add(ball(Math.sin(i * 1.1 - 7) * hx * .8, 9 + (i % 3) * 2.2, Math.sqrt(Math.max(0, 1 - Math.pow(Math.sin(i * 1.1 - 7) * .8, 2))) * (hz + .6) * (.86 + (i % 3) * .05), .6), flat('#ffffff'), head, 'cappello'); }
    if (X('fascia')) { const g = blob([hx + .9, hy + .6, hz + .9], hn, (a, b) => { const y = 20 - b * 12.6; return sm(1.9, 1.3, Math.abs(y - 13.6)) < .1 ? -3 : .1; }, 72); g.translate(0, -20, 0); add(g, flat(XC('fascia', '#c02030'), { roughness: .7 }), head, 'cappello'); }
    if (X('cappello')) { const cc = XC('cappello', '#c02030'); cap(12.5, cc, { up: 3.2 }); const g = ball(0, 12.6, hz + 1, 11, 1, 7); add(g, flat(mix(cc, '#000000', .15)), head, 'visiera'); }
    if (X('cowboy')) { const m = flat(XC('cowboy', '#3a2418'), { roughness: .7 }); const g = ball(0, 10, 0, 24, 1.2, 17); const p = g.attributes.position; for (let i = 0; i < p.count; i++) p.setY(i, p.getY(i) + Math.pow(Math.abs(p.getX(i)) / 24, 2) * 5); add(g, m, head, 'cappello'); add(loft([[-2, 7, 5], [1, 10, 8], [6, 12.5, 10.5], [10, 14, 12]], 2.6), m, head, 'cappello'); }
    if (X('cilindro')) { const m = flat(XC('cilindro', '#18181c')); add(ball(0, 9, 0, 19, 1, 16), m, head); add(loft([[-7, 12, 11], [9, 12, 11]], 2), m, head); add(loft([[5, 12.2, 11.2], [8, 12.2, 11.2]], 2), flat('#c02030'), head); }
    if (X('corona')) { const m = flat(XC('corona', '#f0c030'), { metalness: .75, roughness: .25 }); add(loft([[4, 11.4, 10], [8.6, 11.8, 10.4]], 2), m, head, 'corona'); for (let i = 0; i < 9; i++) { const a = i / 9 * 6.283; add(tube([[Math.sin(a) * 11, 5, Math.cos(a) * 9.6], [Math.sin(a) * 11.8, -1.2, Math.cos(a) * 10.4]], t => 2.1 * (1 - t) + .15, 8), m, head, 'corona'); add(ball(Math.sin(a) * 11.9, -1.5, Math.cos(a) * 10.5, .9), flat('#e0243a'), head, 'corona'); } }
    if (X('cerchietto')) add(tube([[-hx - .6, 22, 0], [-hx * .8, 10, 0], [0, 5.6 - (st.up || 0) * .6, 0], [hx * .8, 10, 0], [hx + .6, 22, 0]], () => 1.2, 40), flat(XC('cerchietto', '#e04080')), head);
    if (X('orecchie')) [-1, 1].forEach(s => add(tube([[s * 9, 9, 0], [s * 11, 1, 1]], t => 3.6 * (1 - t) + .1, 10), flat(XC('orecchie', '#202028')), head));
    if (X('benda')) { add(ball(6.5, 22, hz * .9, 4, 4, 1.6), flat(XC('benda', '#141018')), head); }

    /* Corpo */
    const S = (r.sopra || {}).tipo || (fem ? 'top' : 'nudo'), S1 = (r.sopra || {}).colore || '#202028', S2 = (r.sopra || {}).colore2 || S1, D = (r.sotto || {}).tipo || (fem ? 'calzamaglia' : 'slip'), wideL = /pantaloni|jeans/.test(D) ? 1 : 0;
    let L, out = {};
    const lower = (mat, parent) => { out.body = mat; };
    if (!fig) {
      const big = /robusto|gigante/.test(r.corpo); sh *= .98;
      L = { u: 1, sh, hi, ar: ar * .62, ax: sh + ar * .34, lx: hi * .52, yS: 33.5, yW: 44.5, yC: 48.6, yK: 53, yB: 55.4, yF: 61.5, yH: 47.5 };
      const [bcv, bx] = sheet(64, 72, 14); clothes(bx, r, c, L); const m = mk({ map: tex(bcv) }), P = g => planar(g, 64, 72), [acv, ax] = sheet(64, 72, 14); clothes(ax, r, c, L, 'braccia'); const am = mk({ map: tex(acv) });
      add(loft([[30.5, fem ? 3 : 5, 4], [33.4, sh * .74, 5.2], [35.4, sh * .97, 6], [38.6, sh * (fem ? .9 : 1), fem ? 6 : 6.4, .4], [42.5, wa + (big ? .8 : .2), big ? 7.2 : 5.2, big ? .9 : 0], [46, hi * .96, 5.6], [49.4, hi * .9, 5]].map(q => q), 2.6), 0, root, 'busto').geometry; const torso = root.children[root.children.length - 1]; P(torso.geometry); torso.material = m;
      if (fem) [-1, 1].forEach(s => { const g = ball(s * sh * .4, 38.2, 4.2, sh * .42, 2.5, 2.6); add(P(g), m, root, 'busto'); });
      [-1, 1].forEach(s => {
        const g = loft([[46.5, hi * .44 + wideL * .3, 4.6], [50, hi * .48 + wideL * .4, 4.7], [55, hi * .45 + wideL * .8, 4.4], [59, hi * .46 + wideL, 4.6], [60.5, hi * .44 + wideL, 4.4]], 2.5, s * hi * .52); add(P(g), m, root, 'gamba' + s);
        const bt = r.stivali || {}, f = blob([hi * .5, 2.5, 6.2], 2.6, null, 24); f.translate(s * hi * .55, -60, 1.6); add(f, flat(bt.colore || '#18181c'), root, 'scarpa' + s); const so = blob([hi * .54, .7, 6.6], 3, null, 20); so.translate(s * hi * .55, -62.2, 1.6); add(so, flat(bt.colore2 || '#d8d8e0'), root, 'suola' + s);
        const arm = new T.Group(); arm.position.set(s * (sh - .6), -35.4, 0); arm.rotation.z = s * .2; root.add(arm); const a = loft([[34.2, ar * .42, ar * .5], [36.6, ar * .66, ar * .72], [41, ar * .6, ar * .64], [45, ar * .5, ar * .54], [47.6, ar * .48, ar * .5]], 2.1, s * (sh + ar * .34)); P(a); a.translate(-s * (sh - .6), 35.4, 0); add(a, am, arm, 'braccio' + s);
        const po = r.polsi || {}, gloved = po.tipo === 'guanti' && (!po.lato || po.lato === 'entrambi' || (po.lato === 'dx') === (s > 0)); const h = ball(s * (sh + ar * .34), 49, .6, ar * .68, 2.5, ar * .74); h.translate(-s * (sh - .6), 35.4, 0); add(h, flat(gloved ? po.colore || '#f4f4f8' : X('guanto_oro') && s > 0 ? '#f0c030' : skin), arm, 'mano' + s);
      });
      head.position.z = .6; L.neck = 33; L.front = 6.6; L.scale = 1;
    } else {
      const k = fem ? .9 : 1, big = /robusto|gigante/.test(r.corpo); sh = sh * 1.36 * (fem ? 1.0 : 1.04); wa = wa * (big ? 1.02 : 1.06) * (fem ? 1.02 : 1); hi = hi * 1.1; ar = ar * (fem ? .82 : .88);
      L = { u: 1.25, sh, hi, ar, ax: sh + ar * .2, lx: hi * .55, yS: 18, yW: 37, yC: 46, yK: 62, yB: 67, yF: 86, yH: 46 };
      const [bcv, bx] = sheet(72, 100, 10); clothes(bx, r, c, L); const m = mk({ map: tex(bcv) }), P = g => planar(g, 72, 100), skinM = flat(skin), [acv, ax] = sheet(72, 100, 10); clothes(ax, r, c, L, 'braccia'); const am = mk({ map: tex(acv) });
      const body = new T.Group(); root.add(body);
      add(P(loft([[13.5, fem ? 2.6 : 4.2, 3.2], [16.4, fem ? 3.2 : 6.2, 3.6], [18.4, sh * .74, 4.6], [21, sh * .93, 6.2, .3], [25, sh * .92, 6.8, .6], [30, (sh + wa) * .5, 5.9, .3], [35, wa, big ? 7.4 : 4.9, big ? 1.2 : 0], [39, (wa + hi) * .52, 5.6], [43, hi, 6], [47.5, hi * .84, 5]], 2.5)), m, body, 'busto');
      if (!fem) [-1, 1].forEach(s => add(P(ball(s * sh * .42, 23.6, 4, sh * .44, 4.1, 3.6)), m, body, 'busto')); else [-1, 1].forEach(s => add(P(ball(s * sh * .36, 25, 4.4, sh * .36, 3.3, 3.2)), m, body, 'busto'));
      const leg = (s, rx, rz, kx) => { const g = new T.Group(); g.position.set(s * hi * .52, -44, 0); g.rotation.set(rx, 0, rz); body.add(g); const th = P(loft([[43, hi * .46, 5.2], [48, hi * .56, 5.8], [55, hi * .47 + wideL, 5], [62, hi * .36 + wideL * 1.4, 4.2], [64, hi * .34 + wideL * 1.4, 4]], 2.2, s * hi * .55)); th.translate(-s * hi * .52, 44, 0); add(th, m, g, 'coscia' + s); const g2 = new T.Group(); g2.position.set(0, -18, 0); g2.rotation.x = kx; g.add(g2); const ca = P(loft([[61, hi * .34 + wideL * 1.4, 4], [67, hi * .39 + wideL * 1.5, 4.6, -.6], [74, hi * .3 + wideL * 1.8, 3.8], [81, hi * .27 + wideL * 2, 3.6]], 2.1, s * hi * .55)); ca.translate(-s * hi * .52, 62, 0); add(ca, m, g2, 'polpaccio' + s); const bt = r.stivali || {}, f = blob([hi * .36 + .4, 2.5, 6], 2.4, null, 18); f.translate(0, -22.4, 2.6); add(f, flat(bt.colore || '#18181c'), g2, 'scarpa' + s); const so = blob([hi * .36 + .7, .8, 6.3], 3, null, 14); so.translate(0, -24.4, 2.6); add(so, flat(bt.colore2 || '#d8d8e0'), g2, 'suola' + s); };
      leg(-1, -.34, -.2, .42); leg(1, .05, .24, .2);
      const arm = (s, rx, rz, ry, fx0) => { const g = new T.Group(); g.position.set(s * (sh - 1), -20.6, .4); g.rotation.set(rx, ry, rz, 'YXZ'); body.add(g); const o = -s * (sh - 1); const u = P(loft([[17.4, ar * .5, ar * .5], [20.5, ar * 1.18, ar * 1.2], [25, ar * 1.06, ar * 1.1], [30, ar * .82, ar * .86], [33, ar * .68, ar * .72]], 2, s * (sh + ar * .2))); u.translate(o, 20.6, 0); add(u, am, g, 'bicipite' + s); const g2 = new T.Group(); g2.position.set(s * ar * .9, -12, 0); g2.rotation.x = fx0; g.add(g2); const f = P(loft([[32, ar * .66, ar * .7], [36, ar * .82, ar * .84], [41, ar * .64, ar * .66], [46, ar * .5, ar * .52]], 2, s * (sh + ar * .2))); f.translate(-s * (sh + ar * .2), 32.6, 0); add(f, am, g2, 'avambraccio' + s); const po = r.polsi || {}, gloved = po.tipo === 'guanti'; const h = blob([ar * .78, ar * .86, ar * .78], 2.5, null, 16); h.translate(0, -14.6, 0); add(h, gloved ? flat(po.colore || '#f4f4f8') : X('guanto_oro') && s > 0 ? flat('#f0c030') : skinM, g2, 'mano' + s); };
      arm(-1, -.35, -.62, .15, -1.75); arm(1, -.2, .5, -.3, -2.05);
      const hs = fem ? .47 : .485; head.scale.setScalar(hs); head.position.set(0, -10.2 + 20 * hs - (big ? .8 : 0), 2.6); head.rotation.y = -.12; body.add(head);
      L.neck = 19; L.front = 7; L.scale = 1.25; out.body3 = body;
    }
    const base = out.body3 || root, q = L.scale, yn = L.neck;
    if (S === 'mantello' || S === 'cappotto') { const len = fig ? 78 : 59, g = loft([[yn - .5, sh * .6, 3, -3], [yn + 3 * q, sh + 2.4 * q, 4, -4], [yn + 12 * q, sh + 3.4 * q, 4.6, -5], [len, sh + (S === 'mantello' ? 7 : 3.6) * q, 5, -6.4]], 2.6); add(g, flat(S === 'mantello' ? S2 : S1, { side: T.DoubleSide }), base, 'mantello'); if (S === 'mantello') add(loft([[yn - 1.5, sh * .5, 4.6], [yn + 1, sh * .9, 6.6], [yn + 4 * q, sh + 2.6 * q, 7], [yn + 4.6 * q, sh + 2.6 * q, 6.6]], 2.4), flat(S1), base, 'mantello2'); }
    if (D === 'gonna') { const y0 = L.yW - .5; add(loft([[y0, wa + 1.2, 5.8], [y0 + 3 * q, hi + 1.6, 7], [y0 + 8 * q, hi + 4 * q, 9.4]], 2.2), flat((r.sotto || {}).colore || '#202028'), base, 'gonna'); }
    if (X('piume')) for (let i = 0; i < 22; i++) { const a = i / 22 * 6.283; add(ball(Math.sin(a) * (sh + 1.5 * q), yn + 1.6 * q + Math.sin(i * 2.3) * .9, Math.cos(a) * 6 * q, 2.7 * q), flat(XC('piume', '#f0f0f8'), { roughness: .9, clearcoat: 0 }), base, 'piume'); }
    const ring = (y, dy, n, rad, col, z) => { for (let i = 0; i <= n; i++) { const a = (i / n - .5) * 2.7; add(ball(Math.sin(a) * sh * .58, y + Math.cos(a) * dy, (z || L.front) + Math.cos(a) * .6 - Math.abs(Math.sin(a)) * 2.4, rad), col, base, 'collana'); } };
    if (X('collana')) ring(yn + 1, 4.4 * q, 18, .62 * q, flat(XC('collana', '#f0c030'), { metalness: .7, roughness: .25 }));
    if (X('ula_fala')) { ring(yn - (fig ? 2.2 : 0) + .2, 5.4 * q, 13, 1.35 * q, flat(XC('ula_fala', '#c01820'))); }
    if (opt.belt) { const gold = flat('#f0bc2c', { metalness: .6, roughness: .22 }), y = L.yW + 1.6 * q; add(loft([[y - 1.7 * q, Math.max(wa, hi * .95) + .5, big0() + .8], [y + 1.7 * q, hi + .7, big0() + .8]], 2.5), flat('#2a2028'), base, 'cintura'); const d = ball(0, y, big0() + .9, 4.9 * q, 3.5 * q, .9); add(d, gold, base, 'placca'); add(ball(0, y, big0() + 1.7, 1.6 * q, 1.5 * q, .6), flat('#d02030'), base, 'gemma'); [-1, 1].forEach(s => add(ball(s * 6.6 * q, y, big0() - .6, 1.5 * q, 1.9 * q, .9), gold, base, 'placca')); }
    function big0() { return /robusto|gigante/.test(r.corpo) ? 7.6 : 6; }
    return { root, mats, L };
  }

  window.ZW3D = { build, mix, rgb, lum, SKINS, face, clothes, ell };
})();
