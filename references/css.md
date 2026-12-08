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
8. **Font stacks:** native typography stores a single family (`"font-family": "Inter"`). A whole stack in that field becomes one quoted family that matches nothing. Put fallbacks in a theme style, or in custom CSS.
9. **Palette colours with a legacy `hex`** can win over the `light` value you updated. Check the rendered `--bricks-color-<id>`.
10. **The external-files CSS mode caches.** After a direct change to classes, variables, palettes or theme styles, run `wp bricks regenerate_assets` (the bx option writers already do). A page cache can still serve the old CSS file, so flush it.

- **Global class CSS is output only for classes used on the page.** Same-specificity class rules follow the order elements meet them, unless "Output global class CSS in Class Manager order" (2.4) is on.
- **Renaming a variable or a class:** Bricks rewrites references in builder-managed settings. It does **not** rewrite handwritten Custom CSS, theme-style stylesheets or code outside Bricks. `bricks find css:--old-name` lists them first.
- **Visual Grid Builder output:** it writes placement CSS into the grid's Custom CSS between marker comments. Edit through the grid tool, not by hand inside the markers.

## How to win on purpose

1. Find the rule that wins today (`css-rules.js … <property>`).
2. Match that selector's shape, made one step heavier: an id or one more class. A longer descendant chain is no help, and it often still loses.
3. Put the rule where it will load (same template or page, or a class that is on the element).
4. Re-measure. If the computed value didn't change, your rule still lost. Run step 1 again; don't stack `!important` on a guess.
