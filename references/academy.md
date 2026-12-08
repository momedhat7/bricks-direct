# Using the Bricks Academy

The Academy (academy.bricksbuilder.io) is Bricks' own documentation. It covers 854 pages as of December 2026 and describes Bricks 2.5. When a behaviour, setting or limit matters, look it up instead of guessing. It takes one command.

```bash
bricks academy search popup limit                     # best pages, by title, headings and description
bricks academy read /builder/features/popup-builder "popup limit"   # one section as Markdown
bricks academy read /builder/dynamic-content/query-loop             # a whole page
bricks academy hooks render element                   # PHP hooks only (index: hooks.md)
bricks academy schema heading                         # official JSON schema of an element's settings
```

- **Index:** `/content-index.json` lists every page with its title, headings and a `.md` alternate. The tool caches it for 7 days in `~/.cache/bricks-direct`; pass `refresh=1` to download again.
- **Schemas:** `/downloads/bricks-schema.zip` holds JSON Schema files for elements, controls, global data, and page and template settings.
  - The zip lags the site: it said 2.4.3 while the pages said 2.5-beta2.
  - **The installed version wins.** `bricks schema <element>` reads the controls of the Bricks that is actually running.
- **Docs describe the latest Bricks.** Check `bricks status` for the site's version. Features marked "since 2.5" don't exist on 2.4.

## Where things are

| Topic | Page (`bricks academy read <path>`) |
|---|---|
| The data model (elements, areas, settings, global options) | `/developer/schema` · element envelope `/developer/schema/elements/common/element` |
| AI abilities, PHP abilities, WP-CLI, drafts by agents | `/builder/features/ai-abilities-and-skills` |
| `wp bricks` CLI: drafts, global history, CSS regeneration | `/developer/guides/bricks-cli` |
| Code signatures, code review, `echo:` allow-list | `/builder/features/code-signatures` · `/builder/features/code-review` |
| Custom code locations | `/builder/features/custom-code` |
| Components: properties, repeater properties, variants, slots | `/builder/features/components` |
| Element conditions | `/builder/features/element-conditions` |
| Interactions | `/builder/features/interactions` |
| Popups | `/builder/features/popup-builder` |
| Templates, conditions, scoring, default templates | `/builder/features/an-intro-to-templates` · `/builder/features/template-settings` |
| Menus, mega menus, offcanvas | `/builder/features/menu-builder` · `/builder/elements/general/offcanvas` |
| Query loops (posts, terms, users, API, array) | `/builder/dynamic-content/query-loop` · `/builder/dynamic-content/query-data-from-apis` |
| Query filters, indexing, global filters | `/builder/dynamic-content/query-filters` · `/builder/dynamic-content/global-filters-filter-manager` |
| Dynamic data tags and modifiers | `/builder/dynamic-content/dynamic-data` |
| Forms, actions, submissions, frontend posts | `/builder/elements/general/form` · `/builder/features/save-form-submissions` · `/builder/features/create-update-posts-on-the-frontend` |
| Theme styles, classes, variables, colours, scales | `/builder/styling/theme-styles` · `/builder/styling/global-css-classes` · `/builder/styling/global-variables-manager` · `/builder/features/color-manager` · `/builder/styling/fluid-typography` |
| Cascade layer, layout elements | `/builder/styling/cascade-layer` · `/builder/styling/layout` |
| Drafts, site versions, review links, global data revisions | `/builder/interface/drafts` · `/builder/interface/site-versions` · `/builder/interface/global-data-history` |
| Builder access and capabilities | `/builder/interface/builder-access` |
| Moving data between sites | `/builder/features/global-import-export` · `/builder/features/remote-templates` · `/builder/features/remote-components` |
| Lazy loading, preload, asset loading | `/builder/features/lazy-loading` · `/developer/guides/asset-loading` |
| Frontend JS events | `/developer/guides/custom-javascript-events-in-bricks` (summary: `frontend-js.md`) |
| WooCommerce | `/integrations/woocommerce/woocommerce-builder` · `/integrations/woocommerce/advanced-modular-elements` |
| Known issues and troubleshooting | `/builder/setup/known-issues` · `/builder/setup/troubleshooting` |
| Settings (every Bricks › Settings tab) | `/builder/setup/settings` |

## How this skill uses it

- `best-practices.md` and the `domains/*.md` playbooks summarise the Academy rules, with the source page named. Re-read the page when a rule is close to the edge of what you are doing.
- Settings the Academy names map onto the keys `bricks schema` shows. When the two disagree, trust the installed version, and say so in your report.
- Quote the Academy sparingly in reports. Link the page instead (`https://academy.bricksbuilder.io<path>/`).
