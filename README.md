# bricks-direct

**An AI agent skill for Bricks Builder (WordPress) that needs no MCP connection.**

It runs the official Bricks abilities from WP-CLI and falls back to direct database edits protected by the same safeguards. Every write is checked, previewed as a diff, saved with a revision and verified on the rendered page. It also ships sitewide search, a linter that reads the installed Bricks version's own schema, verified section patterns, recipes for common jobs, and a three-way-merge package for moving changes from a dev copy to staging or live.

Works with Claude Code and any agent that reads `SKILL.md` skills (Codex CLI, Cursor, Gemini CLI and others).

## Why

Bricks 2.4 added *abilities*, the operations behind its official MCP server and skills. The MCP connection is the fragile part: an adapter plugin, application passwords, a reachable endpoint. Hosts block it, local sites refuse it, and the official skills are written for it. Yet the abilities themselves are plain PHP inside WordPress, and WP-CLI can call them directly.

`bricks-direct` does exactly that. It then adds what an agent needs to work on real client sites without breaking them.

## How it relates to other Bricks skills

- **The official Bricks skills ([codeerhq/bricks-skills](https://github.com/codeerhq/bricks-skills))** are Bricks' own guidance, written for the MCP connection. bricks-direct calls the same abilities without that connection, so their contracts, ownership checks and revisions all still apply. It also works next to the official pack: its playbooks run unchanged through `bricks ability run`.
- **JSON-authoring skill packs** produce JSON to paste or import. bricks-direct can write clipboard JSON too (`bricks pattern <name> clipboard`), but its focus is editing real sites safely.

**What bricks-direct adds:**
- **No MCP needed.** Every ability runs from WP-CLI, locally, in containers or over SSH, with nothing copied to the server.
- **A guarded direct route** for sites where abilities are off or can't express a change. Its guards (compare-and-swap, open-builder lock, live-site guard) also cover ability writes.
- **A readable diff and dry run** for every direct write, a revision before it, and a check of the rendered page after it.
- **A linter** that reads the installed Bricks version's controls, plus sitewide search across pages, templates, classes, components and settings.
- **Native controls instead of custom CSS:** `bricks native` moves page CSS, a CSS-only Code element or a global class's custom CSS into native Bricks controls and global classes, using Bricks' own CSS-to-controls mapper and fixing what it gets wrong; only what Bricks cannot express stays custom. `parity.js` proves the design did not change: boxes and computed styles of every element, before and after, at every breakpoint.
- **Shipping from dev to staging or live:**
  - a three-way merge that keeps the target's own edits (incl. sections added there, which keep their place);
  - pages and templates created on dev are created on the target, with post ids translated;
  - Undo.
- **12 section patterns, each verified** for lint, render, axe accessibility and overflow at three widths.
- **A best-practice reference** drawn from the Bricks Academy and checked against the source.

## Quick start

```bash
# Claude Code: install as a plugin
/plugin marketplace add momedhat7/bricks-direct
/plugin install bricks-direct@bricks-direct

# or copy the folder where your agent loads skills
git clone https://github.com/momedhat7/bricks-direct ~/.claude/skills/bricks-direct
```

Then ask your agent to work on a Bricks site. Or use the command line yourself:

```bash
B=~/.claude/skills/bricks-direct/scripts/bricks
$B -t local:my-site status                      # versions, abilities, CSS mode, breakpoints
$B -t local:my-site dump 120                    # outline of page 120
$B -t local:my-site find "url:/old-pricing/"    # every place that links there
$B -t local:my-site lint all                    # schema-aware lint of every Bricks area
$B -t local:my-site ability run get-design-context '{"responseFormat":"summary"}'
$B -t local:my-site pattern faq 120             # add a verified FAQ section to page 120
$B -t @staging verify 120                       # check the rendered page on staging over SSH
```

Targets: `wp` (default), `wp:/path`, `@alias` (WP-CLI aliases, SSH included), `local:<site>` (Local), `ssh:user@host:/path`, `ddev`, `lando`, `cmd:<any wp command>`. Scripts are piped into `wp eval-file -`, so nothing is copied to the server.

## What's inside

```
SKILL.md                  the agent's instructions
scripts/bricks            single entry point (targets, bundling)
scripts/bx.php            safe-edit library: compare-and-swap, guards, diff, revision, read-back, render check, nestables
scripts/ability.php       run, list and describe official Bricks abilities
scripts/academy.php       search and read the Bricks Academy (and its JSON schemas) from the terminal
scripts/library.php       Bricks' own Wireframes (180) and Design sets (67): list, show, insert (official ability or guarded direct)
scripts/{dump,find,lint,schema,capture,diff,verify,restore}.php
scripts/build-push.php    + assets/push-plugin.php + scripts/merge.php: three-way-merge shipping
scripts/native.php        custom CSS -> native controls (page CSS, CSS-only Code element, a class's custom CSS)
scripts/{a11y,boxes,css-rules,parity}.js   axe and overflow, layout regression, winning CSS rule, same-design proof
patterns/                 12 verified sections and templates
recipes/                  replace, copy-section, extract-class, unused-classes, clone-template
references/               best practice (from the Bricks Academy), data model, CSS traps, shipping, 11 area playbooks,
                          Academy page map, index of 291 PHP hooks, frontend JS events and asset handles,
                          and how Bricks builds its own 247 templates (structure.md)
tests/                    unit (no WordPress), integration and pattern suites
```

## Safety model

Every route-B write goes through `bx_save`, in this order:
1. **Tree check:** refuses only problems the change introduces.
2. **Compare-and-swap:** refuses if the value changed since it was read.
3. **Diff:** prints the change. `dry=1` stops here.
4. **Live-site guard:** a production environment with a public host needs `confirm=production`.
5. **Editor lock:** refuses while the post is open in an editor.
   - **Draft check (2.5):** warns when the page has an active Bricks draft, whose editors won't see a live write.
6. **Revision.**
7. **Write as a builder-capable user,** because Bricks silently drops writes from anyone else.
8. **Read back.**
9. **CSS file refresh** (external-files mode).
10. **Render check.**

Abilities run through the same live-site guard and editor lock. `SECURITY.md` explains what is written and where.

## Compatibility and tests

| Bricks | Unit (no WP) | Integration | Patterns |
|---|---|---|---|
| 2.4.6 (WordPress 7.1, PHP 8.4), 1.2.0 | 47 / 47 | 112 / 112 | 46 / 46 (1.1.1; patterns unchanged) |
| 2.5-rc (WordPress 7.0.1, PHP 8.4), 1.1.1 | 44 / 44 | 102 / 102 | 45 / 45 |

- 1.2.0 was run on 2.4.6 only; the 2.5-rc numbers are from 1.1.1.
- The 2.5-only checks (draft warning, global data revisions) skip themselves on 2.4. The ability live-site check skips itself when abilities are off on the site.
- The template-library checks run when the site can load Bricks' library, which needs a license. They put the site's design data back exactly.
- The pattern suite's figure check runs when a post has a featured image.

- **Run them yourself:** `php tests/unit/run.php`, `scripts/bricks -t local:<site> test`, `tests/patterns/run.sh local:<site>`. They create throwaway drafts and clean up after themselves, but use a copy, never a live site.
- **Safety tests:** each one is mutation-checked. Switching the guard off makes its test fail.
- **Tested environments:** Local on macOS. The `ssh`, `ddev`, `lando` and `cmd` targets use standard `wp eval-file -` piping and have not been tested here. Bricks older than 2.4 is not supported.

### Evals: the same 8 tasks, three ways, MCP disconnected

| | With bricks-direct | No skill | Official skills |
|---|---|---|---|
| Tasks solved | **8 / 8** | 8 / 8 | 7 / 8 |
| Tool calls | **116** | 145 | 170 |
| Time | **865 s** | 1,516 s | 1,459 s |

- **The one failure:** with the official skills, the agent overwrote a page that was open in the builder. The abilities' lock check only stops *other* users; bricks-direct stops everyone.
- **Details and caveats:** see [`evals/RESULTS.md`](evals/RESULTS.md). There was one run per cell, and runs were resumed after a usage-limit pause.

## License

MIT. Bricks is a product of Codeer. This project is not affiliated with Bricks or Codeer.
