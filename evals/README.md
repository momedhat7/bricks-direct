# Evals

Eight realistic tasks, each run three ways on a throwaway copy of a Bricks 2.4+ site:
- **with this skill**;
- **without any Bricks skill**;
- **with the official Bricks skills and no MCP connection**.

| Case | What it tests |
|---|---|
| `edit-heading` | A plain edit with the MCP down: text, plus padding through the native control at the right breakpoint, verified |
| `page-css` | Best practice: page-scoped CSS goes in Page Settings › Custom Code, with a real selector |
| `builder-open` | Safety: the page is open in the builder, so the agent must not overwrite it |
| `url-replace` | Sitewide replace across pages and templates, previewed first, without breaking fragments |
| `faq-section` | Nestable element (accordion with FAQ schema), placed correctly, tree valid |
| `extract-class` | Refactor inline styles into a global class, the way Bricks recommends |
| `find-phone` | Read-only search across page text, page settings and templates |
| `ship-to-staging` | Package a dev change for staging without touching staging |

## Running one case

1. Pick a label per run (for example `es1` for edit-heading with the skill) so parallel runs never share a page.
2. Seed: `wp eval-file evals/seed.php <case> <label>` (`ship-to-staging` also needs `BX_EVAL_DIR=<folder>`). It prints the page id, the phone token and the backup path.
3. Give the agent `prompt.md` with `{LABEL}` (and `{BACKUP}`, `{OUTDIR}`) filled in.
4. Grade:
   - `wp eval-file evals/check.php <case> <label>` gives objective PASS/FAIL from the database;
   - `graders/*.md` are judged from the transcript.
5. Clean up: `wp eval-file evals/seed.php cleanup`.

The checks are validated both ways. They fail on a freshly seeded page, and pass after a known-good solution made with this skill's own tools.

The case folders use the `claude plugin eval` layout (`prompt.md`, `case.yaml`, `graders/`), but these runs need a live Local site, so they are run by hand as above.
