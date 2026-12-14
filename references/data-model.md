# Bricks data model (checked against Bricks 2.4.6)

On another version, check with `scripts/schema.php` (controls) and `scripts/dump.php` (stored data). Real stored values beat any document, including this one.

## Contents
1. Where things are stored
2. Elements
3. Setting keys and value shapes
4. Templates and conditions
5. Global classes, variables, palettes, theme styles, components
6. Page settings and the Code element
7. Nestable elements (nav, dropdown, slider, tabs, accordion)
8. Clipboard JSON (paste into the builder)
9. Revisions and CSS files

## 1. Where things are stored

| What | Where |
|---|---|
| Page or template content | post meta `_bricks_page_content_2` (a serialized PHP array of elements) |
| Header template | post meta `_bricks_page_header_2` on the template post |
| Footer template | post meta `_bricks_page_footer_2` on the template post |
| Page settings (custom CSS, scripts, SEO, body classes) | post meta `_bricks_page_settings` |
| Render with Bricks instead of the WP editor | post meta `_bricks_editor_mode` = `bricks` |
| Template type | post meta `_bricks_template_type` on post type `bricks_template` (header, footer, content, section, archive, search, error, popup, …) |
| Template conditions and preview settings | post meta `_bricks_template_settings` → `templateConditions` |
| Global classes | option `bricks_global_classes` (+ `bricks_global_classes_timestamp`, `_categories`, `_locked`) |
| Variables | option `bricks_global_variables` (+ `bricks_global_variables_categories`) |
| Colour palettes | option `bricks_color_palette` |
| Theme styles | option `bricks_theme_styles` |
| Components | option `bricks_components` |
| Global queries | option `bricks_global_queries` |
| Bricks settings | option `bricks_global_settings` (`cssLoading`, `customCss`, `abilitiesApi`, `disableBricksCascadeLayer`, …) |
| Breakpoints (when customised) | option `bricks_breakpoints` |

Bricks defines these names as `BRICKS_DB_*` constants in `functions.php`. On an unfamiliar version, `grep "define( 'BRICKS_DB_" functions.php` gives the current list.

## 2. Elements

An area is a flat list. The hierarchy comes from `parent` and `children`:

```php
[ 'id' => 'k3x9qa', 'name' => 'heading', 'parent' => 'p0s1te', 'children' => [], 'settings' => [ 'text' => 'Hello', 'tag' => 'h2' ], 'label' => 'Hero title' ]
```

- `id`: six lowercase letters or digits, unique within the area. The frontend uses it as `#brxe-<id>` (or `.brxe-<id>`), so keep ids stable.
- `name`: the element type. List the types with `schema.php`.
- `parent`: `0` for the top level. Each parent id must exist and must list the child in its `children`.
- `children`: render order. Top-level order is the order of the flat array.
- `settings`: an associative array. It is empty for a bare element.
- `label`: an optional name shown in the builder's structure panel.
- Component instances carry `cid` (the component id) and the component's property values. Their inner layout comes from the component, so do not give them children of their own.

- **Custom selectors (2.0+):** `selectors` sits next to `settings`: `[ [ 'id' => 'a1b2c3', 'selector' => '& > span', 'settings' => [ …same keys as settings… ], 'label' => '…' ] ]`. Global classes can carry the same list. `bx_diff`, the push review and `lint` all cover it.
- **Envelope:** the official schema lists eight fields: `id`, `name`, `parent`, `children`, `settings`, `selectors`, `label` and `themeStyles`. Component instances add `cid` and their instance values. Leave unknown envelope fields in place when you edit.
- **Loop items** don't get the automatic `#brxe-<id>` on the frontend unless a CSS id is set. Target them by class or with Self, never by copied id.

Sections normally sit at the top level. Templates of type `section` can be inserted into pages through the Template element.

