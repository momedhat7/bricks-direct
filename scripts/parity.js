/* Same design? Records every element inside <main> (its box, about 90 computed styles, ::before and ::after) on one or
   more pages at many widths, then lists what differs between two recordings. Use it to prove that a refactor changed
   nothing visible: custom CSS moved to native controls (bricks native), classes merged, a Bricks update, a cleanup.
   boxes.js compares boxes only; this compares styles too, so it also catches a changed color or font.

   node parity.js record <out.json> <url> [url ...] [--widths=1440,1280,...] [--root=main]
   node parity.js compare <before.json> <after.json> [--page=<part of the url>] [--max=400]

   Record before the change and after it. Elements are matched by their position in the DOM, so a change that wraps or
   moves elements shows those as missing/added: compare those few by hand (their box and styles are in the files).
   The default widths sit on both sides of Bricks' default breakpoints (991, 767, 478) and a laptop step (1199);
   pass --widths with your site's breakpoints (bricks status lists them). Animations and transitions are frozen.
   Equivalent values are not reported: transform none = matrix(1, 0, 0, 1, 0, 0), font names with or without quotes.
   Env: CHROME, PUPPETEER, BLOCK (regex of request URLs to block, e.g. third-party widgets that count views). */
const fs = require('fs');
const argv = process.argv.slice(2);
const flag = (k, d) => { const a = argv.find((x) => x.startsWith(`--${k}=`)); return a ? a.slice(k.length + 3) : d; };
const pos = argv.filter((x) => !x.startsWith('--'));
const [mode, ...rest] = pos;
const WIDTHS = '1440,1280,1200,1199,1100,1024,992,991,820,768,767,600,479,478,414,390,375,360,320';
const PROPS = ['display', 'position', 'top', 'left', 'right', 'bottom', 'z-index', 'float',
  'margin-top', 'margin-right', 'margin-bottom', 'margin-left', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
  'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height', 'box-sizing',
  'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing', 'text-transform', 'text-align',
  'text-decoration-line', 'text-underline-offset', 'text-wrap', 'white-space', 'overflow-wrap', 'word-break', 'color',
  'background-color', 'background-image', 'background-size', 'background-position', 'background-repeat',
  'border-top-width', 'border-right-width', 'border-bottom-width', 'border-left-width', 'border-top-style', 'border-right-style',
  'border-bottom-style', 'border-left-style', 'border-top-color', 'border-right-color', 'border-bottom-color', 'border-left-color',
  'border-top-left-radius', 'border-top-right-radius', 'border-bottom-right-radius', 'border-bottom-left-radius',
  'box-shadow', 'opacity', 'transform', 'overflow-x', 'overflow-y', 'visibility', 'list-style-type', 'object-fit', 'object-position',
  'flex-direction', 'flex-wrap', 'justify-content', 'align-items', 'align-content', 'align-self', 'justify-items', 'justify-self',
  'flex-grow', 'flex-shrink', 'flex-basis', 'order', 'grid-template-columns', 'grid-template-rows', 'grid-column-start', 'grid-column-end',
  'grid-row-start', 'grid-row-end', 'row-gap', 'column-gap', 'counter-reset', 'counter-increment', 'cursor', 'outline-style', 'aspect-ratio'];
const PSEUDO = ['content', 'display', 'position', 'top', 'left', 'width', 'height', 'border-top-width', 'border-top-left-radius',
  'background-image', 'background-color', 'font-family', 'font-size', 'line-height', 'text-align', 'color', 'transform'];

