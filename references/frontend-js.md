# Frontend JavaScript: events, helpers and assets

Use these when custom code has to react to Bricks on the frontend. Put the code in **Page Settings › Custom Code** (one page or template) or **Bricks › Settings › Custom code** (sitewide). Avoid Code elements for this (see `best-practices.md` §1). Source: `/developer/guides/custom-javascript-events-in-bricks` and the feature pages.

## Events (`document.addEventListener( name, e => … )`)

| Area | Events | `event.detail` |
|---|---|---|
| Forms | `bricks/form/submit` (before the AJAX call), `bricks/form/success`, `bricks/form/error` | `elementId`, `formData`, `res` |
| Popups | `bricks/popup/open`, `bricks/popup/close` | `popupId`, `popupElement` (it is `detail`, not `details`) |
| AJAX popups | `bricks/ajax/popup/start` → `…/end` → `…/loaded` → `bricks/popup/open` | `popupId`, `popupElement` |
| Query AJAX (load more, infinite scroll, AJAX pagination, filters) | `bricks/ajax/start`, `bricks/ajax/end`, `bricks/ajax/nodes_added` (new result nodes are in the DOM), `bricks/ajax/pagination/completed` (`queryUpdated`, `isPopState`), `bricks/ajax/pagination/history` (2.5, `queryIds`), `bricks/ajax/load_page/completed`, `bricks/ajax/query_result/completed`, `bricks/ajax/query_result/displayed` | `queryId` |
| Filter submit (2.4) | `bricks/filter/submit/start`, `bricks/filter/submit/end`. Only for AJAX submits from Filter - Submit, never when it redirects. | `queryId`, `filterId` |
| Tabs / accordion | `bricks/tabs/changed` (`activeIndex`, `activeTitle`, `activePane`), `bricks/accordion/open` (`openItem`), `bricks/accordion/close` (`closeItem`) | `elementId` |
| Animation | `bricks/animation/end/<interactionId>` | `el` |
| Clipboard (2.5) | `bricks/clipboard/success`, `bricks/clipboard/fail`. These **don't bubble**: listen on the element that owns the Copy interaction. | `text` |
| Mega menu (2.0) | `bricks/megamenu/repositioned` | `menuItem`, `submenu` |

**Orders worth knowing:**
- Infinite scroll: start → nodes_added → end → load_page/completed.
- Filters: start → end → query_result/completed → nodes_added → query_result/displayed.

**Re-initialise third-party scripts on `bricks/ajax/nodes_added`.** New results arrive after `DOMContentLoaded`, so they need it.

## Helpers

- **Popups:** `bricksOpenPopup( idOrNode, timeout, { popupContextId, popupContextType: 'post'|'term'|'user' } )` and `bricksClosePopup( idOrNode )`.
  - Popup limits apply to these calls too.
  - A looping popup is `.brx-popup[data-popup-loop="<queryId>"][data-popup-loop-index="<n>"]`.
- **Sliders:** Splide instances are in `window.bricksData.splideInstances['<element id>']`. Use the element id, **not** the CSS id. Wait about 250 ms after `DOMContentLoaded`.
- **Masonry:** after adding items yourself, call `bricksUtils.updateIsotopeInstance('<element id>')`.
- **Interaction "JavaScript (Function)":**
  - The function must be on `window`. Write its name without parentheses or `window.` (`myNs.open`).
  - The argument `%brx%` passes `{ source, targets, target }`.
  - With a selector target, the function runs once per matching element.

## Assets (enqueue only where Bricks doesn't)

Bricks loads libraries only on pages whose elements need them. When custom code needs one elsewhere, enqueue its handle in `wp_enqueue_scripts`. Use priority 13 for the 2.5 Leaflet runtime.

| Need | Handles |
|---|---|
| Slider (nestable) | `bricks-splide` (script and style) |
| Classic slider and carousel | `bricks-swiper` |
| Lightbox | `bricks-photoswipe`, `bricks-photoswipe-lightbox`, `bricks-photoswipe-caption` (script), `bricks-photoswipe` (style) |
| Masonry and metro | `bricks-isotope` |
| Animations | `bricks-animate` (style) |
| Tooltips | `bricks-tooltips` (style; `data-balloon` and `data-balloon-pos` attributes) |
| Datepicker | `bricks-flatpickr` |
| Choices.js | `bricks-choices-lib`, `bricks-choices-js`, `bricks-choices` (style) |
| Leaflet map (2.5) | `bricks-map-leaflet` (the runtime; it pulls in `bricks-leaflet`) |
| Icon fonts | `bricks-font-awesome-6`, `bricks-font-awesome-6-brands`, `bricks-ionicons`, `bricks-themify-icons` |

- **Child theme styles:** enqueue them with `if ( ! bricks_is_builder_main() )` and a dependency on `bricks-frontend`, so they style the canvas but not the builder UI.
- **Reduced motion:** Bricks honours "reduce motion". Autoplay, Lottie and entry animations stay still for those visitors. Test your scripts that way too.
