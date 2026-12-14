---
name: bricks-direct
description: Work on Bricks Builder (WordPress) sites without any MCP connection, at least as fully as the official Bricks MCP skills. Runs the official Bricks abilities from WP-CLI, with safe direct edits as the fallback; every write is guarded (compare-and-swap, open-builder lock, live-site guard), shown as a diff, saved with a revision and checked against the rendered page. Includes sitewide search, a schema-aware linter, Bricks Academy lookup, Bricks' 247 library templates, verified patterns, recipes, and a three-way-merge package for shipping dev changes to staging or live. Use it for any Bricks task when the bricks/* MCP tools are missing, disconnected (ECONNREFUSED) or not set up: pages, templates, headers, footers, menus, classes, variables, theme styles, components, loops, filters, forms, popups, interactions, HTML-to-Bricks, accessibility checks, moving work between sites, and bulk or scripted edits on Local, DDEV, Lando, Docker or SSH sites, even when the user just says "change X on the Bricks site".
---

# Bricks without MCP

The official Bricks MCP is only a transport. The work is done by **abilities**: PHP operations that Bricks 2.4+ registers in WordPress, with their own validation, ownership checks, revisions and journals. This skill runs them from WP-CLI. When abilities are unavailable, it edits the same data directly, keeping the same protections and adding more.

All paths below are relative to this skill's folder. `scripts/bricks` is the single entry point.

