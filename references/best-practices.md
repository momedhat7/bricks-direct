# Bricks best practice: build it the way Bricks intends

What follows is the Bricks Academy's own guidance, checked against the 2.4.6 and 2.5 source. When this file doesn't settle a question, read the Academy. Every page has a markdown version: add `.md` to the path, e.g. `https://academy.bricksbuilder.io/builder/features/custom-code.md`. There is an index at `https://academy.bricksbuilder.io/llms.txt`. Prefer the Academy over memory and over third-party tutorials.

The output should be something the site owner can maintain in the builder. A result that only works because of hidden code, or that a designer cannot find and edit, has failed even when it looks right.

## 1. Where each kind of change belongs

**Rule: "Choose the smallest location that matches what you need"** (Academy, Custom code).

| Need | Put it in | Not in |
|---|---|---|
| A value the owner should change later (text, colour, spacing, image, link) | native element controls | custom CSS or a Code element |
| A look shared by several elements | a **global class** (native controls first, then the class's custom CSS) | the same settings repeated on each element ID |
| A one-off exception on one element | that element's own controls or **Style › CSS › Custom CSS** | a global class created for a single use |
| A value repeated across the site (spacing step, radius, brand colour) | a **global variable** or **palette colour**, named by purpose (`space-m`, `radius-card`) | a variable for every one-off value |
| Site-wide defaults (body text, headings, links, buttons, forms) | a **theme style** with conditions (start with one for the entire website) | many stacked theme styles that set the same property |
| CSS or JS for one page or template | **Settings › Page Settings › Custom Code** (`_bricks_page_settings`: `customCss`, `customScriptsHeader`, `customScriptsBodyHeader`, `customScriptsBodyFooter`) | a Code element on the page |
| Site-wide CSS, analytics, third-party embeds | **Bricks › Settings › Custom code** (wrap JS in `<script>`) | a page's custom code |
| A repeated pattern with per-use content | a **component** with **properties** (variants for design presets) | copies of the same section, or duplicated components for small text differences |
| Header, footer, archive and single layouts | **templates** with conditions | per-page copies |
| PHP or server-rendered HTML | a **Code element** with *Execute code* and a valid signature, only when PHP is really needed | anywhere else |

How styles stack, from weakest to strongest: theme style → global class → page settings → element ID → custom CSS. Element-ID styles beat class styles for the same property. So a value set on the element overrides its class: when making a style reusable, remove it from the element.

## 2. Classes

- Use class selectors for reusable states and child styling. Use element ID selectors only for one-off exceptions.
- Keep utility classes small and single-purpose. Avoid conflicting definitions of the same property across classes on one element.
- Write modifiers as a base class plus a modifier class (`.button` + `.button--ghost`). A modifier sets only what differs.
- Follow the site's naming convention (`dump.php classes`). With none, use lowercase kebab-case, BEM where it helps.
- Class names are stored without the dot. Renaming a class also rewrites that class's own custom CSS, but not CSS stored anywhere else.
- Removing a class from an element does not delete it.
- Bricks 2.5: `get-global-class-usage` shows where a class is used. Check it before renaming or deleting one: having no saved assignments does not prove a class is unused.

## 3. Variables, palettes, theme styles

- Name variables by purpose. Don't rename variables casually on a live site with custom CSS: renames rewrite only Bricks-managed `var(--old)` references, not custom CSS or external stylesheets.
- Palette colours are variables too, and names must be unique across both.
- Theme styles need conditions. A theme style without conditions never becomes active.
- The theme style's Stylesheet group is plain CSS and is not breakpoint-aware. Write your own media queries for the site's breakpoints.
- After large changes to variables, palettes or theme styles with CSS loading set to external files, regenerate CSS files (`bx_regen_all`, the `regenerate-css-files` ability, or `wp bricks regenerate_assets`).

## 4. Custom CSS selectors

- In the builder, `%root%` means the element or class wrapper. Bricks 2.5 adds `%selector%`, the wrapper plus the selected child selector and pseudo-class.
- These are **builder tokens**. Neither 2.4 nor 2.5 replaces them on the frontend. When writing stored data directly, use real selectors:
  - `#brxe-<id>`, or the element's `_cssId`;
  - `.brxe-<id>` inside components;
  - the class selector for global classes.
- Abilities normalise `%root%` for you.
- Upgrading to 2.5: desktop custom CSS saved under child selectors or pseudo-classes can start affecting the frontend. Check those after an upgrade.

## 5. Templates

- A template renders when it is published, has the right type, and its conditions match. The most specific match wins: individual pages, then terms or archives, then front page, then post type, then entire website.
- When no template matches, Bricks falls back to the first published template of that type, unless Bricks › Settings › "Disable default templates" is on. So a header without conditions may still be the site's header.
- "If the wrong template renders, check for another published template with a more specific matching condition."
- Section templates insert through hooks (hook name and priority), or through the Template element.

## 6. Code execution and security

- Grant *Execute code* to the fewest trusted users possible. Review code before signing it, and re-sign after every edit.
- Signatures must be regenerated after WordPress salts or keys change.
- Prefer page-level or element-level CSS and JS whenever PHP is not needed.
- `execute-php` and persistent PHP authoring abilities stay off unless `BRICKS_ENABLE_PHP_ABILITIES` is defined. Do not enable them for routine work; WP-CLI already gives you PHP.

## 7. Settings to leave alone

- **Cascade layer:** keep it on. Disabling it is "strongly discouraged".
- **CSS loading method:** inline styles is the default and is always current. External files need regenerating after changes.
- **Class chaining:** "Disable class chaining" changes selectors from `.my-class.brxe-*` to `.my-class`. Know which mode the site uses before writing CSS that must beat a class.

## 8. Bricks 2.5 drafts and versions

- Drafts are experimental and off by default. Use a page draft for one page, and a named site version when the work spans several pages. Review links let the client see the draft before it goes live.
- A page has one active draft at a time.
- Draft saves hold back changes that affect live content: page content and settings, templates, theme styles, breakpoints, the style manager, and classes, components or variables already used live. New, unused shared items save immediately.
- Publishing merges element by element with the live page and reports conflicts. Direct live edits are not silently lost, but expect conflict prompts.
- When the site has drafts enabled and the change needs client approval, prefer a draft (route A: `create-version`, `review-draft`, `list-review-links`, `publish-draft`) over a live edit.

## 9. Accessibility and semantics (built in, not bolted on)

- One `h1` per page and headings in order. Set heading levels with the `tag` setting, not by visual size.
- Real links use the native `link` setting; buttons that act use a `button` tag. Never fake links with custom attributes.
- Images need alt text: the media library's alt (used when `altText` is empty) or `altText` on the element (check with `schema.php image alt`). Decorative images get an empty alt.
- Landmarks: headers in header templates and footers in footer templates. The page body goes in the content area and needs no extra `<main>`, because Bricks adds one.
- Keep focus styles visible, and make text contrast meet WCAG AA. `scripts/a11y.js` checks a page and reports the colours involved.
- Outline (ghost) buttons use the brand colour as their text colour. A light brand colour such as yellow or pastel fails contrast on white. Prefer a solid button, or an underlined text link that inherits the text colour.
