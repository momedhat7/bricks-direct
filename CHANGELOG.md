# Changelog

## 1.0.0 (2026-12)

First public release.

- **Route A:** runs, lists and describes every official Bricks ability from WP-CLI, with no MCP. Accepts MCP tool names. Live-site guard and editor-lock check on writes, and `dry=1` on abilities that support it.
- **Route B:** `bx.php` safe edits with tree check, compare-and-swap, diff and dry run, live-site guard, editor lock, revision, builder-user write, read-back, CSS file refresh, and a rendered-page check. Nestable elements are built from the installed version's own defaults.
- **`bricks` entry point:** targets for local, WP-CLI aliases, SSH, DDEV, Lando and any command. Scripts are piped through `eval-file -`.
- **Tools:** dump, find (sitewide), lint (live schema), schema, capture (real value shapes), diff, verify, restore, a11y (axe), boxes (layout regression), css-rules (winning rule).
- **Push v2:** three-way merge with ordered-children merging. Posts matched by id or slug, new posts created, post ids translated. One transaction, per-change preview, Undo.
- **Content:** 12 verified patterns, 5 recipes, a best-practice reference from the Bricks Academy, and 11 area playbooks.
- **Tests:** 40 unit, 70 integration and 38 pattern checks, passing on Bricks 2.4.6 and 2.5-rc.
- **Evals:** 8 tasks run with this skill, with no skill and with the official skills (MCP disconnected): 8/8, 8/8 and 7/8 solved; 116, 145 and 170 tool calls; 865 s, 1,516 s and 1,459 s. Details in `evals/RESULTS.md`.
- **Fixes from the eval runs:** the lock check finds nested post ids; push builds allow host swaps; the push plugin refuses while a target page is open in the builder; patterns no longer use outline buttons, which failed contrast with light brand colours.