| You need to… | Use |
|---|---|
| Know what you're working with | `bricks status` · `bricks dump site / pages / templates / <post>` · `bricks schema <element>` · `bricks capture <element>` |
| Change something the official way | **Route A:** `bricks ability run <name> '<json>'` (all 170+ official abilities) |
| Change it without abilities, or in bulk | **Route B:** a task script using `scripts/bx.php`, run with `bricks run task.php` |
| Find anything anywhere | `bricks find "<text> | #id | .class | type:x | url:x | css:x | {tag"` |
| Check quality | `bricks lint <post> / all` · `bricks verify <post>` · `node scripts/a11y.js` · `node scripts/boxes.js` · `node scripts/css-rules.js` |
| Move custom CSS into native controls | `bricks native <post>` (report) → `… apply` · `from=<code element>` · `class:<name>`; prove nothing changed with `node scripts/parity.js record` / `compare` |
| Add a well-built section | `bricks library list <words>` · `bricks library insert <name> <post>` (Bricks' 180 wireframes + 67 design-set pages) · `bricks pattern <name> <post>` (12 verified patterns) |
| Do a common job | `recipes/`: sitewide replace, copy section, extract class, unused classes, clone template |
| Ship to staging or live | `bricks push-build …` → one-time plugin with a three-way merge and Undo |
| See or undo what changed | `bricks diff <backup> / revision <id>` · `bricks restore <backup>` · 2.5: `wp bricks history …` for shared data |
| Look up how Bricks works | `bricks academy search <words>` · `bricks academy read <path> [heading]` · `bricks academy schema <element>` (`references/academy.md`) |

## 1. Connect

`bricks -t <target> <command>`, or set `BRICKS_TARGET`. Targets:
- `wp`, the default;
- `wp:/path`;
- `@alias` (WP-CLI aliases, SSH included);
- `local:<site>`, a Local site;
- `ssh:user@host:/path`;
- `ddev`, `lando`;
- `cmd:<any wp command>`.

Scripts are piped into `wp eval-file -` with `bx.php` inlined, so nothing is copied to servers or containers. Arguments are plain words (`dry=1`, `out=file.json`): WP-CLI keeps `--options` for itself.

Start every task with `bricks status`. It reports versions, whether abilities are registered, the CSS loading method, breakpoints and builder users.
- **Abilities off:** the switch is Bricks › Settings › AI, and turning it on needs the user's consent. The mcp-adapter plugin is not needed for anything here.

## 2. Build the way Bricks intends

Read `references/best-practices.md` before changing styles or structure. It is drawn from the Bricks Academy and checked against the source. In short:
- **Use the smallest location that fits.** Native controls first. Global classes for anything shared, and element IDs only for exceptions. Variables and palette for repeated values. Theme styles (with conditions) for sitewide defaults. **Page Settings › Custom Code** for page or template CSS and JS. A Code element only when PHP is needed.
- **Style with native settings, not CSS.** Put spacing, type, colour, borders and layout in element settings (`_padding`, `_typography`, `_display`, … with `:<breakpoint>` suffixes) or in global classes, so the owner can edit them in the builder. If you start from CSS (a design, an import, old page CSS), run `bricks native` on it before showing the result: it moves every rule Bricks can express into native controls with Bricks' own mapper and keeps the rest as element custom CSS (`references/css.md`, "Custom CSS to native controls"). `bricks lint` warns when page CSS or a CSS-only Code element still styles the page.
- **Keep it editable.** Elements stay editable in the builder, and WordPress menus stay editable in Appearance › Menus.
- **Make it accessible.** One h1, headings in order, alt text, native links and real labels.
- **When unsure, look it up:** `bricks academy search <words>`, then `bricks academy read <path> "<heading>"`. The page map is in `references/academy.md`, frontend JS events and asset handles in `references/frontend-js.md`, and the 290+ PHP hooks in `references/hooks.md`.

## 3. Route A: abilities over WP-CLI (preferred on Bricks 2.4+)

```bash
bricks ability run start-here '{"responseFormat":"detailed"}' out=guide.json   # the site's own workflow guide
bricks ability list design                                                    # find abilities
bricks ability describe commit-exact-site-edits                               # full contract
bricks ability run get-builder-guide '{"topic":"styling"}'                    # topics: elements, layout, styling, dynamic-data, query-loops, components
```

- **Naming:** MCP tool names work as given (`bricks-get-page-elements`). `mcp-adapter-execute-ability {ability_name, parameters}` becomes `bricks ability run <ability_name> '<parameters>'`.
- **Workflow:** follow the guide. Exact edits go through `commit-exact-site-edits`. Known resources use `resolve-agent-file` → `commit-agent-file`. Discovery uses `checkout-site-repository`. Multi-target work uses site changesets. New pages use the HTML/CSS import.
- **Ownership:** reads return ownership digests. Pass them back unchanged, and keep one idempotency key per change. On a stale-token error, re-read; never invent a token.
- **Built-in guards:** abilities that write are guarded like route B. A live site needs `confirm=production`, and an open builder on the post stops the write. `dry=1` sets `dryRun` where the ability supports it.
- **Task map:** `references/domains.md` maps every official skill area to abilities. `references/domains/*.md` has the playbooks: design system, templates and headers, menus, components, loops and filters, forms, popups, interactions and conditions, media and fonts, WooCommerce, dynamic data.
- **Official pack:** if the official pack (codeerhq/bricks-skills) is installed, its area skills apply unchanged through this runner.

## 4. Route B: direct, with the safety model

Look first:
- `bricks dump <post>` prints the outline;
- `bricks dump <post> <area> <query>` prints the matching elements as JSON;
- `bricks capture <element>` shows how this site stores that element type.

Shapes and storage are in `references/data-model.md`.

```php
<?php
require_once __DIR__ . '/../scripts/bx.php';         // stripped automatically by `bricks run`
$args = bx_args( $args ?? [] );                        // dry=1 confirm=production force=1 user=<id> verify=0
$POST = 120;
bx_backup( 'before-120.json.gz', [ [ $POST, 'content' ], 'bricks_global_classes' ] );
$els = bx_get( $POST, 'content' );                     // remembered for compare-and-swap
if ( bx_find( $els, '#offer-banner' ) ) { exit( "already applied\n" ); }
$hero = bx_find( $els, '#hero' )[0] ?? bx_die( 'no #hero on this page' );
bx_add( $els, $hero, [ 'name' => 'text-basic', 'settings' => [ 'text' => 'Spring offers are live', 'tag' => 'p', '_cssId' => 'offer-banner' ] ], 'first' );
bx_add( $els, $hero, bx_nestable( 'accordion-nested', 3 ) );   // nestables built from this Bricks version's own defaults
bx_save( $POST, 'content', $els );
```

`bx_save` runs these steps in order, and each one stops something you would otherwise not see:

1. **Tree check.** Refuses only problems this change introduces; orphans already on a page are tolerated.
2. **Compare-and-swap.** Refuses when the stored value changed since `bx_get`, e.g. after a builder save.
3. **Diff.** Prints the change in words. `dry=1` stops here.
4. **Live-site guard.** A production environment with a public host needs `confirm=production`.
5. **Editor lock.** Refuses while someone has the post open. Their next save would overwrite yours.
   - **Draft check (2.5):** warns when the page has an active Bricks draft. Editors there won't see a live write. Work in the draft through route A (`"draft": true`) when the change should wait for approval.
6. **Revision.** Takes a revision of every area plus the page settings.
7. **Write and read back.** Writes as a builder-capable user, because Bricks silently drops writes from anyone else. Slashes the value so CSS escapes and JSON survive, then reads it back.
8. **CSS file.** Refreshes the post's CSS file in external-files mode.
9. **Render check.** Fetches the page, or renders it on the server, and checks the changed elements appear, the CSS is balanced, and there's no `%root%`, no signature error and no PHP error.

**Helpers:**
- reading and locating: `bx_get`, `bx_option`, `bx_find`, `bx_el`, `bx_subtree`, `bx_ancestors`;
- changing: `bx_set`, `bx_add`, `bx_insert`, `bx_copy`, `bx_remove`, `bx_nestable`;
- checking and diffing: `bx_check`, `bx_diff`, `bx_verify`;
- saving: `bx_save`, `bx_save_settings`, `bx_save_classes`, `bx_save_option`;
- undo: `bx_backup`, `bx_restore`, `bx_snapshot`.

Make scripts **idempotent**: detect that the change is already there and exit.

## 5. CSS: prove what wins before overriding

Run `node scripts/css-rules.js <url> <selector> [width] [property]` before any override. Bricks defeats overrides silently in a few predictable ways: every element is capped at `max-width: 100%`, the base stylesheet sits in `@layer bricks`, SVGs get a `1em` minimum size, and `%root%` written directly prints literally. Fixes are in `references/css.md`.

## 6. Verify like a user

- `bricks lint <post>` (or `all`) checks against the installed version's controls. It reports:
  - structure: broken trees, unknown element types, missing classes and components, malformed custom selectors;
  - CSS: `%root%`, unbalanced CSS, CSS kept in Code elements, page CSS that styles the page's elements (native controls first);
  - **signed code** (Code, SVG code, query editor) with a missing or **invalid** signature on this site;
  - settings: misspelt keys, wrong value shapes, custom tags Bricks will not render, `{echo:}` functions not on the allow-list, deprecated elements;
  - accessibility: fake links, h1 count, heading jumps, images without alt;
  - Academy pitfalls: a Block used as a list, a Toggle that will open the wrong Offcanvas, two "Is main query" loops.
- `bricks verify <post>` is the render check; `bx_save` runs it automatically.
- `node scripts/a11y.js <url> 375,768,1280 [selector]` runs axe-core plus an overflow check.
- `node scripts/boxes.js record` before and after a change, then `compare`: every element that moved, per width.
- `node scripts/parity.js record` before and after a refactor (CSS to native, class cleanup, a Bricks update), then `compare`: boxes **and** computed styles (incl. `::before`/`::after`) of every element, on several pages, at widths on both sides of every breakpoint. "Same design" means it reports nothing, or only values that render the same.
- **Browsers:** the scripts use the installed Chrome (`CHROME=`). Block view-counting widgets with `BLOCK='regex'`.
- **Hosts that block headless browsers:** check on the dev copy and say so in your report.

## 7. Library, patterns and recipes

- **Bricks' own library** (`bricks library list|show|insert`): all 180 wireframes and 67 design-set pages.
  - Route A uses the official `insert-remote-template`. Route B (`route=direct`) imports only missing classes, variables and palettes; the site's same-named classes keep their styles.
  - Dry runs show the plan. Dangling class ids in Bricks' data are cleaned up. It needs the site's Bricks license.
  - Then replace the placeholder copy and images.
- **How Bricks builds:** `references/structure.md` holds the conventions measured across those 247 templates (classes not element styles, BEM per section, labels, theme-style rhythm, grid variables, heading-first DOM order). Follow them when building from scratch.

- **Patterns** (`bricks pattern list`): hero, features, cta, faq, pricing, testimonials, team, contact, blog-loop, header, footer and popup-newsletter.
  - They use `bxp-` global classes and native controls, inherit the site's theme styles, and can be tuned with `--bxp-*` variables. On sites with Bricks' `--brxw-*` tokens they adopt those.
  - They follow Bricks' own conventions: labelled wrappers, heading-first order, card lists as `ul`/`li`, whole-card links, and `aria-hidden` decorative icons.
  - Each one is verified by `tests/patterns/run.sh`: lint, render, axe, overflow at three widths, and the semantics in the rendered HTML.
  - Install with `bricks pattern <name> <post>`. Header, footer and popup are created with `new` as draft templates with no conditions. `clipboard <file>` gives JSON to paste into the builder.
- **Recipes:**
  - `recipes/replace.php`: sitewide text or URL replace, including JSON strings inside settings; previews until `apply=1`;
  - `copy-section.php`;
  - `extract-class.php`: turns inline styles into a class, and applies it to identical siblings;
  - `unused-classes.php`;
  - `clone-template.php`.

## 8. Ship to staging or live

Never rebuild or re-import on a site other people edit. Take `bx_backup` before working on the dev copy, then:

```bash
bricks -t local:dev push-build before.json.gz ./dist acme-update-4 https://staging.acme.com acme.local staging.acme.com add=<ids of new pages/templates>
```

The result is a one-time plugin. It:
- refuses to run on any other site;
- matches posts by id, then by slug, and creates new ones;
- translates post ids in conditions, links and Template elements;
- merges three ways, keeping the target's own edits and merging children lists in order;
- lists every conflict and writes nothing until they are resolved;
- shows the changes on its Tools page, writes in one transaction, regenerates CSS and purges caches;
- offers Undo, which also removes the posts it created;
- lists signed code (Code, SVG, query editor) whose signature won't validate on the target, because the salts differ. That code needs an admin to sign it there.

Manual builder steps and transfer packages are in `references/shipping.md`.

## 9. Report

Tell the user:
- the route you used;
- what changed (element ids or CSS ids, as the diff shows);
- the backup file, revision ids, and the undo command (`bricks restore`, `restore-revision`, the plugin's Undo, or on 2.5 `wp bricks history restore <entry>` for classes, variables, palettes, theme styles and components);
- what you verified and how;
- what you could not verify.

"Unchanged", "NOT SAVED", "DRY RUN", a conflict or a `partial_commit` is never "done".
