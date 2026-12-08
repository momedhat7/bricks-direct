# Task map: official Bricks skill areas, without MCP

Each row covers one area of the official Bricks skills pack.
- **Route A** lists the abilities to run with `scripts/ability.php run <name> '<json>'`. Read each one's contract with `ability.php describe <name>` before the first call.
- **Route B** is the direct fallback, for when abilities are unavailable or cannot express the change.

Ability names come from Bricks 2.4.6. `ability.php list <word>` shows what your version has; names come and go between releases.

If the official pack (codeerhq/bricks-skills) is installed, load its skill for the area. Run every `bricks-*` tool or `bricks/*` ability it mentions through `ability.php`. Its `mcp-adapter-execute-ability` with `ability_name` and `parameters` becomes `ability.php run <ability_name> '<parameters>'`.

| Area | Route A: abilities | Route B: direct |
|---|---|---|
| Orientation, planning a brief | `start-here` (`{"responseFormat":"detailed"}` for the full guide), `get-builder-guide` (topic: elements, layout, styling, dynamic-data, query-loops, components), `get-mcp-version`, `checkout-site-repository` | `dump.php site`, `pages`, `templates` |
| Exact small edits (text, a label, a class or variable value) | `commit-exact-site-edits` with `expectedValue` guards | `bx_find` + `bx_set` + `bx_save` |
| Known page, template, class or component | `resolve-agent-file` → edit the returned file → `commit-agent-file` (one idempotency key) | `bx_get` / `bx_save`, `bx_save_classes` |
| Edits across several pages or resources | `checkout-site-edit-map` → `commit-site-edit-plan`; for 2–25 targets `checkout-site-changeset` → `preview-site-changeset` → `apply-site-changeset` / `resume-site-changeset` | one script per target, each with `bx_backup` |
| Page elements | `get-page-structure`, `get-page-elements`, `add-element`, `update-element`, `batch-update-elements`, `remove-element`, `set-page-elements` (replaces the whole tree), `render-elements` | `bx_add`, `bx_set`, `bx_remove`, `bx_save` |
| New page or section from HTML/CSS, Figma, or a reproduced site | `convert-html-css-to-bricks-data`, `preview-html-css-page-import`, `commit-html-css-page-import` → `apply-html-css-page-import`; `commit-site-foundation` for a fresh site | author elements with `bx_add` specs, or give the user clipboard JSON (data-model §8) |
| Posts, pages, revisions | `find-post`, `create-post`, `duplicate-post`, `delete-post`, `list-revisions`, `get-revision`, `restore-revision`, `get-page-settings`, `set-page-settings` | `wp post create`, `bx_snapshot`, `bx_save_settings` |
| Design system: classes, variables, palettes, theme styles | `get-design-context` (`responseFormat: summary`), `list-global-classes`, `create-global-class`, `batch-create-global-classes`, `update-global-class`, `delete-global-class`, `list-global-variables`, `set-global-variables`, `set-global-variable-categories`, `generate-scale-variables`, `list-color-palettes`, `create-color`, `update-color`, `generate-color-shades`, `list-theme-styles`, `get-theme-styles`, `create-theme-style`, `update-theme-style`, `get-style-manager`, `set-style-manager`, `list-pseudo-classes`, `set-pseudo-classes`, `audit-design-system` | options `bricks_global_classes`, `bricks_global_variables`, `bricks_color_palette`, `bricks_theme_styles` via `bx_save_classes` / `bx_save_option` |
| Naming | `get-design-context`: follow what exists | `dump.php classes` |
| Components | `list-components`, `get-component`, `create-component`, `update-component`, `delete-component`, `extract-component-from-elements` | option `bricks_components`; instances carry `cid` |
| Templates and conditions; headers and footers | `list-templates`, `get-template`, `create-template`, `get-template-settings`, `set-template-settings`, `set-template-conditions`, `insert-template`, `list-remote-templates`, `insert-remote-template` | `_bricks_template_type`, `_bricks_template_settings` (data-model §4) |
| Menus and mega menus | `list-nav-menus`, `get-nav-menu`, `save-nav-menu`, `delete-nav-menu-items`, `delete-nav-menu` + element abilities for nav-nested / dropdown | `wp menu …` + data-model §7 |
| Nestable elements (slider, tabs, accordion, offcanvas) | `get-element-schema`, `add-element`, `update-element` | copy an existing instance; data-model §7 |
| Element settings and schemas | `list-element-types`, `get-element-schema` | `schema.php` |
| Query loops and global queries | `list-query-loop-types`, `update-element`, `list-global-queries`, `get-global-query`, `create-global-query`, `update-global-query`, `delete-global-query` | `hasLoop` + `query` on the element |
| Query filters | `list-query-filters`, `get-filter-element`, `update-filter-element`, `set-filter-target-query`, `reindex-filters` | filter element settings; reindex needs Bricks (route A or the admin screen) |
| Dynamic data | `list-dynamic-data-tags`, `preview-dynamic-tag` | tags such as `{post_title}` in text settings; custom providers are PHP in a child theme |
| Forms | `get-form-config`, `update-form-fields`, `update-form-actions`, `list-form-submissions` | form element `fields` / `actions` settings |
| Popups | `list-popups`, `get-popup-config`, `update-popup-settings` | template type `popup` + its template settings |
| Interactions and element conditions | `get-element-interactions`, `update-element-interactions`, `get-element-conditions`, `update-element-conditions` | `_interactions`, `_conditions` (copy an existing shape) |
| Media and icons | `upload-media`, `find-media`, `delete-media`, `list-icon-sets`, `set-disabled-icon-sets`, `list-custom-icons`, `upload-custom-icon`, `create-custom-icon-set` | `wp media import <file> --porcelain` → id → `image` setting |
| Custom fonts | `list-custom-fonts`, `get-custom-font`, `create-custom-font`, `update-custom-font`, `upload-custom-font-file` | none safe; use route A or the admin screen |
| Breakpoints | `list-breakpoints`, `set-breakpoints` | option `bricks_breakpoints`, then regenerate CSS |
| Bricks settings, reading settings | `list-settings-schema`, `get-global-settings`, `set-global-settings`, `get-reading-settings`, `set-reading-settings` | `bricks_global_settings` via `bx_save_option` (read first, keep unrelated keys) |
| Roles and builder access | `list-builder-permissions`, `upsert-builder-capability`, `set-builder-role-access`, `delete-builder-capability` | option `bricks_capabilities_permissions` |
| Sidebars | `list-sidebars`, `create-sidebar`, `update-sidebar`, `delete-sidebar` | option `bricks_sidebars` |
| Import/export between sites | `list-transfer-items`, `export-transfer-package`, `inspect-transfer-package`, `import-transfer-package` | `build-push.php` (three-way merge, undo) |
| WooCommerce | `get-woo-setup-status`, `plan-woo-setup`, `run-woo-setup`, `get-woo-setup-options`, `set-woo-setup-options` | Woo templates are Bricks templates (data-model §4) |
| Maintenance and performance | `regenerate-css-files`, `list-orphaned-elements`, `cleanup-orphaned-elements`, `get-system-information` | `wp bricks regenerate_assets`, `dump.php` (lists unreachable elements) |
| Custom code | Code element and page settings via element/page-settings abilities. `execute-php` runs arbitrary PHP on the site: avoid it, since WP-CLI already gives you PHP. | data-model §6 |
| Custom elements, controls, providers, child theme, hooks | none: these are PHP files in a child theme or plugin | write the files; check registration with `schema.php <element>` and `wp eval` |
| AI tab: abilities on or off | `list-ability-status` | `ability.php status` |
| Checking the result | `render-elements` (server render of elements) | `boxes.js`, `css-rules.js`, curl, screenshots (SKILL.md §5) |

Abilities enforce ownership and freshness. Writes need the digest or ownership token from a fresh read, and a stale token is refused. Chain each write from the latest read, keep an idempotency key stable across retries, and never invent a token.
