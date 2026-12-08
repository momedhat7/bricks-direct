/* Which CSS rules match an element, in which layer and media query, and what the browser computed.
   Use it before writing an override: it shows the rule that wins today instead of a guess.

   node css-rules.js <url> <selector> [width=1440] [property-filter]
   node css-rules.js https://site.local/ '#hero-title' 375 max-width

   Env: CHROME (browser path), PUPPETEER (module path), BLOCK (regex of request URLs to block, e.g. widget scripts). */
const puppeteer = require(process.env.PUPPETEER || (() => { try { return require.resolve('puppeteer'); } catch { return process.env.HOME + '/node_modules/puppeteer'; } })());
const [url, sel, width = '1440', prop = ''] = process.argv.slice(2);
if (!url || !sel) { console.error('usage: node css-rules.js <url> <selector> [width] [property]'); process.exit(1); }
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true, ignoreHTTPSErrors: true, args: ['--no-sandbox', '--hide-scrollbars'] });
  const p = await b.newPage();
  if (process.env.BLOCK) { const re = new RegExp(process.env.BLOCK); await p.setRequestInterception(true); p.on('request', (r) => (re.test(r.url()) ? r.abort() : r.continue())); }
  await p.setViewport({ width: +width, height: 900 });
  await p.goto(url, { waitUntil: 'load', timeout: 90000 });
  await p.evaluate(() => document.fonts.ready);
  const out = await p.evaluate((sel, prop) => {
    const el = document.querySelector(sel);
    if (!el) return { error: 'no element matches ' + sel };
    const rules = []; const skipped = [];
    const walk = (list, ctx, src) => {
      for (const r of list) {
        if (r.cssRules && !r.selectorText) {
          const c = r instanceof CSSMediaRule ? '@media ' + r.conditionText : (typeof CSSLayerBlockRule !== 'undefined' && r instanceof CSSLayerBlockRule) ? '@layer ' + r.name : r instanceof CSSSupportsRule ? '@supports ' + r.conditionText : (typeof CSSContainerRule !== 'undefined' && r instanceof CSSContainerRule) ? '@container ' + r.conditionText : '@' + r.constructor.name;
          const active = !(r instanceof CSSMediaRule) || matchMedia(r.conditionText).matches;
          walk(r.cssRules, ctx.concat(active ? c : c + ' (inactive)'), src);
          continue;
        }
        if (!r.selectorText || !r.style) continue;
        let hit = false; try { hit = el.matches(r.selectorText); } catch { /* selector the browser cannot test */ }
        if (!hit) continue;
        const decls = [...r.style].filter((n) => !prop || n.includes(prop)).map((n) => n + ': ' + r.style.getPropertyValue(n) + (r.style.getPropertyPriority(n) ? ' !important' : ''));
        if (decls.length) rules.push({ where: src + (ctx.length ? ' ' + ctx.join(' > ') : ''), selector: r.selectorText, decls });
      }
    };
    [...document.styleSheets].forEach((s, i) => {
      const src = s.href ? s.href.split('/').pop().split('?')[0] : (s.ownerNode && s.ownerNode.id ? '<style #' + s.ownerNode.id + '>' : '<style ' + i + '>');
      try { walk(s.cssRules, [], src); } catch { skipped.push(src); }
    });
    const inline = el.getAttribute('style');
    const cs = getComputedStyle(el); const r = el.getBoundingClientRect();
    const computed = prop ? Object.fromEntries([...cs].filter((n) => n.includes(prop)).map((n) => [n, cs.getPropertyValue(n)])) : undefined;
    return { element: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + '.' + [...el.classList].join('.'), box: [r.x, r.y, r.width, r.height].map((n) => Math.round(n * 10) / 10), inline, computed, rules, skipped };
  }, sel, prop);
  if (out.error) { console.error(out.error); process.exit(1); }
  console.log(out.element, 'box', JSON.stringify(out.box), out.inline ? 'inline style: ' + out.inline : '');
  out.rules.forEach((r, i) => console.log(`\n${i + 1}. ${r.where}\n   ${r.selector}\n   ${r.decls.join(';\n   ')}`));
  if (out.computed) console.log('\ncomputed', JSON.stringify(out.computed, null, 1));
  if (out.skipped.length) console.log('\ncould not read (cross-origin):', out.skipped.join(', '));
  console.log('\nRules are in stylesheet order. Unlayered rules beat @layer rules; among equals, higher specificity, then later order, wins.');
  await b.close();
})();