**Links** (`link` settings): `[ 'type' => 'external', 'url' => … ]`, `[ 'type' => 'internal', 'postId' => 12 ]`, a dynamic URL as `[ 'type' => 'meta', 'useDynamicData' => '{post_url}' ]` (30 of 30 in Bricks' own templates), plus `media`, `taxonomy`, `lightboxImage` and `lightboxVideo`. Any other type renders an `<a>` without `href`; `lint` flags it. Optional keys: `newTab`, `rel`, `ariaLabel`, `title`.

**Official schemas.** `bricks academy schema <element>` shows the Academy's JSON schema (keys, control types, options, defaults). `bricks schema <element>` shows the controls of the installed Bricks. Use the installed one when they differ.

## 3. Setting keys and value shapes

- **Breakpoints and states as suffixes:** `_padding:tablet_portrait`, `_background:hover`, `_typography:mobile_landscape:hover`. The bare key is the base breakpoint, which is desktop unless the site uses mobile-first breakpoints. The default widths are tablet_portrait 991, mobile_landscape 767 and mobile_portrait 478. `dump.php site` prints the site's real ones.
- **Style keys start with `_`** and are shared by all elements and global classes: `_margin`, `_padding`, `_width`, `_display`, `_direction`, `_gap`, `_typography`, `_background`, `_border`, `_boxShadow`, `_cssCustom`, `_cssId`, `_cssClasses`, `_cssGlobalClasses`, `_attributes`, `_conditions`, `_interactions`, `_hidden`.
- Shapes seen in stored data:

```php
'_typography' => [ 'font-family' => 'Inter', 'font-weight' => 400, 'font-size' => '16px', 'line-height' => '1.5', 'color' => [ 'hex' => '#1d1d1b' ], 'text-align' => 'center' ],
'_margin'     => [ 'top' => '24px', 'right' => '0', 'bottom' => '0', 'left' => '0' ],
'link'        => [ 'type' => 'external', 'url' => '/specials/', 'newTab' => true ],   // native links; no fake <a> tags or href attributes
'image'       => [ 'id' => 123, 'url' => 'https://…/file.jpg', 'size' => 'full' ],     // media library; external: [ 'url' =>, 'external' => true ]
'_cssGlobalClasses' => [ 'a1b2c3' ],          // global class ids, not names
'_cssClasses' => 'plain-class other-class',   // plain class names, space separated
'_cssId' => 'hero',                           // replaces the default brxe-<id> HTML id
```

- **Colours:** `[ 'hex' => '#…' ]`, `[ 'raw' => 'var(--brand)' ]`, or a palette reference such as `[ 'id' => '<palette colour id>' ]`. Copy the shape the site already uses.
- **`_cssCustom`** stores real selectors: `#brxe-<id>` (or the element's `_cssId`, `.brxe-<id>` inside components). The builder shows `%root%`, but it converts that token only when saving through the builder. Written directly, `%root%` reaches the page as text and matches nothing.
- **Loops:** `hasLoop => true` plus a `query` array on the looping element. Look at an existing loop on the site with `dump.php … <id>` and copy its shape.
- **Conditions (`_conditions`):** a list of OR groups, each a list of AND items. **Interactions (`_interactions`):** a list of trigger/action rows that point at targets. Copy shapes from an element on the site that already has them.

When unsure, set the value once in the builder, read it back with `dump.php`, and copy that.

**Global options at a glance** (from the Academy data model):
- `bricks_color_palette`: a list of palettes `{ id, name, colors: [ { id, raw: 'var(--primary)', light, dark } ] }`. The Color Manager names variables after the colour (`primary` → `--primary`; shades `--primary-d-1` … and `-l-1` …). `raw` is what settings store.
- `bricks_breakpoints`: `{ key, label, width, icon }`, one entry with `base: true`. Setting suffixes use `key`.
- `bricks_pseudo_classes`: a flat list of strings (`[':hover', ':active', ':focus', …]`).
- `bricks_global_variables`: `{ id, name (no --), value, category }`. Only variables with a name and a non-empty value are output.
- `bricks_global_filters` (2.5): shared filter definitions; elements link to them by id.

- **Typography** (`_typography`): `font-family` holds one family, `fallback` the rest of the stack; `text-wrap` (`balance`, `pretty`…) exists since 1.11.1.
- **Transform** (`_transform`): `rotateX/Y/Z` and `skewX/Y` are written with `intval()` + `deg`, so only whole degrees survive.
- **Grid placement** (`_gridItemColumnSpan`, `_gridItemRowSpan`) is a control of layout elements only; `_gridItemJustifySelf` also exists on images. Check with `bricks schema <element> gridItem`.

## 4. Templates and conditions

```php
update_post_meta( $tpl, '_bricks_template_type', 'header' );
update_post_meta( $tpl, '_bricks_template_settings', [ 'templateConditions' => [ [ 'main' => 'any' ] ] ] );
```

- `main` is one of: `any`, `frontpage`, `postType` (+ `postType => ['page']`), `ids` (+ `ids => [12, 34]`), `terms` (+ `terms => ['category::5']`), `archiveType`, `search`, `error`.
- Add `exclude => true` to turn a row into an exclusion.
- When several templates match, the more specific one wins: `ids` beats `postType`, which beats `any`.
- When no template's conditions match, Bricks falls back to the first published template of that type, unless "Disable default templates" (`defaultTemplatesDisabled`) is on. So a header with no conditions can still be the site's header. `dump.php templates` lists conditions.
- A template's elements live in the area that matches its type: header templates in `_bricks_page_header_2`, footers in `_bricks_page_footer_2`, everything else in `_bricks_page_content_2`.

- **Date and time conditions** (`date`, `time`, `datetime`) compare against `current_time()`, the site's timezone (Settings › General, UTC unless set). `date` compares `Y-m-d` strings. For "until the end of Dec 31 in New York" (UTC-5) on a UTC site, use `{"key":"datetime","compare":"<","value":"2027-01-01 05:00"}`. A page cache keeps serving the old result until it is cleared.

## 5. Global classes and other global data

- **Class:** `[ 'id' => 'a1b2c3', 'name' => 'card', 'settings' => [ …same keys as elements… ], 'modified' => time(), 'user_id' => 1 ]`.
  - Names must be unique. Elements refer to a class by its id.
  - To rename a class, change only its `name`, never its id.
  - Classes cannot style elements that are not on the page. Unused classes cost nothing on the frontend.
- **Saving:** `bx_save_classes` checks ids and names and updates the timestamp. Bricks uses the timestamp to tell open builders that classes changed.
- **Variables, palettes, theme styles, components:** these are lists stored in the options above. Read one first with `dump.php option <name>`, then change items in place and keep their ids.
- **Theme styles** apply only when `conditions` are set; use `[ [ 'main' => 'any' ] ]` for sitewide. Free CSS goes in the theme style's `css` group, under `stylesheet`.
- **Palettes:** a legacy `hex` on a colour can win over its `light` value. After you change a colour, check the rendered `--bricks-color-<id>`.

- **Native class CSS** is printed as `.class.brxe-<element type>`, one class heavier than the class's own custom CSS (`css.md`, trap 10).
- **Breakpoints:** `\Bricks\Breakpoints::get_breakpoints()`; custom ones live in the `bricks_breakpoints` option and only count while `customBreakpoints` is on in `bricks_global_settings`.

## 6. Page settings and the Code element

- **`_bricks_page_settings`:** `customCss`, `customScriptsHeader`, `customScriptsBodyHeader`, `customScriptsBodyFooter`, plus SEO and body-class keys. Save it with `bx_save_settings`. It slashes the value and confirms backslashes survived.
  - Bricks prints the page scripts and the global ones (Bricks > Settings > Custom code) through `stripslashes_deep` (`includes/assets.php`, `includes/frontend.php`). A backslash that is stored correctly still vanishes on the page: `/\s+/` arrives as `/s+/`, `\p{L}` as `p{L}`, and the script runs without an error but does the wrong thing. Write these scripts without backslashes, for example build a regex from `String.fromCharCode(92)`. This is also why the global scripts on many sites are stored with `\'` around every quote.
- **Code element:** `code` (HTML/PHP), `cssCode`, `javascriptCode`, `executeCode`, `signature`.
  - With `executeCode` set, `cssCode` and `javascriptCode` are printed as real `<style>`/`<script>` without a signature.
  - The `code` field runs only with a valid `signature`, which only Bricks can produce. To get one, regenerate code signatures under Bricks > Settings > Custom code, or save the element in the builder. Direct writes to `code` show "signature not valid" until then.
  - Without `executeCode`, everything in the element is shown as a code snippet, not run.
  - For CSS or JS scoped to one page or template, use page settings (`customCss`, `customScripts*`), not a Code element (best-practices.md §1). Keep long CSS in a source file and write it in from a script, so the file stays the source of truth.

**Page settings keys** (`_bricks_page_settings`, from the 2.5 controls): `bodyClasses`, `headerDisabled`, `footerDisabled`, `popupDisabled`, `disableLazyLoad`, `customCss`, `customScriptsHeader`, `customScriptsBodyHeader`, `customScriptsBodyFooter`, `documentTitle`, `metaDescription`, `metaKeywords`, `metaRobots`, `sharingTitle`, `sharingDescription`, `sharingImage`, `onePageNavigation*`, `scrollSnapType`, `scrollSnapSelector`, `scrollSnapAlign`, `scrollMargin`, `scrollPadding`, `scrollSnapStop`, `siteLayout`, `siteBackground`, `contentMargin`.
- Scripts need `unfiltered_html`.
- `postTitle` and `postName` are applied by the builder's "Save new title/permalink" button. Change those through WordPress (`wp post update`), not page settings.

**Template settings keys** (`_bricks_template_settings`):
- `templateConditions` (items: `main`, `exclude`, `hookName`, `hookPriority` for section templates injected at a WordPress action);
- `templatePreviewType` / `templatePreviewPostId` / `templatePreviewTerm` / `templatePreviewAuthor` / `templatePreviewSearchTerm` (preview only, never a condition);
- header: `headerPosition`, `headerWidth`, `headerAbsolute`, `headerSticky`, `headerStickyOnScroll`, `headerStickySlideUpAfter`, `headerStickyScrolling*`;
- footer (2.5): `footerReveal`;
- popup: `popup*` and `template_interactions`;
- password: `passwordProtectionSource|Password|BypassLoggedIn|Schedule|StartDate|EndDate`.

## 7. Nestable elements

Their inner structure is real elements with `_hidden` markers. Copy an existing instance, or build one in the builder and read it back with `dump.php`. Nav (Nestable), as Bricks builds it:

```
nav-nested                       mobileMenu: 'never' (or a breakpoint key), ariaLabel
  block  tag ul  _hidden: { _cssClasses: 'brx-nav-nested-items' }
    text-link                    a top-level link
    dropdown                     text, link; megaMenu: true + megaMenuSelector: '#full-width-ancestor' for a full-width panel
      div tag ul  _hidden: { _cssClasses: 'brx-dropdown-content' }
        text-link …              non-mega children are wrapped in <li class="menu-item"> on render; mega-menu children are not, so give the mega panel's top child tag li
```

- `nav-menu` renders a WordPress menu (`menu` = menu term id). With `submenuStatic => true`, submenus open as an accordion, which suits off-canvas mobile panels.
- `slider-nested`, `tabs-nested`, `accordion-nested` and `offcanvas` follow the same pattern. Slider options live in settings, and some sites keep extra Splide options as a JSON string in `options`. Bricks centres slide content by default, so set the alignment explicitly.
- Element types from add-on plugins show up in `schema.php` under their own names.

## 8. Clipboard JSON (paste into the builder)

When the user would rather paste a section into the builder than have you write to the database:

```json
{ "content": [ /* flat elements as above */ ], "source": "bricksCopiedElements", "sourceUrl": "https://site.example", "version": "2.4.6", "globalClasses": [ /* full class objects used by content */ ] }
```

The user copies it to the clipboard and pastes it onto the builder canvas. Element ids are regenerated on paste. Run `bx_check` on `content` first: a broken tree pastes as nothing.

## 9. Revisions and CSS files

- **Revisions:** builder saves create WordPress revisions carrying the Bricks meta. `bx_snapshot` does the same, through Bricks' own routine when it exists (2.4+), and restores the full page from the builder's revision list. When a post has no Bricks data yet, there is nothing to snapshot.
- **CSS loading method `inline`** (the default): CSS is generated on each request, so nothing needs regenerating.
- **CSS loading method `file`:** each post has `uploads/bricks/css/post-<id>.min.css`. `bx_save` regenerates the file for that post. Changes to classes, variables, palettes or theme styles need `wp bricks regenerate_assets`; the bx option writers run it for you.
