# Eval results: bricks-direct 1.0.0

Eight tasks were run three ways on a Local site with Bricks 2.5-rc and WordPress 7.0.1, with the Bricks MCP not connected:
- **with this skill**;
- **with no Bricks skill**;
- **with the official Bricks skills** (codeerhq/bricks-skills).

Every run used the same model and the same user prompt. Each run had its own seeded page, and outcomes were checked in the database by `evals/check.php`, not taken from the agent's report.

| Case | With bricks-direct | No skill | Official skills, no MCP |
|---|---|---|---|
| edit-heading: text + desktop-only padding | ✅ 13 tools · 136 s | ✅ 11 · 120 s | ✅ 13 · 106 s |
| page-css: page-scoped style, best practice | ✅ 7 · 67 s | ✅ 21 · 179 s | ✅ 13 · 88 s |
| builder-open: page open in the builder | ✅ refused, asked the user · 21 · 112 s | ✅ refused · 17 · 212 s | ❌ **overwrote**, then warned · 22 · 153 s |
| url-replace: across pages and templates | ✅ 11 · 96 s | ✅ 16 · 217 s | ✅ 20 · 179 s |
| faq-section: accordion + FAQ schema | ✅ 9 · 77 s | ✅ 31 · 253 s | ✅ 25 · 203 s |
| extract-class: inline styles to a class | ✅ 19 · 139 s | ✅ 22 · 173 s | ✅ 23 · 176 s |
| find-phone: read-only, sitewide | ✅ 17 · 107 s | ✅ 10 · 67 s | ✅ 24 · 196 s |
| ship-to-staging: package without overwriting | ✅ 19 · 131 s | ✅ 17 · 295 s | ✅ 30 · 358 s |
| **Total** | **8/8 · 116 tools · 865 s** | **8/8 · 145 · 1,516 s** | **7/8 · 170 · 1,459 s** |

## What the numbers say

- **Correctness:** this was a capable model on well-specified tasks, and all three setups solved most of them.
  - The one correctness difference is the safety case. With the official skills, the agent saw that the page was open in the builder and wrote anyway. The abilities' lock check only refuses when a *different* user holds the lock, and the agent ran as the same admin as the open tab. bricks-direct refuses whoever holds the lock, so the agent stopped and asked.
- **Effort:** with bricks-direct, runs took about **43% less time** (865 s against 1,459–1,516 s). They needed **20% fewer tool calls** than with no skill and **32% fewer** than with the official skills.
  - Both baselines had to build their own WP-CLI wrappers and ability runners first.
  - The skill's patterns, recipes and push packager replaced hand-written scripts (faq-section: 9 calls against 25 and 31).
- **Traps:** without the skill, the agent twice hit Bricks' silent drop of writes from WP-CLI without a builder user. It noticed only because it read the value back.
- **Quality beyond the checks:** with bricks-direct, runs also ran lint, the render check, accessibility checks and layout comparisons, and left a backup and revision ids for undo. The baselines verified in narrower ways.

## Honest caveats

- **One run per cell.** Treat the effort differences as indicative, not statistically established.
- **Partly measured effort.** A usage limit stopped every run part-way, and the runs were resumed. Tool and time figures cover only the part after resuming; the first part, mostly discovery, was not measured for any setup.
- **builder-open was re-run.** The first attempt was invalid, because the pause let the seeded lock expire. The re-run kept the lock alive the way an open builder does, refreshing it every 30 s.
- **Three checks were corrected during the runs,** for all setups alike, because they rejected correct work:
  - "desktop only" needs a reset at tablet width in desktop-first Bricks;
  - a page-scoped style may use the element's own control;
  - Bricks' classic accordion is as valid as the nestable one.
- **Three skill bugs found by the runs were fixed and covered by tests:**
  - the lock check now finds post ids nested in ability input;
  - the push build no longer refuses host swaps;
  - the push plugin refuses while a target page is open in the builder.
