# Bricks CSS: where it lives, and what silently beats you

Each item below was a real "the override did nothing" case. Before writing any override, run `scripts/css-rules.js` on the element. It prints the matching rules in order, with their layer and media query, plus the computed value.

## Where CSS can live

Follow `best-practices.md` §1: use the smallest location that fits, and prefer native controls and global classes to custom CSS.

| Place | Stored in | Scope |
|---|---|---|
| Element controls (`_padding`, `_typography` …) | the element's settings | that element (`#brxe-<id>` or its `_cssId`) |
| Global class settings and the class's custom CSS | option `bricks_global_classes` | every element with the class, on pages that use it |
| Element `_cssCustom` | the element's settings | one-off selectors for that element. Store real selectors, not `%root%`. |
| Page settings `customCss` (+ `customScriptsHeader` / `customScriptsBodyHeader` / `customScriptsBodyFooter`) | `_bricks_page_settings` on the page or template | that page, or wherever that template renders. **This is the home for page- or template-specific code.** |
| Theme style `css` → `stylesheet` | option `bricks_theme_styles` | where the theme style's conditions match |
| Bricks settings custom CSS / scripts | option `bricks_global_settings` | the whole site (analytics, embeds, small global rules) |
| Code element (`executeCode`) | the element's settings | only when PHP or server-rendered HTML is needed. Not a place for CSS or JS. |

Cascade, weakest to strongest: theme style → global class → page settings → element ID → custom CSS.

Responsive element settings use key suffixes (`_padding:mobile_landscape`), and Bricks writes the media queries. Hand-written CSS needs its own `@media` rules. Match them to the site's breakpoints (`dump.php site`); Bricks breakpoints are max-width (desktop-first) unless the site is mobile-first.

If a site already keeps CSS in a Code element, don't move it without being asked. Say that Page Settings › Custom Code is the Academy's recommended home, and offer to move it.

## Traps

