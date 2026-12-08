# How Bricks builds its own templates

This reference comes from a script analysis of all 247 premade templates in the Bricks library, December 2026:
- 180 **Wireframes** (4,206 elements);
- 67 **Design set** pages (3,157 elements, from 7 brand sets).

They are the best evidence of how Bricks' authors intend sites to be built. Use them two ways:
- **Insert them:** `bricks library list|show|insert` (below).
- **Copy their conventions** when you build from scratch.

## The rules, with the evidence

| Rule | Evidence |
|---|---|
| **Style through classes, not element IDs.** Element settings hold content (text, tag, link, icon, image). Styles go on global classes. | 4,121 of 4,206 wireframe elements carry a class; only 11 carry their own style settings. Design sets: 247 of 3,157, mostly hide flags. |
| **One BEM namespace per section, plus a few shared utilities.** The root class is `brxw-<section>-NN`, children are `…__content-wrapper`, `…__title`, `…__media`. Shared helpers are `brxw-tagline`, `brxw-lede`, `brxw-button-group`, `brxw-list-none`, `brxw-clickable-parent`. | 1,529 of 2,182 class uses are BEM elements (`__`); modifiers (`--`) are rare (20). 2.5's Generate Classes produces the same shape. |
| **Label the structure.** Wrappers get role names: Content Wrapper, Media Wrapper, Button Group, Tagline, Lede, Media. | 3,373 of 4,206 elements are labelled. Headings and buttons usually are not, because their text identifies them. |
| **No CSS ids.** | 0 `_cssId` in wireframes; 8 in design sets, for anchors and JS. |
| **Skeleton:** `section > container > block/div > content`. Card grids are a block (grid) of blocks. Single templates wrap everything in a Div with `tag: article`. | The commonest chains are `section > container` (154), `… > block` (152) and `… > block > block` (107). Typical depth is 4, the maximum 11–14. |
| **Section rhythm lives in the theme style,** not on each section. | Theme style `section.padding` = `var(--brxw-section-space-vertical)` / `-horizontal`; `section._rowGap` = `var(--brxw-container-gap)`; `container.width` = `var(--brxw-container-width)`. |
| **Responsive: fluid variables first, then one breakpoint.** Overrides sit on classes, mostly at `mobile_landscape`. | Class overrides: mobile_landscape 273, mobile_portrait 76, tablet_portrait 55. Spacing and type use `clamp()` variables, so most values never need a breakpoint. |
| **Grids use variables.** `_gridTemplateColumns: var(--brxw-grid-3)`, then `var(--brxw-grid-2)` or `var(--brxw-grid-1)` at smaller breakpoints. | `--brxw-grid-N` = `repeat(N, minmax(0, 1fr))`; 342 grid declarations on classes. |
| **Headings open the section.** The small label above a title comes *after* the heading in the DOM and is lifted visually with `_order: -1` (`.brxw-tagline`). | The hero, intro and section templates all do it. Screen readers meet the heading first. |
| **Semantic tags through `tag`:** `p` for text, `figure` for images (`caption: none`), `ul`/`li` on Div, Block or Container for lists of cards, `address`, `nav`, `article`, `aside`. | text-basic `p` 546, image `figure` 185, div `li` 276, block `li` 178, container `ul` 36. |
| **Card lists are Block/Container `ul`/`li` plus a list-reset class.** Keep the markers off on purpose. For bulleted text, use a Div. | `.brxw-list-none` (no list style, no padding) is used 98 times. |
| **Whole-card links:** a link inside the card, stretched over it. | `.brxw-clickable-parent > a::after { position:absolute; inset:0 }`, with the card relative. Never nest links. |
| **Linked wrappers:** a Div with `tag: a` plus the native `link` (with `ariaLabel` for icon-only links). | Social icons in profile sections. |
| **Decorative icons** get `aria-hidden: true` as an attribute. | 52 uses. |
| **Images:** default (lazy) loading, `eager` only above the fold. Alt comes from the media library, or dynamic data in loops. | eager on 15 of 323 images. |
| **Custom CSS:** class CSS uses real selectors (`.brxw-intro-02 [class*="tagline"]`, nested CSS allowed). Element CSS uses `#brxe-<id>`. Never a stored `%root%`. | 277 class CSS blocks; 10 element CSS blocks; 0 with `%root%`. |
| **Few interactions and conditions** in reusable sections. They are page logic. | 1 interaction across 180 wireframes. |

## The token set they build on (wireframes, 142 variables)

