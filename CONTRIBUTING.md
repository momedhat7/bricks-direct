# Contributing

1. **Facts come from the Bricks source or the Bricks Academy.** Before adding a setting key, value shape or behaviour, confirm it in the theme's PHP (or with `scripts/schema.php` / `scripts/capture.php` on a real site) and say which version you checked.
2. **Every safety feature needs a test that fails without it.** Add a scenario to `tests/integration/`, then switch the guard off in a copy and confirm the test fails.
3. **Run the suites on a copy of a site, never a live one:**
   ```bash
   php tests/unit/run.php
   scripts/bricks -t local:<site> test
   tests/patterns/run.sh local:<site>
   ```
4. **Patterns** must pass `tests/patterns/run.sh`: lint without errors, a clean render, no serious or critical axe issues, and no overflow at 375, 768 and 1280 px. They use `bxp-` global classes and native controls, and inherit the site's theme styles. Placeholder copy tells the owner what to write; never invent testimonials or claims.
5. **Keep it site-agnostic:** no client names, hosts, ids or emails. CI runs a leak scan.
6. **Write for a model reading it cold:** say why a rule exists, keep `SKILL.md` short, and put detail in `references/`.