1. **Every element is capped at `max-width: 100%`.** Bricks' base stylesheet has `[class*="brxe-"]{max-width:100%}`. Anything meant to be wider than its parent is silently clamped to the parent's width. Examples: a marquee track that has to be twice the screen width, a `width: max-content` dropdown panel, a heading that should overflow. Symptoms: a marquee that jumps back early, labels spilling out of a panel, text wrapping inside a "max-content" box. Fix: `max-width: none` on that element.
2. **The base stylesheet sits in `@layer bricks`** (unless "Disable Bricks cascade layer" is on). Any unlayered rule beats it whatever the specificity, while generated element and class CSS is unlayered. So a low-specificity rule of yours can beat Bricks defaults, but it will not beat another unlayered rule with higher specificity. Tools that ignore `@layer`, such as Chromium before version 99, show Bricks pages unstyled.
3. **`svg:not([width]){min-width:1em}`** in the base stylesheet makes small icons (carets, chevrons) at least as wide as the font size, even when you set a smaller width. Fix: `min-width: 0; min-height: 0` on the SVG.
4. **`%root%` only works through the builder.** Write `_cssCustom` with the real selector (`#brxe-<id>`, the element's `_cssId`, or `.brxe-<id>` inside components). Written directly, `%root%` reaches the page as text and matches nothing.
5. **Turning a wrapper also moves its contents.** When a button wraps an SVG that is wider than the button, rotating the button swings the icon off-centre. Rotate the SVG itself, and leave `transform: none` on the wrapper.
6. **Slides are centred by default.** Nestable slider slides get `justify-content/align-items: center` from Bricks. Set explicit alignment on slide elements.
7. **Unbalanced CSS kills everything after it.** One unclosed `(` or `{` in custom CSS makes the browser drop every following rule in that `<style>`. Most of the page then looks unstyled. `bx_save` runs `bx_verify`, which flags unbalanced blocks and `%root%` in the rendered page.
8. **Font stacks:** native typography stores a single family (`"font-family": "Inter"`) and the rest in its own field (`"fallback": "sans-serif"`, Bricks 1.5.1+). A whole stack in `font-family` becomes one quoted family that matches nothing.
9. **Palette colours with a legacy `hex`** can win over the `light` value you updated. Check the rendered `--bricks-color-<id>`.
10. **Native global-class CSS is printed as `.class.brxe-<type>`** (two classes, e.g. `.card.brxe-div`). A rule in the class's custom CSS with one class in its subject (`.card`, `.text + .card`) loses to it on any property the class also sets natively. Set the value natively, or make the custom rule heavier.
11. **Element custom CSS is printed before the element's breakpoint blocks.** A custom `@media` rule on the element's own selector (`#brxe-abc`) loses to a native value of that property at a breakpoint. Prefix it (`body #brxe-abc`), or use a breakpoint value.
12. **The transform control rounds rotation to whole degrees** (`intval`): `rotateZ: "1.5deg"` prints `1deg`. Keep fractional rotation in custom CSS.
13. **Grid placement controls exist on layout elements only.** `_gridItemColumnSpan` / `_gridItemRowSpan` are on section, container, block and div; an image, heading or text has none (images do have `_gridItemJustifySelf`), and Bricks has no `grid-template-areas` control. Place a wrapper div, or let auto-placement do it.
14. **Custom breakpoints** need both `customBreakpoints` on in `bricks_global_settings` and the full list in the `bricks_breakpoints` option (the defaults plus yours, widest first, the new one marked `custom`). Bricks' CSS import only maps a media query whose max-width equals a breakpoint width exactly.
15. **The external-files CSS mode caches.** After a direct change to classes, variables, palettes or theme styles, run `wp bricks regenerate_assets` (the bx option writers already do). A page cache can still serve the old CSS file, so flush it.

- **Global class CSS is output only for classes used on the page.** Same-specificity class rules follow the order elements meet them, unless "Output global class CSS in Class Manager order" (2.4) is on.
- **Renaming a variable or a class:** Bricks rewrites references in builder-managed settings. It does **not** rewrite handwritten Custom CSS, theme-style stylesheets or code outside Bricks. `bricks find css:--old-name` lists them first.
- **Visual Grid Builder output:** it writes placement CSS into the grid's Custom CSS between marker comments. Edit through the grid tool, not by hand inside the markers.

## Custom CSS to native controls (`bricks native`)

Native controls are the default (`best-practices.md` §1). When a page already carries CSS (old custom CSS, a design handed over as HTML/CSS, a Code element full of CSS), move it instead of keeping it:

1. Record the look: `node scripts/parity.js record before.json <url> [more urls]` (pass `--widths=` with the site's breakpoints on both sides).
2. `bricks native <post>` (or `from=<code element id>`, or `class:<name>` for a global class's own custom CSS) prints what moves where. Nothing is written.
3. `bricks native <post> apply`, then `bricks lint <post>` (it warns about page CSS that still styles the page).
4. Record again and `node scripts/parity.js compare before.json after.json`. Every difference is a regression to fix (usually one of the traps above), or a value that renders the same (note it in the report).

It uses Bricks' own CSS-to-controls mapper (`includes/html-to-bricks`, the code behind Bricks' import), so settings have the shape Bricks writes, and corrects what that mapper gets wrong: rules in a media query that matches no breakpoint are kept out of it (it would merge them into the base values), font stacks are split into font + fallback, and `margin: 0`, `text-wrap`, `object-fit`, whole-degree `rotate()` and media-library background images are mapped. A class used by several elements becomes a global class; a page rule on a global class becomes settings on this page's elements (the class's own native values won before and are kept). What stays custom CSS, written with real selectors: pseudo-elements and counters, sibling and state selectors, markup a script creates, spans inside text, `list-style`, `overflow-wrap`, fractional rotation, gradients with `calc()` stops, media queries that match no breakpoint.

## How to win on purpose

1. Find the rule that wins today (`css-rules.js … <property>`).
2. Match that selector's shape, made one step heavier: an id or one more class. A longer descendant chain is no help, and it often still loses.
3. Put the rule where it will load (same template or page, or a class that is on the element).
4. Re-measure. If the computed value didn't change, your rule still lost. Run step 1 again; don't stack `!important` on a guess.
