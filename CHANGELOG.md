# Changelog

## 1.2.0 (2026-12)

Native controls first, with the tools to get there and to prove nothing changed, plus media in push packages.

- **`bricks native`** (`scripts/native.php`): moves custom CSS into native Bricks controls with Bricks' own CSS-to-controls mapper (`includes/html-to-bricks`), so settings have the shape Bricks writes. Sources: page CSS, a CSS-only Code element (`from=<id>`), or a global class's own custom CSS incl. per-breakpoint custom CSS (`class:<name>`). Reports first; writes only with `apply`.
  - A selector belongs to the element its root is on; a class on several elements becomes a native global class; `#section .item` lands on the elements inside; a page rule on a global class becomes settings on this page's elements, minus what the class sets natively; a leading Bricks wrapper (`#brx-content`, `main`, `body`) is looked past; spans inside text and markup a script creates (`host=`) are styled from their element.
  - Fixes on top of Bricks' mapper: rules in a media query that matches no breakpoint are kept out of it (it merged them into the base values); font stacks become `font-family` + `fallback`; `margin: 0`, `text-wrap`, `object-fit`, whole-degree `rotate()` and media-library background images are mapped; keys are checked against the element's controls.
  - What Bricks cannot express stays as element or class custom CSS, written with real selectors (a direct write never stores `%root%`), raised with `body` inside media queries where it must beat Bricks' breakpoint blocks.
- **`scripts/parity.js`**: records boxes and about 90 computed styles (incl. `::before`/`::after`) of every element on several pages at widths on both sides of every breakpoint, and compares two recordings. The proof that a refactor left the design unchanged.
- **Lint:** warns when page CSS, or a Code element holding only CSS, styles the page's elements by class or id (incl. global classes and rules scoped by `#brx-content`), and points to `bricks native`.
- **Push packages:**
  - media created on the dev copy travel in the package: `add=` takes attachment ids, the file is copied to the same uploads path, the image ids inside image settings are translated, and Undo removes them;
  - the merge keeps the order of top-level elements: a section added on the target stays where it was instead of moving to the end of the page;
  - fix: `only=` also dropped the posts named in `add=`, silently, so the package created no page on the target; added posts now always travel whole;
  - values are compared as JSON (`0.0` and `0` are the same), internal-link post ids keep their type, and the signed-code note checks the merged result;
  - Apply removes WordPress's queued deletion of an upload's temporary attachment when that id now belongs to real media (uploading any plugin zip queues one).
- **Docs** (`references/css.md`, `references/data-model.md`): native global-class CSS is printed as `.class.brxe-<type>`; element custom CSS comes before the element's breakpoint blocks; the transform control keeps whole degrees only; grid placement controls exist on layout elements only; custom breakpoints need `customBreakpoints` plus the `bricks_breakpoints` option; date conditions use the site's timezone; typography has `fallback` and `text-wrap`; Bricks strips backslashes from page and global custom scripts.
- **Tests:** unit 47 (top-level merge order, mutation-checked), integration 112 on Bricks 2.4.6 (native controls, lint, `only=` + `add=`, mutation-checked); the ability live-site check skips itself when the site has abilities off.

## 1.1.1 (2026-12)

The 12 section patterns brought in line with how Bricks builds its own templates (`references/structure.md`).

- **Fix:** blog-loop cards were not clickable. The title link used a link type Bricks does not render (`dynamic`), so the `<a>` had no `href`.
  - It is now `type: meta` + `useDynamicData: {post_url}`, the shape Bricks' templates use 30 of 30 times.
  - Lint now flags unknown link types, and `meta`, `external` and `internal` links that miss their target.
- **Semantic lists:** feature, pricing, team and blog-loop cards are a `ul` of `li` with a list reset (`bxp-list-none`), and footer link columns are lists, as in Bricks' wireframes.
- **Whole-card link:** blog-loop cards stretch their one title link over the card (`bxp-card--link` + `bxp-stretched-link`). There are no nested links, and the link keeps its focus ring.
- **Figure:** the blog-loop image is a `figure`, placed after the heading in the DOM and shown above it.
- **Decorative icons:** the FAQ accordion arrows carry `aria-hidden`.
- **Bricks tokens when present:**
  - Spacing, gaps, grids, radius and type sizes fall back through the site's `--brxw-*` variables, then to the old values, so sites without them look exactly as before.
  - Grids use `--brxw-grid-N`.
- **Tests:** the pattern suite checks the rendered HTML for each of these (list markup, link href, figure, `aria-hidden`), on top of lint, render, axe and overflow.

## 1.1.0 (2026-12)

Everything the Bricks Academy (all 854 pages, December 2026) says that changes how an agent should work, turned into checks, tools and references.

- **Academy lookup:** `bricks academy search | read | schema | hooks`. It searches the Academy's own content index, prints any page or section as Markdown, and shows the official JSON schema of an element, without a browser or MCP. It is cached for 7 days.
- **Diffs show custom selectors:** element-level `selectors` (Bricks 2.0+), labels and component values now appear in `bx_diff` and in the push plugin's review. Before this, a change to a custom selector showed up as no change.
- **Draft check (2.5):** `bx_save` warns when the page has an active Bricks draft. Editors working in the draft would not see a live write.
- **Signed code across sites:**
  - `push-build` warns when a package carries Code, SVG or query-editor code.
  - The plugin's review lists the blocks whose signatures won't validate on the target, because its WordPress salts differ.
