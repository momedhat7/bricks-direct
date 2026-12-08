# Menus: WordPress menus, Nav (Nestable), dropdowns, mega menus

## Choose the element

- **Nav menu** (`nav-menu`, `settings.menu = <menu term id>`): renders a WordPress menu. The site owner edits links in Appearance › Menus.
  - With `submenuStatic: true`, submenus open as an accordion, which suits off-canvas mobile panels.
- **Nav (Nestable)** (`nav-nested`): menu items are real Bricks elements, so it can hold rich dropdowns and mega menus. Its links are edited in the builder, not in Appearance › Menus. Say this to the owner.
- A common, maintainable split: Nav (Nestable) on desktop for a designed mega menu, and the same WordPress menu as `nav-menu` in the mobile panel.

## Route A

- WordPress menus: `list-nav-menus`, `get-nav-menu`, `save-nav-menu`, `delete-nav-menu-items`, `delete-nav-menu`.
- Elements: `add-element`, `update-element`, `get-element-schema` (`nav-nested`, `dropdown`).

## Route B: the structure Bricks builds (copy it exactly)

```
nav-nested                      ariaLabel, mobileMenu ('never' or a breakpoint key)
  block  tag: ul  _hidden: { _cssClasses: 'brx-nav-nested-items' }
    text-link                   a top-level link
    dropdown                    text, link (optional), ariaLabel
      div  tag: ul  _hidden: { _cssClasses: 'brx-dropdown-content' }
        text-link …             non-mega children are wrapped in <li class="menu-item"> on render
```

- **Mega menu:** set `megaMenu: true` on the dropdown, plus `megaMenuSelector` (and `megaMenuSelectorVertical`) pointing at a full-width ancestor such as the header section's CSS id. Children of a mega dropdown are **not** wrapped in `<li>`, so give the panel's top child `tag: li`.
- **Open state:** the open dropdown gets the class `open`. The caret is an SVG in `.brx-submenu-toggle > button`.

**From the Academy:**
- **A Toggle with no CSS selector opens the first Offcanvas on the page.** Only when there is none does it toggle its own Nav. With an offcanvas in the header, set `toggleSelector` on every Toggle (`lint` warns).
- Put the Offcanvas **outside** the Nav (Nestable), right after it, or the two toggle logics clash.
- Style the mobile menu ("Nav items", "Mobile menu") at the breakpoint where it starts (`mobileMenu`, default `mobile_landscape`). Desktop styles otherwise leak into it.
- **2.5 mega menus** take `megaMenuWidth` (e.g. `80%`, `clamp(…)`) and `megaMenuAlignment` (left|center|right) against the `megaMenuSelector` reference. Inside a mobile drawer the panel reverts to the drawer layout.
- **WordPress mega menus:** enable "Mega menu" on the Nav menu element, build the panel as a **section template**, and pick it on the menu item in Appearance › Menus.
- **Multilevel:** enable it once on the root (Nav or Dropdown). It switches dropdowns to click and shows one level at a time. Inside an offcanvas, set dropdowns to "Position: Static".

## Gotchas (each one cost a deploy once)

- **Dropdown panels clipped or labels spilling out:** Bricks caps every element at `max-width: 100%`. Give panels `width: max-content; max-width: none`.
- **Caret too big:** `svg:not([width]){min-width:1em}` applies. Set the SVG's size and `min-width: 0; min-height: 0`.
- **Caret jumps when opened:** rotate the SVG, not the button.
- **Menu hidden under the hero:** give the header a stacking context (`position: relative; z-index: 100`) in the header template's page-settings CSS.
- **Mobile panel overflowing sideways:** a wrapping flex row pushes items into a second column. Use `flex-wrap: nowrap`.
- **"Club X" still shows in the menu:** a WordPress menu item comes from Appearance › Menus, not from the template.

## Checking

- At each breakpoint: hover every dropdown (desktop), use the keyboard (Tab into the menu, Enter or Space opens, Escape closes, focus stays visible), and open the mobile accordion.
- Make sure every label fits inside its panel (`boxes.js` with the menu open, or a measuring script).
