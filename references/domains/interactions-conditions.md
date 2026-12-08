# Interactions and element conditions

## Interactions (`_interactions`)

- **Route A:** `get-element-interactions` and `update-element-interactions`.
- **Route B:** a list of rows, as checked in Bricks 2.4.6's interaction validator:
  ```php
  '_interactions' => [ [ 'id' => 'a1b2c3', 'trigger' => 'click', 'action' => 'toggleAttribute', 'target' => 'custom', 'targetSelector' => '.menu', 'actionAttributeKey' => 'class', 'actionAttributeValue' => 'is-open' ] ]
  ```
  - Triggers: `click`, `mouseover`, `mouseenter`, `mouseleave`, `focus`, `blur`, `scroll` (+ `scrollOffset`), `enterView`, `leaveView`, `animationEnd`, `contentLoaded` (+ `delay`), `formSubmit` / `formSuccess` / `formError` (+ `formId`), `ajaxStart`, `ajaxEnd`, `filterOptionEmpty`, `filterOptionNotEmpty`.
  - Actions: `show`, `hide`, `click`, `setAttribute`, `removeAttribute`, `toggleAttribute` (+ `actionAttributeKey` / `actionAttributeValue`; use key `class` to toggle a class), `startAnimation` (+ `animationType`, `animationDuration`, `animationDelay`), `scrollTo` (+ `scrollToOffset`), `loadMore` (+ `loadMoreQuery`), `javascript` (+ `jsFunction`, `jsFunctionArgs`), `toggleOffCanvas`, `openAddress` / `closeAddress`, `clearForm`, `storageAdd` / `storageRemove` / `storageCount`.
  - Target: `self`, `custom` (+ `targetSelector`) or `popup` (+ `templateId`).
  - Options: `runOnce`, and `interactionConditions` with `interactionConditionsRelation`.
  - 2.5 adds more, such as Set text and Copy to clipboard. `ability.php describe update-element-interactions` shows the list for the installed version.
- **Gotchas (Academy):**
  - Interactions run only on the frontend, not in the builder canvas.
  - "A CSS selector matches every element on the page." Inside loops, use Self, or a class with care. Loop items have no unique `#brxe-` id.
  - Show element sets an inline `display`, which breaks flex and grid layouts. Prefer Toggle attribute on `class`.
  - Keep row order: rows run in sequence.
  - JS actions call a function on `window`, named without parentheses.
  - "Run only once" is per page load.
  - 2.5 adds Set text, Copy to clipboard, Coupon error trigger, Slider playback and Animation end.

## Element conditions (`_conditions`)

- **Route A:** `get-element-conditions` and `update-element-conditions`.
- **Route B:** a list of **OR sets**, each a list of **AND items**:
  ```php
  '_conditions' => [ [ [ 'id' => 'ksidan', 'key' => 'post_id', 'compare' => '==', 'value' => '2682' ] ] ]
  ```
  To require A and (B or C), repeat A in both sets: `[ [A, B], [A, C] ]`.
- **Gotchas (Academy):**
  - Conditions are checked on the server. Elements that fail are **absent from the HTML**, but the builder still shows them.
  - Conditions don't replace permissions for sensitive data.
  - Use `:value` for ACF true/false fields (`== 1`).
  - "contains" is false on empty values. Use "is empty" / "is not empty".
  - Browser, OS and referrer checks can be spoofed.
  - Cookie conditions need a page cache that varies by cookie.
  - 2.5 adds Inner content, Cookie, and component "is not empty".

## Checking

`verify.php` skips elements under conditions when it looks for changed ids, because they may legitimately be missing. Check them yourself: load the page in a state where the condition is true and one where it is false, and confirm the element appears only in the first.
