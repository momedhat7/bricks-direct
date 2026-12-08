# Popups

A popup is a Bricks template of type `popup`. Its **template conditions** decide which pages carry it in their HTML. Its **triggers** decide when it opens.

## Route A

- `list-popups`, `get-popup-config`.
- `update-popup-settings` covers popup-only settings: `popupCloseOn`, `popupBodyScroll`, `popupAjax`, `popupLimitWindow`, `popupLimitSessionStorage`, `popupLimitLocalStorage`, `popupLimitTimeStorage`.
- `set-template-conditions` decides where it renders.
- `update-element-interactions` on the opener element (a button) opens it. Use the action "show element" and target the popup.

## Route B

Popup settings live in `_bricks_template_settings` with the conditions. A real example:

```php
[ 'templateConditions' => [ [ 'id' => 'xzsiqp', 'main' => 'any' ] ],
  'popupPadding' => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0' ],
  'popupLimitWindow' => '2', 'popupLimitSessionStorage' => '2', 'popupLimitTimeStorage' => '24',
  'template_interactions' => [ [ 'id' => 'afjxdl', 'trigger' => 'contentLoaded', 'action' => 'show' ] ] ]
```

`template_interactions` holds triggers that belong to the popup itself (page load, scroll, exit intent). Triggers on other elements live in those elements' `_interactions`.

## Gotchas (Academy)

- If the popup's conditions don't match the page, its HTML isn't there, and no trigger can open it.
- Page setting "Disable popups" suppresses popups on that page.
- Limits apply to `bricksOpenPopup()` as well. A limited popup silently stops opening. Clear `brx_popup_<id>_*` from localStorage and sessionStorage when testing.
- With "Close on" set to None, you must add your own close interaction.
- Use limits for popups that open by themselves.
- JS: `bricksOpenPopup( templateId, timeout, { popupContextId, popupContextType } )`. Listen for `bricks/popup/open` and `bricks/ajax/popup/loaded`.
- 2.5: query loops inside AJAX popups support Load more and infinite scroll.
- **Close control:** a Button with `tag: button` (an Icon can't be reached with the keyboard), with Hide element targeting the popup, or the selector `.brx-popup` for a reusable close component.
- **Popup-level triggers** live in `template_interactions`: `showPopup`/`hidePopup` in addition to the normal triggers. For "Hide popup", target a CSS selector, because the popup is already closed.
- **AJAX popups:** content arrives on open. Context comes from the loop item; set Context type/ID (`{post_id}`, `{term_id}`) for nested loops or components. Never use a repeater row index.
- **Breakpoints:** "Start display at breakpoint" or "Display on breakpoints". Outside them the popup does not open.
- An element condition on the popup's **outermost** element removes the whole popup from the page when it fails (e.g. "show before a date").
- **Map Info Box:** a popup template with `popupIsInfoBox`; it has no own interactions.

## Checking

- Load a page the conditions match, trigger the popup (click the opener, or wait for the load or scroll trigger), and confirm it opens and closes with Escape and the backdrop.
- Check that focus moves into the popup and returns afterwards.
- Load a page the conditions should **not** match and confirm the popup HTML is absent.