async function record(out, urls) {
  if (!out || !urls.length) usage();
  const puppeteer = require(process.env.PUPPETEER || (() => { try { return require.resolve('puppeteer'); } catch { return process.env.HOME + '/node_modules/puppeteer'; } })());
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true, ignoreHTTPSErrors: true, args: ['--no-sandbox', '--hide-scrollbars'] });
  const p = await b.newPage();
  if (process.env.BLOCK) { const re = new RegExp(process.env.BLOCK); await p.setRequestInterception(true); p.on('request', (r) => (re.test(r.url()) ? r.abort() : r.continue())); }
  const widths = flag('widths', WIDTHS).split(',').map(Number); const root = flag('root', 'main');
  const res = {};
  for (const url of urls) {
    await p.setViewport({ width: widths[0], height: 900 });
    await p.goto(url, { waitUntil: 'networkidle2', timeout: 120000 });
    await p.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}' });
    await p.evaluate(() => document.fonts.ready);
    for (const w of widths) {
      await p.setViewport({ width: w, height: 900 });
      await new Promise((r) => setTimeout(r, 250));
      res[`${url}@${w}`] = await p.evaluate((PROPS, PSEUDO, rootSel) => {
        const main = document.querySelector(rootSel) || document.body;
        const key = (el) => { const parts = []; for (let e = el; e && e !== main; e = e.parentElement) parts.unshift(e.tagName.toLowerCase() + ':' + ([...e.parentElement.children].indexOf(e) + 1)); return parts.join('>'); };
        const pick = (cs, list) => { const o = {}; for (const k of list) o[k] = cs.getPropertyValue(k); return o; };
        const r = { docW: document.documentElement.scrollWidth, docH: Math.round(document.documentElement.scrollHeight), els: {} };
        for (const el of main.querySelectorAll('*')) {
          if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'LINK'].includes(el.tagName)) continue;
          const bx = el.getBoundingClientRect();
          const rec = { r: [bx.left, bx.top + scrollY, bx.width, bx.height].map((v) => Math.round(v * 10) / 10), s: pick(getComputedStyle(el), PROPS) };
          for (const ps of ['::before', '::after']) { const c = getComputedStyle(el, ps); if (c.content && c.content !== 'none' && c.content !== 'normal') rec[ps] = pick(c, PSEUDO); }
          r.els[key(el)] = rec;
        }
        return r;
      }, PROPS, PSEUDO, root);
    }
    console.log(`recorded ${url} at ${widths.length} widths`);
  }
  await b.close();
  fs.writeFileSync(out, JSON.stringify(res));
  console.log(`saved ${out}`);
}

function compare(a, b) {
  if (!a || !b) usage();
  const A = JSON.parse(fs.readFileSync(a)); const B = JSON.parse(fs.readFileSync(b));
  const only = flag('page', ''); const max = +flag('max', 400);
  const num = (v) => { const m = /^(-?\d+(?:\.\d+)?)px$/.exec(v); return m ? +m[1] : null; };
  const norm = (p, v) => (p === 'transform' && v === 'matrix(1, 0, 0, 1, 0, 0)' ? 'none' : p === 'font-family' ? String(v).replace(/["']/g, '') : v);
  const same = (p, x, y) => { x = norm(p, x); y = norm(p, y); if (x === y) return true; const nx = num(x); const ny = num(y); return nx !== null && ny !== null && Math.abs(nx - ny) <= 0.05; };
  const lines = []; const per = {};
  for (const k of Object.keys(A)) {
    if (only && !k.includes(only)) continue;
    const pa = A[k]; const pb = B[k];
    if (!pb) { lines.push(`${k}  not in the second recording`); continue; }
    const d = [];
    if (pa.docW !== pb.docW) d.push(`page width ${pa.docW} -> ${pb.docW} (horizontal overflow?)`);
    if (Math.abs(pa.docH - pb.docH) > 1) d.push(`page height ${pa.docH} -> ${pb.docH}`);
    for (const e of Object.keys(pa.els)) {
      const x = pa.els[e]; const y = pb.els[e];
      if (!y) { d.push(`${e}: missing`); continue; }
      if (x.r.some((v, i) => Math.abs(v - y.r[i]) > 0.5)) d.push(`${e}: box ${x.r.join(',')} -> ${y.r.join(',')}`);
      for (const p of Object.keys(x.s)) if (!same(p, x.s[p], y.s[p])) d.push(`${e}: ${p} ${x.s[p]} -> ${y.s[p]}`);
      for (const ps of ['::before', '::after']) {
        if (!!x[ps] !== !!y[ps]) { d.push(`${e}${ps}: ${x[ps] ? 'gone' : 'new'}`); continue; }
        if (x[ps]) for (const p of Object.keys(x[ps])) if (!same(p, x[ps][p], y[ps][p])) d.push(`${e}${ps}: ${p} ${x[ps][p]} -> ${y[ps][p]}`);
      }
    }
    for (const e of Object.keys(pb.els)) if (!pa.els[e]) d.push(`${e}: added`);
    const page = k.replace(/@\d+$/, ''); per[page] = (per[page] || 0) + d.length;
    d.forEach((l) => lines.push(`${k}  ${l}`));
  }
  for (const [page, n] of Object.entries(per)) console.log(`${n ? n + ' differences' : 'no differences'}  ${page}`);
  lines.slice(0, max).forEach((l) => console.log(l));
  if (lines.length > max) console.log(`... and ${lines.length - max} more (--max=N, --page=<part of the url>)`);
  process.exit(lines.length ? 1 : 0);
}

function usage() { console.error('usage: node parity.js record <out.json> <url> [url ...] [--widths=...] [--root=main] | compare <a.json> <b.json> [--page=...] [--max=N]'); process.exit(2); }
if (mode === 'record') record(rest[0], rest.slice(1)).catch((e) => { console.error(e.message); process.exit(1); });
else if (mode === 'compare') compare(rest[0], rest[1]);
else usage();
