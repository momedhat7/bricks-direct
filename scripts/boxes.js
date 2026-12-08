/* Did anything move that should not have? Records the box of every Bricks element at several widths,
   then compares two recordings. Animations are paused at their start so marquees and sliders hold still.

   node boxes.js record <url> <out.json> [widths=375,768,1024,1440,1920]
   node boxes.js compare <before.json> <after.json> [tolerance-px=0.5]

   Take "before" ahead of the change and "after" once it is saved; the compare lists every element whose box
   changed by more than the tolerance, per width. Anything listed that you did not intend is a regression.
   Env: CHROME, PUPPETEER, BLOCK (regex of request URLs to block, e.g. third-party widgets that count views). */
const fs = require('fs');
const [mode, a, c, d] = process.argv.slice(2);

if (mode === 'compare') {
  const A = JSON.parse(fs.readFileSync(a)); const B = JSON.parse(fs.readFileSync(c)); const tol = +(d || 0.5);
  let n = 0;
  for (const w of Object.keys(B)) {
    if (!A[w]) { console.log(`${w}: not in the first recording`); continue; }
    const rows = [];
    for (const id of new Set([...Object.keys(A[w]), ...Object.keys(B[w])])) {
      const x = A[w][id]; const y = B[w][id];
      if (!x || !y) { rows.push(`  ${id} ${!x ? 'added' : 'removed'}`); continue; }
      const dx = y.map((v, i) => +(v - x[i]).toFixed(1));
      if (dx.some((v) => Math.abs(v) > tol)) rows.push(`  ${id} [${x[4]}] moved x${dx[0]} y${dx[1]} w${dx[2]} h${dx[3]}`);
    }
    n += rows.length;
    console.log(`${w}px: ${rows.length ? rows.length + ' changed' : 'no change'}`); rows.slice(0, 60).forEach((r) => console.log(r));
    if (rows.length > 60) console.log(`  ... and ${rows.length - 60} more`);
  }
  process.exit(n ? 1 : 0);
}

if (mode !== 'record' || !a || !c) { console.error('usage: node boxes.js record <url> <out.json> [widths] | compare <a.json> <b.json> [tol]'); process.exit(1); }
const puppeteer = require(process.env.PUPPETEER || (() => { try { return require.resolve('puppeteer'); } catch { return process.env.HOME + '/node_modules/puppeteer'; } })());
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true, ignoreHTTPSErrors: true, args: ['--no-sandbox', '--hide-scrollbars'] });
  const out = {};
  for (const w of (d || '375,768,1024,1440,1920').split(',').map(Number)) {
    const p = await b.newPage();
    if (process.env.BLOCK) { const re = new RegExp(process.env.BLOCK); await p.setRequestInterception(true); p.on('request', (r) => (re.test(r.url()) ? r.abort() : r.continue())); }
    await p.setViewport({ width: w, height: 900 });
    await p.goto(a, { waitUntil: 'load', timeout: 90000 });
    await p.evaluate(() => document.fonts.ready);
    out[w] = await p.evaluate(() => {
      document.getAnimations().forEach((x) => { try { x.pause(); x.currentTime = 0; } catch { /* finished */ } });
      const o = {};
      for (const el of document.querySelectorAll('[class*="brxe-"], [id^="brxe-"]')) {
        const m = (el.id.match(/^brxe-(\w+)/) || [])[1] || ([...el.classList].find((k) => /^brxe-\w{6}$/.test(k)) || '').slice(5);
        const key = m || el.id || null; if (!key || o[key]) continue;
        const r = el.getBoundingClientRect();
        o[key] = [r.x, r.y + scrollY, r.width, r.height].map((v) => Math.round(v * 10) / 10).concat((el.id && !el.id.startsWith('brxe-') ? '#' + el.id : el.tagName.toLowerCase()));
      }
      return o;
    });
    console.log(w, Object.keys(out[w]).length, 'elements');
    await p.close();
  }
  fs.writeFileSync(c, JSON.stringify(out));
  await b.close();
})();