| Category | Variables |
|---|---|
| Layout | `--brxw-container-width` (140rem), `--brxw-container-gap`, `--brxw-grid-gap`, `--brxw-content-gap`, `--brxw-section-space-vertical` / `-horizontal`, `--brxw-text-width-s/m/l` (measure, e.g. 45ch), `--brxw-title-width-*` |
| Spacing | `--brxw-space-3xs … 5xl`, aliases of `--brxw-space-fluid-*` (`clamp()`) |
| Typography | `--brxw-text-xs … 5xl` (aliases of `--brxw-text-fluid-*`), `--brxw-card-title-size`, `--brxw-line-height-body` / `-heading` |
| Grids | `--brxw-grid-1 … 12`, plus asymmetric `--brxw-grid-1-2`, `-1-3`, `-2-1` |
| Radius, shadows, ratios, transitions | `--brxw-radius-xs … xl, full`; `--brxw-shadow-xs … xl`; `--brxw-ratio-square, landscape, portrait, widescreen, golden…`; `--brxw-transition-s/m/l` |
| Colours | `--brxw-color-neutral-25 … 950`, transparent variants, `--brxw-color-overlay` |

- **Semantic aliases:** names point at a scale, e.g. `content-gap` → `space-m` → `space-fluid-m`. Change the scale and every alias follows.
- **Design sets:** a brand layer over the same system.
  - Brand colours are variables with a set prefix (`--karlson-neutral-25 … 950`, `--digital-primary-100 …`).
  - The palette only points at them (`raw: var(--karlson-neutral-950)`).
  - A theme style sets fonts and colours, including `text-wrap: balance` for body text and `pretty` for headings.

## Theme style, as stored (a real example)

```php
'settings' => [
  'typography' => [ 'typographyBody' => [ 'font-size' => 'var(--brxw-text-m)', 'line-height' => 'var(--brxw-line-height-body)' ],
                    'typographyHeadingH1' => [ 'font-size' => 'var(--brxw-text-4xl)' ], /* …H2 to H6, typographyHeadings for all */ ],
  'section'    => [ 'padding' => [ 'top' => 'var(--brxw-section-space-vertical)', 'bottom' => '…', 'left' => 'var(--brxw-section-space-horizontal)', 'right' => '…' ], '_rowGap' => 'var(--brxw-container-gap)' ],
  'container'  => [ 'width' => 'var(--brxw-container-width)' ],
  'button'     => [ 'typography' => [ … ], 'background' => [ 'raw' => 'var(--brxw-color-neutral-950)' ], 'border' => [ … ], 'outlineBorder' => [ … ] ],
  'contextualSpacing' => [ 'contextualSpacingRemoveDefaultMargins' => [ 'p', 'h1,h2,h3,h4,h5,h6' ], 'contextualSpacingHeading' => '1em', 'contextualSpacingParagraph' => '1em' ],
  'conditions' => [ 'conditions' => [ [ 'id' => 'abcdef', 'main' => 'any' ] ] ],
]
```

## Using the library

```bash
bricks library list wireframes pricing            # 247 templates: name, source, bundle, type, size
bricks library show pricing-section-02            # outline with labels and classes; variables this site lacks
bricks library insert hero-section-01 120 position=start          # route A (official ability) when abilities are on
bricks library insert faq-section-01 120 route=direct dry=1       # route B plan: what would be added
```

- **Route A:** `bricks/insert-remote-template`.
  - It imports missing classes, variables and palettes, with rollback.
  - `assets=all` also updates matching ones and imports the theme style. Treat that as a design-system change and ask first.
- **Route B** uses the same "missing" semantics:
  - a class whose **name** already exists keeps the site's styles;
  - images become Bricks placeholders unless `images=1`;
  - ids are fresh;
  - every bx guard applies.
- **Both:**
  - Bricks' own library data contains some class ids it never defines (CTA Section 04's buttons, for example). `library insert` removes those dangling references; `lint` shows them otherwise.
  - Fetching the library needs an active Bricks license on the site. That is the same request the builder's Browser makes.
- **After inserting:**
  - replace the placeholder copy and images;
  - set real alt text;
  - keep the heading order (one h1 per page);
  - run `bricks lint <post>` and `bricks verify <post>`.

## When you build from scratch instead

- Copy the skeleton, the BEM class naming, labels, variable-driven grids and spacing, and the tagline order.
- If the site already uses the `brxw-` tokens, after any library insert, reuse them instead of inventing parallel ones (`get-design-context` or `bricks dump site` shows them).
- Patterns in `patterns/` follow these conventions:
  - labels;
  - heading-first order (`bxp-tagline`);
  - `ul`/`li` card lists with `bxp-list-none`;
  - stretched-link cards (`bxp-card--link` + `bxp-stretched-link`);
  - `aria-hidden` decorative icons;
  - `--brxw-*` tokens used when the site has them.
