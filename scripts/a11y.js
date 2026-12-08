/* Accessibility and layout check of a rendered page: axe-core (WCAG 2.2 A/AA rules) plus horizontal overflow,
   at several widths. Exit code 1 on serious/critical violations or overflow.

   node a11y.js <url> [widths=375,768,1280] [selector to limit the check, e.g. "#brxe-abc123"]

   Env: CHROME, PUPPETEER, BLOCK (regex of request URLs to block), AXE (URL of axe.min.js). */
const puppeteer = require(process.env.PUPPETEER || (() => { try { return require.resolve('puppeteer'); } catch { return process.env.HOME + '/node_modules/puppeteer'; } })());
const [url, widthsArg = '375,768,1280', scope] = process.argv.slice(2);
if (!url) { console.error('usage: node a11y.js <url> [widths] [selector]'); process.exit(1); }
const AXE = process.env.AXE || 'https://cdnjs.cloudflare.com/ajax/libs/axe-core/4.10.2/axe.min.js';
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true, ignoreHTTPSErrors: true, args: ['--no-sandbox', '--hide-scrollbars'] });
  let bad = 0;
  for (const w of widthsArg.split(',').map(Number)) {
    const p = await b.newPage();
    if (process.env.BLOCK) { const re = new RegExp(process.env.BLOCK); await p.setRequestInterception(true); p.on('request', (r) => (re.test(r.url()) ? r.abort() : r.continue())); }
    await p.setViewport({ width: w, height: 900 });
    await p.goto(url, { waitUntil: 'load', timeout: 90000 });
    await p.evaluate(() => document.fonts.ready);
    await p.addScriptTag({ url: AXE });
    const r = await p.evaluate(async (scope) => {
      const res = await window.axe.run(scope ? document.querySelector(scope) || document : document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] } });
      const overflow = document.documentElement.scrollWidth - document.documentElement.clientWidth;
      const wide = overflow > 1 ? [...document.querySelectorAll('body *')].filter((e) => e.getBoundingClientRect().right > document.documentElement.clientWidth + 1).slice(0, 5).map((e) => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + '.' + [...e.classList].slice(0, 2).join('.')) : [];
      return { overflow, wide, violations: res.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.slice(0, 3).map((n) => {
        const d = (n.any || []).concat(n.all || []).map((c) => c.data).find((x) => x && x.contrastRatio);
        const el = document.querySelector(n.target[0]);
        return n.target.join(' ') + (el ? ' <' + el.tagName.toLowerCase() + (el.className ? '.' + String(el.className).trim().split(/\s+/).slice(0, 3).join('.') : '') + '>' : '') + (d ? ` (text ${d.fgColor} on ${d.bgColor}, ratio ${d.contrastRatio}, needs ${d.expectedContrastRatio})` : '');
      }) })) };
    }, scope);
    const serious = r.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    bad += serious.length + (r.overflow > 1 ? 1 : 0);
    console.log(`${w}px: ${serious.length} serious/critical, ${r.violations.length - serious.length} minor${r.overflow > 1 ? `, OVERFLOW ${r.overflow}px (${r.wide.join(', ')})` : ''}`);
    for (const v of r.violations) console.log(`  ${v.impact.padEnd(8)} ${v.id}: ${v.help} -> ${v.nodes.join(' | ')}`);
    await p.close();
  }
  await b.close();
  process.exit(bad ? 1 : 0);
})();
