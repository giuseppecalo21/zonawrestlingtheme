/* Disegna i personaggi negli stili di prova. Uso: node resa.js stile[,stile] [cartella] [chiavi separate da virgola] [foglio]
 * THREE = percorso di three.js 0.160 (non è nel repository). */
const fs = require('fs'), path = require('path'), { chromium } = require('playwright'), { execFileSync } = require('child_process');
const [styles, dir, keys, sheet] = process.argv.slice(2), root = __dirname, W = { vinile: 288, picchiaduro: 120, figurina: 288 };
(async () => {
  const all = JSON.parse(fs.readFileSync(root + '/../data/characters.json')), list = keys ? keys.split(',') : Object.keys(all);
  const hair = JSON.parse(execFileSync('php', ['-r', 'define("ZW_FANTA_TEST",1);require $argv[1]."/../inc/pixel.php";require $argv[1]."/../inc/parts.php";echo json_encode(zwf_hair_styles());', root]));
  const b = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
  const p = await b.newPage(); p.on('pageerror', e => console.log('ERRORE', e.message)); p.on('console', m => m.type() === 'error' && console.log(m.text().slice(0, 300)));
  await p.route('**/three.js', r => r.fulfill({ contentType: 'text/javascript', body: fs.readFileSync(process.env.THREE) }));
  await p.route('http://zw.test/**', r => { const f = root + new URL(r.request().url()).pathname; if (/three\.js$/.test(f)) return r.fulfill({ contentType: 'text/javascript', body: fs.readFileSync(process.env.THREE) }); r.fulfill({ path: f }); });
  await p.goto('http://zw.test/resa.html'); fs.mkdirSync(dir, { recursive: true });
  for (const s of styles.split(',')) for (const k of list) {
    try { const u = await p.evaluate(([s, r, h, o]) => figura(s, r, h, o), [s, all[k], hair, { w: +process.env.W || W[s], png: !!sheet, belt: process.env.BELT === '1' }]); fs.writeFileSync(path.join(dir, `${s}-${k.replace(/ /g, '-')}.${u.startsWith('data:image/png') ? 'png' : 'webp'}`), Buffer.from(u.split(',')[1], 'base64')); } catch (e) { console.log(s, k, e.message.slice(0, 200)); }
  }
  if (process.env.RING) fs.writeFileSync(path.join(dir, 'ring.webp'), Buffer.from((await p.evaluate(() => ring())).split(',')[1], 'base64'));
  await b.close();
})();
