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
  - **2.4 and 2.5 keys** (from the 2.5 source):
    - Triggers: `copySuccess` and `copyFail` (2.5), `filterSubmitStart` and `filterSubmitEnd` (2.4), `mouseleaveWindow`.
    - Viewport options: `visibilityThreshold` (0–100, 2.4) and `rootMargin`.
    - `disablePreventDefault` on click.
    - Woo triggers: `wooAddedToCart`, `wooAddingToCart`, `wooRemovedFromCart`, `wooCartContentsChanged` (2.4), `wooUpdateCart`, `wooCouponApplied`, `wooCouponError` (2.5), `wooCouponRemoved`.
    - Popup templates add `showPopup` and `hidePopup`.
  - **2.5 actions:**
    - `setText` + `actionText` (`%copyText%` inside copy triggers);
    - `copyToClipboard` + `copySource` (`custom` with `copyText`, or `element` with `copySelector`);
    - `sliderPlayback` + `sliderPlaybackAction` (pause|resume|toggle);
    - `lottie` + `lottieAction`; `loadMoreGallery`; `checkoutStep`;
    - `animationRepeat` (`-1` is infinite and never fires Animation end).
  - `ability.php describe update-element-interactions` shows the list for the installed version.
  - Interactions on a **global class** are merged into every element that uses it.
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
- **Keys:**
  - post: `post_id`, `post_title`, `post_parent`, `post_status`, `post_author`, `post_date`, `featured_image`;
  - user: `user_logged_in`, `user_id`, `user_role`, `user_registered`;
  - date and time: `date`, `time`, `datetime`, `weekday` (site timezone);
  - other: `dynamic_data` (+ the tag in `dynamic_data`), `browser`, `operating_system`, `current_url`, `referer`;
  - 2.5: `cookie` (compare `==`, `!=`, `exists`, `not_exists`; value comparisons are case-sensitive) and `inner_content` (compare `empty` / `empty_not`, value = a descendant element id);
  - Woo: `woo_product_*`, and 2.4's `woo_checkout_*` / `woo_order_*`.
- **Compare:** `==` (the default when empty), `!=`, `>=`, `<=`, `>`, `<`, `contains`, `contains_not`, `empty`, `empty_not`.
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
