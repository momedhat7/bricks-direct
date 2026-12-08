# Templates, headers and footers

**Read first:** `best-practices.md` §5 and data-model §4. See what exists with `dump.php templates`: each template with its type, status and conditions.

## Route A

| Task | Abilities |
|---|---|
| Read | `list-templates`, `get-template`, `get-template-settings` |
| Create | `create-template` (type: header, footer, content, section, popup, archive, search, error, Woo types) |
| Conditions | `set-template-conditions` (replaces the list); `set-template-settings` for other template settings |
| Use in a page | `insert-template` (copies its elements in); a Template element (`name: template`, `settings.template: <id>`) references it live |
| Library | `list-template-sources`, `list-remote-templates`, `insert-remote-template` |
| New shell from HTML/CSS | `commit-html-css-page-import` on an empty template (`documentPurpose: "page-content"`; no `<main>`) |

## Route B

- **Post type:** `bricks_template`. Set `_bricks_template_type` and `_bricks_editor_mode = bricks`.
- **Conditions:** `_bricks_template_settings['templateConditions']` = `[ [ 'id' => <6 chars>, 'main' => 'any' ], … ]`.
  - `main` is `any`, `frontpage`, `postType` + `postType: ['page']`, `ids` + `ids: [12]`, `terms` + `terms: ['category::5']`, `archiveType`, `search` or `error`.
  - Add `exclude: true` for an exclusion.
- **Elements:** stored in the area of the type: `header` → `_bricks_page_header_2`, `footer` → `_bricks_page_footer_2`, everything else → `_bricks_page_content_2`.
- **Template-specific CSS and JS:** the template's page settings (`customCss`, `customScripts*`), not a Code element.

## Which template renders

- The most specific match wins: individual ids, then terms or archives, then front page, then post type, then entire website.
- With no match, Bricks falls back to the **first published template of that type**, unless "Disable default templates" is on. A header without conditions can therefore still be the site header.
- A draft template never renders.
- When "the wrong header shows", list the published headers and their conditions (`dump.php templates`). Look for a more specific one.

## Headers

- Landmarks: the header template holds the `<header>` element. Use a Nav (Nestable) or a Nav menu for navigation (see `menus.md`).
- Sticky header: use the header template's settings (`headerSticky`, `headerStickyOnScroll`, `headerPosition`; read them with `get-template-settings`), not custom CSS.
- Watch stacking: the hero below can cover dropdowns. A `position: relative; z-index` on the header fixes it; put that in the header template's page-settings CSS.

## Checking

- **Published header/footer:** `verify.php <template id>` fetches the front page and checks the changed elements render there.
- **Section templates:** check them on a page that includes them.
- **Mega menus:** hover tests at the desktop widths, a keyboard pass (Tab, Enter, Escape), and the mobile panel at 375–991 px.
