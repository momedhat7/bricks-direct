# Design system: classes, variables, palettes, theme styles

**Read first:** `best-practices.md` §1–3. Start every design task by reading what exists: `ability.php run get-design-context '{"responseFormat":"summary"}'`, or `dump.php classes` plus `dump.php option bricks_global_variables`.

## Route A

| Task | Abilities |
|---|---|
| Read everything | `get-design-context`, `list-global-classes`, `list-global-variables`, `list-color-palettes`, `list-theme-styles`, `get-theme-styles` |
| Classes | `create-global-class`, `batch-create-global-classes`, `update-global-class`, `delete-global-class`; 2.5: `get-global-class-usage` before renaming or deleting |
| Variables | `set-global-variables`, `set-global-variable-categories`, `generate-scale-variables` (fluid type and spacing scales), `delete-global-variable` |
| Colours | `create-color`, `update-color`, `create-color-palette`, `generate-color-shades` (preview with `save:false` first) |
| Theme styles | `create-theme-style` (always with conditions), `update-theme-style`, `delete-theme-style` |
| Fresh site | `commit-site-foundation`: palette, scales, root theme style, header/footer and home in one resumable call. It refuses to overwrite an existing foundation. |
| Check | `audit-design-system` |
| 2.5 undo | `list-global-revisions`, `restore-global-revision` |

Every write needs the ownership or digest token from a fresh read. Chain each write from the response of the previous one. On a stale-token error, read again; never invent a token.

## Route B

- **Classes** (`bricks_global_classes`): `[ 'id' => 'a1b2c3', 'name' => 'card', 'settings' => [ …element keys… ], 'modified' => time(), 'user_id' => <id> ]`.
  - Load with `bx_option( 'bricks_global_classes' )`, change items in place, keep ids, and save with `bx_save_classes` (it checks unique ids and names).
  - Elements refer to classes by **id** in `_cssGlobalClasses`.
- **Variables** (`bricks_global_variables`): items with `id`, `name` (no `--`), `value`, optional `category`. Names must be unique across variables and palette colours.
- **Palettes** (`bricks_color_palette`): palettes holding `colors[]`. A colour can carry `light`/`dark` and legacy `hex` values; a legacy `hex` can win, so check the rendered `--bricks-color-<id>` afterwards.
- **Theme styles** (`bricks_theme_styles`): keyed by id. Each has `label` and `settings`.
  - The groups are `typography` (`typographyBody`, `typographyHeadings`, `typographyHeadingH1`…), `section`, `container`, `button`, `general`, `contextualSpacing`, `css`…
  - **Conditions sit inside settings:** `settings.conditions.conditions = [ [ 'id' => …, 'main' => 'any' ] ]` (checked in the 2.5 source).
  - A real stored example is in `structure.md`.
  - Theme styles imported from the template library arrive **without conditions**, so they do nothing until given some.
- With CSS loading set to external files, the bx option writers regenerate CSS for you.

## Workflow: restyle a site safely

1. Read the current system and the naming convention. Reuse existing tokens before adding any.
2. Change **tokens first** (variables and palette), then classes, then theme styles. Elements inherit through those layers; touch element settings only for true exceptions.
3. When consolidating, remove the now-redundant overrides on element IDs. Element-ID styles beat classes, so leftovers would block the new system.
4. Check with `lint.php all`, `boxes.js` before and after at five widths, and `css-rules.js` on a few key elements.

## Starting from Bricks' own system

- Wireframes and design sets bring a complete token set: `--brxw-space-*`, `--brxw-text-*`, `--brxw-grid-*`, radius, ratios, shadows and transitions. Some sets add a brand colour layer. See `structure.md`.
- If a site already has `brxw-` variables, extend them instead of adding a parallel scale.
- `bricks library show <name>` lists the variables a template needs that the site lacks.

## More from the Academy

- **Four layers:** values (palette, variables, scales) → rules (theme style) → classes → components. Name by purpose (`text-muted`, not `grey-text`).
- **Color Manager:** a colour named `brand` is `--brand`, with shades `--brand-d-1…9` and `--brand-l-1…9`. Optional utility classes are `.bg-*`, `.text-*`, `.border-*`… Generate only the ones you use.
- **Scales:** regenerating a fluid typography or spacing scale replaces every variable in that category, and manual edits are lost. Add steps with the scale tools. 2.5 adds "Numeric (reverse)" (`--h6` … `--h1`).
- **Theme styles:** need conditions; the default loading is "most specific" only. The Stylesheet group is not breakpoint-aware. Contextual spacing (theme style) handles margins inside rich text and post content.
- **2.5 class safety:**
  - Saves merge per item, and a clash on the same class asks which version wins.
  - "Missing class name/ID" badges mark broken imported classes.
  - Generate Classes (BEM, SUIT and others) can rename globally or duplicate and replace.
- **Undo, 2.5:** route-B writes to these options are recorded in global data revisions (source "cli"). Use `wp bricks history list <globalClasses|globalVariables|colorPalettes|themeStyles|components> [<item id>]`, then `restore <entry> --user=<admin>`.

## Gotchas

- Renaming a variable rewrites only Bricks-managed `var(--old)` references. Use `find.php css:--old` to see what else refers to it.
- 2.5 can block variable or colour adds, removals and renames while repairs run; Force Save does not bypass this. Wait and retry.
- A theme style without conditions never applies. "Load all matching" (Bricks › Settings › General) changes which styles combine.
- Class edits on live pages are held in the draft when 2.5 drafts are on.