- **Lint:**
  - New errors: missing or invalid signatures for Code, SVG code and query-editor PHP; malformed custom selectors.
  - New warnings:
    - custom HTML tags Bricks silently replaces;
    - `{echo:}` functions not on the allow-list;
    - deprecated HTML and global elements;
    - a Block used as `ul`/`li`;
    - a Toggle that will open the wrong Offcanvas;
    - more than one "Is main query" loop.
- **Verify:** recognises Bricks maintenance and coming-soon mode and checks a server render instead of failing on a 503.
- **Template library:** `bricks library list | show | insert` gives agents all of Bricks' own templates (180 wireframes, 67 design-set pages) without the builder.
  - Route A runs the official `insert-remote-template`.
  - Route B imports only missing classes, variables and palettes. The site's same-named classes keep their styles, and images become placeholders.
  - Both clean the class ids that Bricks' own library data references but never defines.
  - Tested by inserting into throwaway pages and restoring the site's design data byte for byte.
- **`references/structure.md`:** the conventions measured across all 247 templates (4,206 + 3,157 elements):
  - classes rather than element styles (11 of 4,206 elements carry their own);
  - BEM per section, labelled wrappers, no CSS ids;
  - section rhythm in the theme style; fluid variables, then mainly `mobile_landscape`;
  - `--grid-N` variables, heading-first DOM order with the tagline lifted, card lists with a list reset, stretched-link cards;
  - the full token set and a stored theme-style example.
- **Lint, calibrated against Bricks' own templates:** all 247 were linted, and each rule that fired was checked.
  - Dropped: "Block as a list" (Bricks builds card lists that way on purpose).
  - Narrowed: the Toggle and Offcanvas rule, to the ambiguous cases the Academy names.
  - Unregistered elements now say what enables them (Query filters, WooCommerce).
  - Clipboard JSON counts its own `globalClasses`.
- **Ability lock fix:** Bricks abilities `wp_set_post_lock()` the posts they write, which made the next route-B write look like an open builder for 150 s. The runner now puts back locks the call set for the same user. Its lock check also covers `targetPostId` and `templateId` inputs.
- **Patterns follow Bricks' conventions:**
  - wrappers and text roles get labels;
  - hero and feature headings come before their tagline (`bxp-tagline`, order -1);
  - the last element-level styles moved into classes.
- **Restore fix:** an option that did not exist when a backup was taken is now deleted on restore.
  - Before, restore wrote `null`, which WordPress stores as `''`. The read-back failed, the restore stopped halfway, and on 2.4.6 the `''` variables option broke page renders.
  - Found by the 2.4.6 library test. A new integration test covers it.
- **Library on 2.4:** images become clean placeholders. Before, they kept the source site's attachment id, so the Image rendered nothing.
- `bx_copy` also renames copied ids inside custom selectors.
- **Docs corrected from the source:** theme-style conditions live at `settings.conditions.conditions`. Library theme styles arrive without conditions.
- **Live-site guard:** `.wip` hosts count as local, as in Bricks' own list.
- **Popup pattern:** a visible "No thanks" close button (a real `<button>`), checked in a browser.
- **References:**
  - new: `academy.md` (page map), `hooks.md` (291 hooks), `frontend-js.md` (events, helpers, asset handles);
  - extended: the data model (envelope, page and template setting keys, global options), best practice (signatures, drafts and global-history CLI, layout and loading habits), shipping, CSS, and all 11 playbooks with 2.4 and 2.5 behaviour and exact keys from the 2.5 source.
- **Tests:**
  - 44 unit tests, including mutation-checked ones for the selector diff and signed-code detection.
  - Integration: 101 checks on 2.5-rc and 94 on 2.4.6 (the 2.5-only checks skip themselves). New:
    - lint rules against real signatures, and custom selectors through `bx_save`;
    - the draft warning (mutation-checked), and route-B class writes appearing in global data revisions as WP-CLI changes;
    - the template library (list, show, dry run, insert, lint, and an exact restore of design data);
    - restore of an absent option.
  - 38 pattern checks on both versions.

## 1.0.0 (2026-12)

First public release.

- **Route A:** runs, lists and describes every official Bricks ability from WP-CLI, with no MCP. Accepts MCP tool names. Live-site guard and editor-lock check on writes, and `dry=1` on abilities that support it.
- **Route B:** `bx.php` safe edits with tree check, compare-and-swap, diff and dry run, live-site guard, editor lock, revision, builder-user write, read-back, CSS file refresh, and a rendered-page check. Nestable elements are built from the installed version's own defaults.
- **`bricks` entry point:** targets for local, WP-CLI aliases, SSH, DDEV, Lando and any command. Scripts are piped through `eval-file -`.
- **Tools:** dump, find (sitewide), lint (live schema), schema, capture (real value shapes), diff, verify, restore, a11y (axe), boxes (layout regression), css-rules (winning rule).
- **Push v2:** three-way merge with ordered-children merging. Posts matched by id or slug, new posts created, post ids translated. One transaction, per-change preview, Undo.
- **Content:** 12 verified patterns, 5 recipes, a best-practice reference from the Bricks Academy, and 11 area playbooks.
- **Tests:** 40 unit, 70 integration and 38 pattern checks, passing on Bricks 2.4.6 and 2.5-rc.
- **Evals:** 8 tasks run with this skill, with no skill and with the official skills (MCP disconnected): 8/8, 8/8 and 7/8 solved; 116, 145 and 170 tool calls; 865 s, 1,516 s and 1,459 s. Details in `evals/RESULTS.md`.
- **Fixes from the eval runs:** the lock check finds nested post ids; push builds allow host swaps; the push plugin refuses while a target page is open in the builder; patterns no longer use outline buttons, which failed contrast with light brand colours.
