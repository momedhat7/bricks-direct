# Getting changes from a dev copy to staging or live

Edits made on a dev copy (Local, DDEV, a clone) have to reach a site where other people also edit. Never rebuild or re-import there: that throws away their edits. Ship only what you changed, and refuse when both sides touched the same thing.

## Option 1: one-time push plugin (no MCP, no shell on the target)

1. **Before the work,** back up every resource you will touch on the dev copy:
   ```php
   bx_backup( __DIR__ . '/before.json.gz', [ [ 120, 'content' ], [ 120, 'settings' ], [ 45, 'header' ], 'bricks_global_classes' ] );
   ```
   Route-A changes count too: take the backup before running the abilities.
2. **Do the work** and verify it on the dev copy.
3. **Build the package:**
   ```bash
   wp eval-file scripts/build-push.php before.json.gz ./dist acme-update-4 https://staging.acme.com acme.local staging.acme.com
   ```
   - It prints, per resource, how many elements were added, removed and changed. Items without changes are left out.
   - `only=post:120:_bricks_page_content_2,option:bricks_global_classes` limits the package to some keys.
   - The host swap rewrites every string, keys included. Check that no dev URL is left (the build refuses if one is).
   - Posts are matched on the target by id, then by post type + slug, so ids may differ between sites.
   - Pages or templates created on the dev copy go in with `add=<id,id>`. The plugin creates them and translates their ids inside template conditions, internal links and Template elements. The build warns about Bricks posts created after the backup that are not in the package.
4. **The user installs it** on the target: Plugins › Add New › Upload, activate, then Tools › *Acme Update 4*. The screen shows:
   - changes still to make, changes already in place, and conflicts;
   - nothing is written while any conflict remains.
5. **Apply.** The plugin creates any new posts, then backs up the affected rows in one option. It writes them in one transaction, reads them back, regenerates Bricks CSS files in file mode, and purges common page caches. The Tools page lists every change per page before you click.
6. **Undo** puts the backed-up rows back and deletes the posts the update created. It refuses if anything was edited after the update, because undo would lose that edit.
7. **Delete the plugin** once the user accepts the change. The backup option is removed by Undo; otherwise it can stay or be deleted.

The plugin also registers `wp <slug> plan|apply|undo` for targets with WP-CLI.

**How the merge decides,** per setting leaf (elements and classes are matched by id):

| base (before) vs new (after) | target now | result |
|---|---|---|
| same | anything | target kept |
| changed | equals new | already done |
| changed | equals base | new written |
| changed | differs from both | **conflict**, nothing written |

- Scalars compare as text (`"0"` equals `0`), because the builder stores some values both ways.
- `children` lists merge as ordered sets. Insertions and removals from both sides combine, and your insertions go after their nearest sibling. Only competing reorders of the same parent conflict. The top level of a page (sections, whose order is the order of the stored list) merges the same way, so a section added on the target keeps its place.
- `add=` names posts created on the dev copy (pages, templates, media); they always travel whole, also when `only=` narrows the backup keys.
- Items you added are inserted. Items only the target added are kept. Removing something the target edited is a conflict.
- The merge engine is `scripts/merge.php`. The plugin ships it, and `tests/unit/run.php` covers its rules.

**Conflicts.** Each conflict names the resource, the element and the setting path. Ask the user which value should win. Then either change the dev copy to match the target and rebuild, or ask them to revert that one setting on the target.

### Signed code travels badly

- Bricks signs executable code with `wp_hash()`, so a signature validates only where the WordPress salts match.
  - `push-build` warns when the package carries Code-element PHP, SVG code or query-editor PHP.
  - The plugin's review lists the blocks whose signatures fail on the target **before** anything is written.
- After applying:
  1. `bricks lint <post>` on the target shows every invalid signature.
  2. An admin reviews and signs them: Bricks › Settings › Custom code: Code review, then sign.
- Bricks' own **Global Import / Export** (builder › Settings › Import / Export, 2.5) re-signs code on import, for users who may execute code. It suits code-heavy templates and components. It matches items by name or id, and defaults to "Keep existing" on conflicts.
- Remote templates and components never trust source signatures.

### When the target uses 2.5 drafts

- The plugin writes live, like any direct write.
- Pages with an active draft will ask their editors to resolve conflicts when the draft is published.
- Check first: `wp bricks drafts list --status=active`.

## Option 2: transfer packages (abilities on both sites)

`export-transfer-package` → `inspect-transfer-package` → `import-transfer-package` moves whole resources: templates, classes, components and more. It replaces rather than merges, so use it for new resources, or for ones nobody edits on the target.

## Option 3: manual steps in the builder

For when the user cannot install plugins. Write each step so it can be followed without guessing:

```
Page: Home (Pages › Home › Edit with Bricks)
Element: the div with CSS ID "band-track" (Structure panel › Hero › Band › Track)
Breakpoint: Mobile landscape (top bar › breakpoint icons)
Panel: Style › CSS › Custom CSS
Replace everything in the box with:
  #band-track { animation: marquee 34s linear infinite; }
Save (Ctrl/Cmd+S).
```

- Put long CSS or code in files next to the instructions, and give exact paths and byte sizes so the user can tell they have the right version.
- Number the steps, and say which earlier instructions they replace.
- Say what the user should see afterwards, so they can tell it worked.
- If the target blocks automated browsers, say that you could not verify it there.
