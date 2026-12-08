# WooCommerce

## Route A

- `get-woo-setup-status` reports what exists and what is missing.
- `plan-woo-setup` then `run-woo-setup` create or repair the shop templates.
- `get-woo-setup-options` / `set-woo-setup-options` read and change the wizard's settings.
- Then use the template and element abilities as for any template.

## The model

- Shop pages are Bricks templates with Woo types: single product, product archive, cart, empty cart, checkout, pay, thank you, order receipt, and the account types.
- Product archives use template conditions.
- Bricks 2.4 adds **Cart v2, Checkout v2 and Account v2**, which replace the classic templates. Classic and v2 are separate workflows, so don't mix their elements. v2 loops need "Enable advanced modular elements".
- Woo elements show only in matching template types: "Checkout customer details" works only in the Checkout template.
- Some elements depend on WooCommerce settings: checkout login needs "log-in during checkout", and the coupon element needs coupons enabled.

## Gotchas

- Run the setup status check before building. A missing cart or checkout template silently falls back to WooCommerce's own markup.
- Product queries show the WooCommerce options only when the Products post type is selected.
- Test with a real cart on a local or staging copy: add to cart, cart, checkout with a test gateway, thank-you page, and account pages, at mobile and desktop widths.
- Never place test orders on a live store.
