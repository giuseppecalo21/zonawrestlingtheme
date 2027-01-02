/* Personaggi da figurina: mezzobusto a fumetto, china spessa e retino. Stessa scheda, disegno su canvas 300×400. */
(function () {
  'use strict';
  const { mix, lum, SKINS, face, clothes, ell } = window.ZW3D, INK = '#170f1c', FX = 4.15, FY = 6.7;
  const P = d => new Path2D(d), n = v => v.toFixed(1);
  const line = (p, d) => { let q = p[0]; for (const k of p) { if (d <= k[0]) return k[0] === q[0] ? k[1] : q[1] + (k[1] - q[1]) * (d - q[0]) / (k[0] - q[0]); q = k; } return q[1]; };
  const fx = d => 150 + d * FX, fy = y => 62 + (y - 7.4) * FY;
  function curve(p, close, k) { // Curva morbida per i punti dati.
    k = k === undefined ? 1 / 6 : k; const g = i => close ? p[(i + p.length) % p.length] : p[Math.max(0, Math.min(p.length - 1, i))]; let d = `M${n(p[0][0])} ${n(p[0][1])}`;
    for (let i = 0; i < p.length - (close ? 0 : 1); i++) { const a = g(i - 1), b = g(i), c = g(i + 1), e = g(i + 2); d += b[2] || c[2] ? `L${n(c[0])} ${n(c[1])}` : `C${n(b[0] + (c[0] - a[0]) * k)} ${n(b[1] + (c[1] - a[1]) * k)} ${n(c[0] - (e[0] - b[0]) * k)} ${n(c[1] - (e[1] - b[1]) * k)} ${n(c[0])} ${n(c[1])}`; }
    return d + (close ? 'Z' : '');
  }
  function canvas(r, hair, o) {
    const K = (o.w || 300) / 300 * 2, cv = document.createElement('canvas'); cv.width = 300 * K; cv.height = 400 * K; const x = cv.getContext('2d'); x.scale(K, K); x.lineJoin = x.lineCap = 'round';
    const fem = /^donna/.test(r.corpo || ''), big = /robusto|gigante/.test(r.corpo), skin = SKINS[r.pelle] || r.pelle || SKINS.chiara, H = r.capelli || {}, st = hair[H.stile || 'corto'] || {}, hc = H.colore || '#2a1c14', bc = (r.barba || {}).colore || hc, M = r.maschera, full = M && M.tipo !== 'mezza';
    const X = k => (r.extra || []).includes(k), XC = (k, d) => (r.colori_extra || {})[k] || d, S = r.sopra || {}, top = S.tipo || (fem ? 'top' : 'nudo');
    const stroke = (p, w, c) => { x.strokeStyle = c || INK; x.lineWidth = w || 4; x.stroke(p); };
    const dots = (() => { const c = document.createElement('canvas'); c.width = c.height = 12; const q = c.getContext('2d'); q.fillStyle = '#1c0a30'; [[3, 3], [9, 9]].forEach(a => { q.beginPath(); q.arc(a[0], a[1], 2.5, 0, 7); q.fill(); }); const t = x.createPattern(c, 'repeat'); t.setTransform(new DOMMatrix().scale(.5)); return t; })();
    /* Luce da sinistra: ombra piena sul bordo destro, poi una fascia di retino. */
    const shade = (p, dx, dy, a) => { const f = (k, st0, al) => { const q = new Path2D(); q.rect(-60, -60, 420, 520); q.addPath(p, new DOMMatrix().translate(-dx * k, -dy * k)); x.save(); x.clip(p); x.globalAlpha = al; x.fillStyle = st0; x.fill(q, 'evenodd'); x.restore(); }; f(2, dots, (a || .3) * .95); f(1, '#2a0c46', a || .3); };
    const shine = (p, dx, dy) => { const q = new Path2D(); q.rect(-60, -60, 420, 520); q.addPath(p, new DOMMatrix().translate(dx, dy)); x.save(); x.clip(p); x.globalAlpha = .28; x.fillStyle = '#fff6d8'; x.fill(q, 'evenodd'); x.restore(); };
    const solid = (p, c, w, sx, sy, a) => { x.fillStyle = c; x.fill(p); shade(p, sx === undefined ? 9 : sx, sy === undefined ? 4 : sy, a); stroke(p, w); };
    const flip = f => { f(1); x.save(); x.translate(300, 0); x.scale(-1, 1); f(-1); x.restore(); };
    x.translate(0, 12 - (r.altezza || 0) * 5);

    const sh = { snello: 88, normale: 98, muscoloso: 112, robusto: 116, gigante: 126, donna: 74, donna_forte: 90 }[r.corpo || 'normale'], ar = { snello: 20, normale: 23, muscoloso: 29, robusto: 30, gigante: 34, donna: 15, donna_forte: 20 }[r.corpo || 'normale'], wa = big ? sh * .86 : fem ? sh * .66 : sh * .72;
    const w2 = H.dove2 || 'punte', long = st.back || st.tail || st.pigtails || st.braids;
    const hairFill = (p, c2y, deep) => { x.fillStyle = hc; x.fill(p); if (H.colore2) { x.save(); x.clip(p); x.fillStyle = H.colore2; if (w2 === 'meta') x.fillRect(150, -60, 300, 560); else if (w2 === 'ciuffo') x.fillRect(100, -60, 100, 165); else if (w2 === 'radici') x.fillRect(-60, -60, 420, 120); else if (long) { x.beginPath(); x.moveTo(-60, 500); for (let i = -60; i <= 360; i += 15) x.lineTo(i, c2y + (i / 15 % 2 ? 13 : -9)); x.lineTo(360, 500); x.fill(); } else { x.beginPath(); x.moveTo(-60, -60); for (let i = -60; i <= 360; i += 12) x.lineTo(i, 64 + (i / 12 % 2 ? 9 : -6)); x.lineTo(360, -60); x.fill(); } x.restore(); } shade(p, deep || 12, 4, .36); };
    const strands = (p, list, w) => { x.save(); x.clip(p); const c = lum(hc) < 60 ? mix(hc, '#9a8ab8', .42) : mix(hc, '#2a0c2a', .45); list.forEach(q => stroke(P(curve(q)), w || 2.2, c)); x.restore(); };
    const wob = st.back ? st.back[2] : 0;

    /* Dietro */
    if (M && M.frange) flip(s => [0, 1, 2].forEach(i => solid(P(curve([[88, 130], [62 - i * 13, 190], [70 - i * 16, 262], [46 - i * 12, 330], [58 - i * 12, 334], [88 - i * 12, 262], [84 - i * 8, 190], [98, 150]], true)), M.colore2 || M.colore, 3.4)));
    if (!full && st.back) {
      const [bw, bb] = st.back, yb = bb > 38 ? 300 + (bb - 41) * 9 : fy(bb) + 6, w = bw * FX + (wob ? 12 : 6), L = [], R = [], one = st.onesided;
      for (let i = 0; i <= 7; i++) { const t = i / 7, y = 96 + (yb - 96) * t, k = Math.sin(t * 2.6 + .3) * 10 - Math.pow(1 - Math.min(1, t * 2.6), 2) * 30 + (wob ? Math.sin(t * 15) * 6 * wob * Math.min(1, t * 3) : 0); L.push([150 - (one ? 40 : w + k), y]); R.push([150 + w + k, y]); }
      const tips = []; for (let i = 0; i <= 8; i++) tips.push([R[7][0] + (L[7][0] - R[7][0]) * i / 8, yb + (i % 2 ? 20 : 4) * (st.ropes ? .6 : 1)]);
      const p = P(curve([[150, 52]].concat(R, tips.slice(1, 8), L.reverse()), true)); hairFill(p, 268, 20); const s = []; for (let i = 0; i < 13; i++) { const a = 150 - w + i * w / 6; s.push([[150 + (a - 150) * .75, 90], [a + (wob ? 6 : 0), 180], [a - (wob ? 7 : 0), 250], [a + (wob ? 5 : 2), yb + 20]]); } strands(p, s, st.ropes ? 4 : 2.2); stroke(p, 5);
    }
    if (!full && st.tail) { const a = st.tail === 'alta', p = P(curve(a ? [[176, 46], [216, 22], [252, 48], [262, 118], [250, 196], [266, 282], [240, 300], [222, 240], [224, 160], [214, 96], [190, 74]] : [[204, 190], [232, 196], [250, 236], [244, 292], [254, 352], [226, 362], [208, 306], [212, 252], [198, 222]], true)); hairFill(p, a ? 200 : 290); strands(p, a ? [[[200, 50], [236, 90], [238, 180], [250, 280]], [[214, 44], [250, 110], [244, 200]]] : [[[218, 210], [230, 280], [238, 350]], [[226, 210], [240, 270], [246, 330]]]); stroke(p, 4.5); }
    if (!full && st.pigtails) flip(s => { const q = P(curve([[84, 88], [50, 62], [22, 88], [18, 150], [34, 206], [22, 240], [58, 222], [66, 170], [64, 128], [88, 112]], true)); x.fillStyle = H.colore2 && w2 === 'meta' && s < 0 ? H.colore2 : hc; x.fill(q); shade(q, 9, 4); strands(q, [[[70, 90], [42, 110], [44, 200]], [[78, 100], [54, 130], [50, 190]]]); stroke(q, 4.5); solid(P('M82 82a11 13 0 1 0 1 26a10 12 0 1 0-1-26'), '#e04080', 3.4); });
    if (!full && st.bun) { const p = P('M150 18a30 24 0 1 0 .1 0'); hairFill(p, 0); strands(p, [[[126, 36], [150, 24], [174, 36]], [[124, 48], [150, 40], [176, 50]]]); stroke(p, 4.5); }
    if (X('piume')) for (let i = 0; i < 16; i++) { const a = i / 15; solid(P(`M${30 + a * 240} ${262 - Math.sin(a * 3.14) * 46}m-26 0a26 26 0 1 0 52 0a26 26 0 1 0-52 0`), XC('piume', '#f0f0f8'), 3.4, 7, 5, .18); }
    if (top === 'mantello') solid(P(`M${150 - sh - 24} 268Q20 330 4 420L296 420Q280 330 ${150 + sh + 24} 268Z`), S.colore2 || S.colore || '#202028', 5);

    /* Corpo */
    const u = sh / 11.5, L = { u, tk: u * .95, sh, hi: wa * .92, ar: ar * .95, ax: sh + ar * .2, lx: 30, yS: 258, yW: 408, yC: 440, yK: 560, yB: 600, yF: 700, yH: 440 }, c = { skin, fem, beard: bc };
    const paint = (p, only) => { const q = document.createElement('canvas'); q.width = 360 * K; q.height = 460 * K; const z = q.getContext('2d'); z.scale(K, K); z.translate(180, 0); clothes(z, r, c, L, only); x.save(); x.clip(p); x.drawImage(q, -30, 0, 360, 460); x.restore(); };
    const nk = fem ? 24 : big ? 48 : r.corpo === 'muscoloso' ? 44 : 38, neck = P(`M${150 - nk} 180L${150 - nk - 3} 252Q150 290 ${150 + nk + 3} 252L${150 + nk} 180Z`);
    const torso = P(curve([[150 - nk, 236], [150 - sh * .62, 250], [150 - sh * .9, 266], [150 - sh * .94, 306], [150 - (sh + wa) * .5, 356], [150 - wa, 420, 1], [150 + wa, 420, 1], [150 + (sh + wa) * .5, 356], [150 + sh * .94, 306], [150 + sh * .9, 266], [150 + sh * .62, 250], [150 + nk, 236]], true, .14)); x.fillStyle = skin; x.fill(torso); paint(torso); shade(torso, 16, 3); stroke(torso, 5);
    const armPts = s => [[150 - s * sh * .7, 251], [150 - s * (sh + ar * .35), 260], [150 - s * (sh + ar * 1.02), 290], [150 - s * (sh + ar * .98), 332], [150 - s * (sh + ar * .7), 376], [150 - s * (sh + ar * .78), 430, 1], [150 - s * (sh - ar * .78), 430, 1], [150 - s * (sh - ar * .72), 356], [150 - s * (sh - ar * .5), 312], [150 - s * (sh - ar * .5), 280]];
    [1, -1].forEach(s => { const q = armPts(s), p = P(curve(q, true)); x.fillStyle = skin; x.fill(p); paint(p, 'braccia'); shade(p, s > 0 ? 9 : 14, 4); stroke(P(curve([[150 - s * nk, 240]].concat(q.slice(0, 6)))), 5); stroke(P(curve([[150 - s * (sh - ar * .78), 430], [150 - s * (sh - ar * .72), 356], [150 - s * (sh - ar * .46), 306], [150 - s * (sh - ar * .1), 286]])), 4.4); });
    if (!fem && top === 'nudo') { stroke(P(`M${150 - sh * .78} 316Q${150 - sh * .4} 342 148 326Q${150 + sh * .4} 342 ${150 + sh * .78} 316`), 3.4, mix(skin, '#3a1030', .55)); stroke(P('M149 274L149 400'), 2.8, mix(skin, '#3a1030', .45)); }
    if (fem && !/mantello|maglietta|giacca_chiusa/.test(top)) stroke(P(`M${150 - sh * .72} 318Q${150 - sh * .36} 338 149 322Q${150 + sh * .36} 338 ${150 + sh * .72} 318`), 2.8, 'rgba(23,15,28,.55)');
    x.fillStyle = skin; x.fill(neck); if ((r.tatuaggi || []).includes('collo')) { x.save(); x.clip(neck); stroke(P(curve([[120, 246], [134, 226], [150, 244], [168, 224], [184, 246]])), 4, '#22283f'); stroke(P('M150 226L158 238L171 238L161 246L165 258L150 250Z'), 3, '#22283f'); x.restore(); }
    x.save(); x.clip(neck); x.globalAlpha = .42; x.fillStyle = '#2a0c46'; x.fill(P('M90 180H210V232Q160 252 104 226Z')); x.restore(); stroke(P(`M${150 - nk} 196L${150 - nk - 1} 242M${150 + nk} 196L${150 + nk + 1} 242`), 5); if (!fem) stroke(P('M122 262Q138 268 146 276M178 262Q162 268 154 276'), 3, mix(skin, '#3a1030', .6));
    if (top === 'mantello') flip(() => solid(P(`M150 284L${150 - nk} 238L${150 - sh - 26} 272Q${150 - sh - 24} 306 ${150 - sh + 10} 312Z`), S.colore || '#202028', 5));
    const beads = (k, rr, col, y0, dy) => { for (let i = 0; i <= k; i++) { const a = i / k * 3.14, q = P(`M${150 - Math.cos(a) * nk * 1.55} ${y0 + Math.sin(a) * dy}m${-rr} 0a${rr} ${rr} 0 1 0 ${rr * 2} 0a${rr} ${rr} 0 1 0 ${-rr * 2} 0`); solid(q, col, rr > 6 ? 3 : 1.8, 3, 2, .3); } };
    if (X('collana')) beads(18, 4.4, XC('collana', '#f0c030'), 248, 70); if (X('ula_fala')) beads(12, 10, XC('ula_fala', '#c01820'), 244, 76);
    if (X('bretelle') === 2) beads(1, 1, INK, 0, 0);

    /* Testa */
    const shape = r.testa || (fem ? 'ovale' : 'tonda'), cw = (fem ? 57 : shape === 'squadrata' ? 64 : 61) * (big ? 1.04 : 1), jw = fem ? 42 : shape === 'squadrata' ? 56 : 49, chw = fem ? 14 : shape === 'squadrata' ? 30 : 23, chin = fem ? 226 : 233;
    const head = P(curve([[150, 60], [150 - cw * .74, 76], [150 - cw, 122], [150 - cw * .98, 164], [150 - jw, 204], [150 - chw, chin - 3], [150, chin], [150 + chw, chin - 3], [150 + jw, 204], [150 + cw * .98, 164], [150 + cw, 122], [150 + cw * .74, 76]], true));
    const covered = st.back && !/lungo_dietro|rasatura|bagnato/.test(H.stile || '');
    if (!full && !covered) flip(s => { if (H.stile === 'rasatura' && s < 0) return; solid(P(curve([[150 - cw + 4, 146], [150 - cw - 12, 138], [150 - cw - 14, 158], [150 - cw - 6, 182], [150 - cw + 6, 184]], true)), skin, 4, 3, 2); stroke(P(`M${150 - cw - 7} 150Q${150 - cw - 2} 160 ${150 - cw - 5} 172`), 2.4, mix(skin, '#3a1030', .6)); });
    if (X('orecchini')) flip(() => solid(P(`M${150 - cw - 6} 190m-7 0a7 7 0 1 0 14 0a7 7 0 1 0-14 0`), XC('orecchini', '#f0c030'), 2.6, 2, 2));
    x.fillStyle = skin; x.fill(head); const fc = document.createElement('canvas'); fc.width = 300 * K; fc.height = 400 * K; const fz = fc.getContext('2d'); fz.scale(K, K); fz.translate(150, 62 - 7.4 * FY); fz.scale(FX, FY); face(fz, r, c, 'base'); x.save(); x.clip(head); x.drawImage(fc, 0, 0, 300, 400); x.restore(); shade(head, 13, 5, .28);
    const face0 = new Path2D(head);
    const B = r.barba, bs = B && B.stile, line0 = mix(skin, '#3a0c26', .72);
    if (B && (!full || /lunga|piena/.test(bs))) {
      const jl = (th, ch) => `M${150 - cw - 2} 148Q${150 - cw + 6} 176 ${150 - th} 196Q${150 - th * .6} 190 ${150 - 24} 186Q150 176 174 186Q${150 + th * .6} 190 ${150 + th} 196Q${150 + cw - 6} 176 ${150 + cw + 2} 148L${150 + cw + 4} 190Q${150 + jw + 4} 226 ${150 + chw + 4} ${chin + ch}Q150 ${chin + ch + 7} ${150 - chw - 4} ${chin + ch}Q${150 - jw - 4} 226 ${150 - cw - 4} 190Z`;
      const mouth = 'M129 203Q150 196 171 203Q166 214 150 215Q134 214 129 203Z', F = { ombra: jl(38, 0), corta: jl(40, 4) + mouth, piena: jl(36, 20) + mouth, lunga: `M${150 - cw - 2} 148Q${150 - cw + 6} 176 112 194Q128 188 126 186Q150 176 174 186Q172 188 188 194Q${150 + cw - 6} 176 ${150 + cw + 2} 148L${150 + cw + 6} 196Q206 262 176 312Q164 334 150 338Q136 334 124 312Q94 262 ${150 - cw - 6} 196Z` + mouth, pizzetto: 'M120 190Q150 178 180 190Q184 216 172 240Q150 252 128 240Q116 216 120 190Z' + mouth, baffi: 'M114 202Q126 184 150 187Q174 184 186 202Q166 196 150 198Q134 196 114 202Z', manubrio: 'M118 196Q130 184 150 187Q170 184 182 196L184 240L170 240L168 204Q150 196 132 204L130 240L116 240Z', mosca: 'M143 217Q150 220 157 217L153 234Q150 237 147 234Z', basette: `M${150 - cw - 1} 136L${150 - cw + 13} 140L${150 - cw + 20} 192L${150 - cw + 4} 188ZM${150 + cw + 1} 136L${150 + cw - 13} 140L${150 + cw - 20} 192L${150 + cw - 4} 188Z` };
      const p = P(F[bs]); x.save(); if (!/lunga|piena/.test(bs)) x.clip(head); if (bs === 'ombra') { x.globalAlpha = .34; x.fillStyle = bc; x.fill(p); x.restore(); } else { x.fillStyle = bc; x.fill(p, 'evenodd'); x.save(); x.clip(p, 'evenodd'); const k = lum(bc) < 60 ? mix(bc, '#9a8ab8', .4) : mix(bc, '#2a0c2a', .5); for (let i = -9; i <= 9; i++) for (let j = 0; j < (bs === 'lunga' ? 7 : 4); j++) stroke(P(`M${150 + i * 7 + (j % 2) * 3.5} ${190 - Math.abs(i) * 2 + j * 17}q${i * .5} 5 ${i * .2} 9`), 1.6, k); x.globalAlpha = .34; x.fillStyle = '#2a0c46'; x.fillRect(170, 130, 90, 240); x.restore(); stroke(p, 2.8, mix(bc, INK, .7)); x.restore(); }
    }
    stroke(head, 5);
    // Occhi
    const O = r.occhi || {}, ey = 156, ex = fem ? 27 : 27, ew = fem ? 15.5 : 14, eh = fem ? 9 : 6.6, pale = r.pittura && /bianca|demone|occhi/.test(r.pittura.tipo);
    if (O.trucco && !full) flip(() => { x.fillStyle = O.trucco; x.globalAlpha = .82; x.fill(P(`M${150 - ex - ew - 7} 146Q${150 - ex} 128 ${150 - ex + ew + 2} 154Q${150 - ex} 172 ${150 - ex - ew - 2} 160Z`)); x.globalAlpha = 1; });
    flip(s => {
      const cx = 150 - ex, e = P(`M${cx + ew} ${ey + 2}Q${cx + 2} ${ey - eh * 1.7} ${cx - ew} ${ey - 2}Q${cx - 2} ${ey + eh * 1.25} ${cx + ew} ${ey + 2}Z`); x.fillStyle = '#fdfaf4'; x.fill(e);
      if (!O.bianchi) { x.save(); x.clip(e); const ix = cx + (s > 0 ? 3 : -3), ir = fem ? 7.4 : 6.2; x.fillStyle = lum(skin) < 110 ? '#4a2a16' : lum(hc) > 130 ? '#3f86b8' : '#5a3a20'; x.beginPath(); x.arc(ix, ey - 1, ir, 0, 7); x.fill(); x.fillStyle = INK; x.beginPath(); x.arc(ix, ey - 1, ir * .55, 0, 7); x.fill(); x.fillStyle = '#fff'; x.beginPath(); x.arc(ix + (s > 0 ? -2.4 : 2.4), ey - 4, 1.9, 0, 7); x.fill(); x.fillStyle = 'rgba(42,12,70,.25)'; x.fillRect(cx - 20, ey - 14, 40, 9); x.restore(); }
      stroke(P(`M${cx + ew} ${ey + 2}Q${cx + 2} ${ey - eh * 1.7} ${cx - ew - 1} ${ey - 2}`), fem ? 4.4 : 3.8); if (O.bianchi) return; if (!fem) stroke(P(`M${cx + ew * .6} ${ey + 6}Q${cx} ${ey + 10} ${cx - ew * .7} ${ey + 5}`), 1.8, line0); else stroke(P(`M${cx + ew * .5} ${ey + 7}Q${cx} ${ey + 9.5} ${cx - ew * .8} ${ey + 3}`), 1.6, line0);
      if ((O.ciglia === undefined ? fem : O.ciglia) && !full) stroke(P(`M${cx - ew} ${ey - 2}l-8 -6M${cx - ew + 4} ${ey - 7}l-6 -7`), 3);
    });
    if (!full && O.sopracciglia !== 'nessuna' && !(r.pittura && /bianca|demone/.test(r.pittura.tipo))) { const k = O.sopracciglia || (fem ? 'sottili' : 'normali'), bcx = lum(bc) > 150 ? mix(bc, '#6a3a10', .55) : mix(bc, INK, .35), w = { folte: 10, sottili: 4.4 }[k] || 7.4, an = k === 'arrabbiate' ? 8 : 0; flip(s => { const up = k === 'alzata' && s < 0 ? 10 : 0; stroke(P(`M136 ${141 + an - up}Q122 ${130 + an * .2 - up} 102 ${137 - an * .5 - up}`), w, bcx); }); if (an) stroke(P('M145 138L147 146M155 138L153 146'), 2.2, line0); }
    if (!full) { stroke(P(fem ? 'M145 184Q150 188 156 183' : 'M155 150Q160 170 164 180Q163 187 155 187M145 187Q140 186 139 181'), fem ? 2.6 : 3.2, line0); if (!fem) stroke(P(`M118 176Q114 188 118 197M182 176Q186 188 182 197`), 2, mix(skin, '#3a0c26', .35)); }
    if (!M || M.tipo !== 'chiusa') {
      const lip = r.rossetto || (fem ? mix(skin, '#c8283c', .6) : null), b = r.bocca || 'seria', my = 205;
      if (b === 'seria' || (b === 'rossetto') || (b === 'nessuna')) { if (lip) { const q = P(`M130 ${my}Q142 ${my - 8} 150 ${my - 4}Q158 ${my - 8} 170 ${my}Q150 ${my + 15} 130 ${my}Z`); x.fillStyle = lip; x.fill(q); stroke(q, 2); stroke(P(`M130 ${my}Q150 ${my + 3} 170 ${my}`), 2.4); } else { stroke(P(`M130 ${my + 1}Q150 ${my - 3} 170 ${my + 1}`), 3.6); stroke(P(`M141 ${my + 10}Q150 ${my + 12} 159 ${my + 10}`), 2.2, line0); } }
      if (b === 'sorriso') { const q = P(`M126 ${my - 5}Q150 ${my} 174 ${my - 5}Q168 ${my + 15} 150 ${my + 15}Q132 ${my + 15} 126 ${my - 5}Z`); x.fillStyle = '#5a1424'; x.fill(q); x.save(); x.clip(q); x.fillStyle = '#fff'; x.fillRect(120, my - 8, 60, 13); x.restore(); stroke(q, lip ? 4.2 : 3, lip || INK); if (lip) stroke(q, 1.4); stroke(P(`M121 ${my - 8}Q124 ${my - 5} 125 ${my - 2}M179 ${my - 8}Q176 ${my - 5} 175 ${my - 2}`), 2.4); }
      if (b === 'ghigno') { stroke(P(`M132 ${my + 3}Q154 ${my + 5} 173 ${my - 6}`), 3.8, lip || INK); stroke(P(`M175 ${my - 11}Q178 ${my - 6} 175 ${my - 1}`), 2.4); }
      if (b === 'urlo') { const q = P(`M130 ${my - 6}Q150 ${my - 12} 170 ${my - 6}Q174 ${my + 18} 150 ${my + 20}Q126 ${my + 18} 130 ${my - 6}Z`); x.fillStyle = '#5a1424'; x.fill(q); x.save(); x.clip(q); x.fillStyle = '#fff'; x.fillRect(120, my - 12, 60, 11); x.fillStyle = '#e0647c'; ell(x, 150, my + 19, 14, 7); x.fill(); x.restore(); stroke(q, 3.4, lip || INK); }
      if (b === 'lingua') { const q = P(`M128 ${my - 3}Q150 ${my + 3} 172 ${my - 3}Q164 ${my + 10} 150 ${my + 10}Q136 ${my + 10} 128 ${my - 3}Z`); x.fillStyle = '#5a1424'; x.fill(q); stroke(q, 3, lip || INK); const t = P(`M141 ${my + 3}Q140 ${my + 23} 150 ${my + 24}Q160 ${my + 23} 159 ${my + 3}Z`); x.fillStyle = '#ea6684'; x.fill(t); stroke(t, 2.8); stroke(P(`M150 ${my + 6}L150 ${my + 15}`), 1.8, '#a02c4c'); }
    }
    if ((r.tatuaggi || []).includes('viso')) stroke(P('M196 176l6 0M196 184l4 0'), 3, '#22283f');

    /* Capelli davanti */
    if (!full) {
      if (st.shade) { x.save(); x.clip(head); x.globalAlpha = .42; x.fillStyle = hc; x.fill(P(curve([[80, 50], [220, 50], [216, 138], [196, 108], [172, 92], [150, 90], [128, 92], [104, 108], [84, 138]], true))); x.restore(); }
      if (st.fade || st.mohawk || st.onesided) { x.save(); x.clip(head); x.globalAlpha = .5; x.fillStyle = hc; flip(s => { if (st.onesided && s < 0) return; x.fill(P(`M60 40H120L112 92Q96 104 ${150 - cw + 9} 148H60Z`)); }); x.restore(); }
      if (st.lock) { const yb = 268 + (st.lock[2] - 41) * 10; flip(s => { if (st.onesided && s > 0) return; const w = (st.lock[1] - st.lock[0]) * 7, a = 150 - cw - 1, wv = (wob || 0) * 7, p = P(curve([[a + 9, 118], [a + 2, 168], [a + 7 + wv, 210], [a + 9 - wv, 250], [a + 15 + wv * .5, yb - 8], [a - 2, yb + 24], [a - w * .6, yb], [a - w - wv, yb + 16], [a - w * .96 - wv, 236], [a - w * .7, 180], [a - 10, 124]], true)); const sw = H.colore2 && w2 === 'meta'; x.fillStyle = sw && s < 0 ? H.colore2 : hc; x.fill(p); if (H.colore2 && !sw && w2 === 'punte') { x.save(); x.clip(p); x.fillStyle = H.colore2; x.beginPath(); x.moveTo(-60, 500); for (let i = -60; i <= 200; i += 11) x.lineTo(i, 236 + (i / 11 % 2 ? 11 : -8)); x.lineTo(200, 500); x.fill(); x.restore(); } shade(p, 7, 3, .3); const t = []; for (let i = 1; i < 4; i++) t.push([[a - i * 2, 130], [a - w * i * .26, 190], [a - w * i * .26 + wv, 232], [a - w * i * .25, yb + 10]]); strands(p, t, st.ropes ? 4 : 2.2); stroke(p, 4.6); }); }
      if (st.line) {
        const up = st.up * 6.4, wd = (st.wide || 0) * FX, th = st.fade ? cw - 2 : cw + 3 + Math.max(0, wd) * .9, side = fy(st.side || 15), hl = [], out = [], low = 9, thin = st.fade;
        for (let d = -13; d <= 13; d += 2) hl.push([150 + d * FX * cw / 61, fy(line(st.line, Math.abs(d))) + low + (st.sweep ? d * .9 : 0) + (st.spikes ? (((d + 13) / 2) % 2 ? 15 : -7) : 0)]);
        const sd = st.lock ? 148 : Math.max(side, 118), N = 14; for (let i = 0; i <= N; i++) { const a = Math.PI * i / N, c0 = Math.cos(a), q = Math.sin(a); let rx = th, ry = thin ? 56 + up * .55 : 62 + up; const sq = thin ? 3.2 : 2.5, l = Math.pow(Math.pow(Math.abs(c0), sq) + Math.pow(q, sq), -1 / sq); let px0 = 150 + c0 * l * rx, py = 118 - q * l * ry; if (st.sweep) { py -= q * 9 + Math.max(0, c0) * q * 20; px0 += q * 8; } if (st.curly) { const k = i % 2 ? 1.07 : .97; px0 = 150 + (px0 - 150) * k; py = 118 + (py - 118) * k; } if (st.spikes && q > .2) { const k = i % 2 ? 1.2 : .93; px0 = 150 + (px0 - 150) * (1 + (k - 1) * .6); py = 118 + (py - 118) * k; out.push([px0, py, 1]); continue; } out.push([px0, py]); }
        let pts; const inner = cw - 9, oneL = st.onesided;
        if (thin) pts = hl.filter(q => Math.abs(q[0] - 150) < cw - 4).concat(out.filter(q => q[1] < 108)); else pts = [[150 - inner - 2, sd]].concat(hl.slice(1, -1), [[150 + inner + 2, sd], [150 + th - 1, sd - 4]], out, [[150 - th + 1, sd - 4]]);
        if (oneL) pts = hl.filter(q => q[0] > 122).concat([[150 + inner + 2, sd], [150 + th - 1, sd - 4]], out.filter(q => q[0] > 120));
        const p = P(curve(pts, true, .15)); hairFill(p, 268, 12);
        const s = []; if (st.rows) for (let i = -5; i <= 5; i++) s.push([[150 + i * 11, 118], [150 + i * 9, 80], [150 + i * 5, 46]]); else if (st.ropes) for (let i = -7; i <= 7; i++) s.push([[150 + i * 10, 150], [150 + i * 8.6, 90], [150 + i * 3, 40]]); else if (st.curly) { for (let i = 0; i < 26; i++) { const a = 92 + (i * 37) % 118, b = 30 + (i * 23) % 84; s.push([[a, b], [a + 7, b - 5], [a + 11, b + 3], [a + 5, b + 8]]); } } else if (st.sweep) for (let i = 0; i < 6; i++) s.push([[100 + i * 6, 106 - i * 9], [150, 72 - i * 7], [214 - i * 4, 74 - i * 8]]); else if (st.slick) for (let i = -5; i <= 5; i++) s.push([[150 + i * 12, 128 - Math.abs(i) * 1], [150 + i * 11, 84], [150 + i * 5, 40]]); else for (let i = -4; i <= 4; i++) s.push([[150 + i * 14, 122], [150 + i * 13 + 4, 88], [150 + i * 7, 52]]);
        strands(p, s, st.ropes || st.rows ? 4 : 2.4); x.save(); x.clip(p); stroke(P(`M${112} ${82 - up * .7}Q134 ${62 - up * .9} 162 ${64 - up * .9}`), 7, mix(hc, '#ffffff', lum(hc) < 60 ? .26 : .5)); x.restore(); stroke(p, 5);
      }
      if (st.mohawk) { const h = st.mohawk * 9, w = st.mohawk > 5 ? 19 : 34, p = P(curve([[150 - w, 104], [150 - w * 1.1, 62 - h * .5], [150 - w * .5, 50 - h], [150 + w * .5, 50 - h], [150 + w * 1.1, 62 - h * .5], [150 + w, 104], [150, 112]], true)); hairFill(p, 0); strands(p, [-1, 0, 1].map(i => [[150 + i * w * .5, 108], [150 + i * w * .6, 40]])); stroke(p, 5); }
      if (st.top && st.ropes) for (let i = 0; i < 8; i++) { const a = -1.3 + i * .37, p = P(curve([[150 + a * 20, 54], [150 + Math.sin(a) * 56, 26 - Math.cos(a) * 30], [150 + Math.sin(a) * 84, 36 - Math.cos(a) * 26], [150 + Math.sin(a) * 66, 40 - Math.cos(a) * 14], [150 + a * 30, 62]], true)); hairFill(p, 0); stroke(p, 3.8); }
      if (st.braids) flip(() => { for (let i = 0; i < 9; i++) solid(P(`M${150 - cw - 2 - i * .8} ${170 + i * 17}m-12 0a12 11 0 1 0 24 0a12 11 0 1 0-24 0`), hc, 3, 4, 2); });
      if (st.tail === 'bassa') solid(P('M206 196a9 11 0 1 0 .1 0'), '#18181c', 3);
    }

    /* Accessori */
    if (X('occhiali_sole') || X('occhiali')) { const sun = X('occhiali_sole'), col = XC('occhiali_sole', '#1a1420'); flip(s => { const q = P('M143 146Q122 140 94 146Q92 172 112 177Q136 178 143 146Z'); x.fillStyle = sun ? col : 'rgba(210,235,255,.35)'; x.fill(q); if (sun) { x.save(); x.clip(q); x.globalAlpha = .5; x.fillStyle = '#fff'; x.fill(P(s > 0 ? 'M104 140L120 140L106 180L92 180Z' : 'M132 140L140 140L122 180L112 180Z')); x.restore(); } stroke(q, sun ? 4.4 : 4); stroke(P(`M94 150L${150 - cw - 2} 146`), 4); }); stroke(P('M143 150Q150 145 157 150'), 4.4); }
    if (X('benda')) { solid(P('M160 138Q182 134 198 144Q198 172 178 174Q160 168 160 138Z'), XC('benda', '#141018'), 3); stroke(P('M84 106L164 140M196 146L212 150'), 5); }
    const upH = (st.up || 0) * 4, wr = cw + 5 + Math.max(0, st.wide || 0) * 3.4;
    if (X('bandana')) { const cc = XC('bandana', '#c02030'), p = P(`M${150 - wr} 124Q${150 - wr - 2} ${46 - upH} 150 ${44 - upH}Q${150 + wr + 2} ${46 - upH} ${150 + wr} 124Q150 92 ${150 - wr} 124Z`); x.fillStyle = cc; x.fill(p); x.save(); x.clip(p); x.fillStyle = '#fff'; for (let i = 0; i < 26; i++) { x.beginPath(); x.arc(90 + (i % 7) * 20 + (i / 7 & 1) * 10, 54 + (i / 7 | 0) * 17, 3.2, 0, 7); x.fill(); } x.restore(); shade(p, 11, 4); stroke(p, 5); }
    if (X('fascia')) solid(P(`M${150 - wr} 100Q150 78 ${150 + wr} 100L${150 + wr} 124Q150 100 ${150 - wr} 124Z`), XC('fascia', '#c02030'), 4.4);
    if (X('cappello')) { const cc = XC('cappello', '#c02030'); solid(P(`M${150 - wr} 108Q${150 - wr} ${24 - upH * .5} 150 ${24 - upH * .5}Q${150 + wr} ${24 - upH * .5} ${150 + wr} 108Z`), cc, 5); solid(P(`M${150 - wr - 2} 108Q150 74 ${150 + wr + 2} 108Q${150 + wr + 4} 126 ${150 + wr - 14} 124Q150 104 ${150 - wr + 14} 124Q${150 - wr - 4} 126 ${150 - wr - 2} 108Z`), mix(cc, '#000000', .2), 5); }
    if (X('cowboy')) { const cc = XC('cowboy', '#3a2418'); solid(P('M104 92Q104 14 130 18Q150 28 170 18Q196 14 196 92Z'), cc, 5); solid(P('M30 74Q90 104 150 94Q210 104 270 74Q262 122 150 116Q38 122 30 74Z'), cc, 5); }
    if (X('cilindro')) { const cc = XC('cilindro', '#18181c'); solid(P('M100 94L92 -4Q150 -18 208 -4L200 94Z'), cc, 5); solid(P('M60 92Q150 74 240 92Q236 110 150 106Q64 110 60 92Z'), cc, 5); }
    if (X('corona')) solid(P(`M${150 - wr + 8} 82L${150 - wr - 2} 20L112 50L130 4L150 42L170 4L188 50L${150 + wr + 2} 20L${150 + wr - 8} 82Q150 64 ${150 - wr + 8} 82Z`), XC('corona', '#f0c030'), 5);
    if (X('cerchietto')) stroke(P(`M${150 - wr} 150Q${150 - wr} ${40 - upH} 150 ${40 - upH}Q${150 + wr} ${40 - upH} ${150 + wr} 150`), 10, XC('cerchietto', '#e04080'));
    if (M && M.corna) flip(() => solid(P('M104 84Q70 66 66 10Q92 40 128 62Z'), M.colore2 || '#f0f0f0', 4.6));
    return cv;
  }
  window.ZWFIG = { canvas };
})();
