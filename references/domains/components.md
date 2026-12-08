# Components

**Use components for** repeated patterns whose content changes per use. Use properties for the values that change, and variants for design presets. Don't duplicate a component for small text differences (Academy).

## Route A

| Task | Abilities |
|---|---|
| Read | `list-components`, `get-component` |
| Create | `extract-component-from-elements` (turns an existing subtree into a component and swaps in an instance, with a revision); `create-component` for a new one |
| Change | `update-component` (needs the current component digest) |
| Remove | `delete-component`. Check usage first: deleting a used component leaves instances that render nothing. |
| 2.5 | `assign-component-category`; Repeater property type; "create properties from content" |

## Route B

- **Definitions:** option `bricks_components`. Each has `id`, `label`, `elements` (its own element tree), `properties` (keys use lowercase letters, numbers and underscores, are unique, and are read-only once created), and optional `variants` and slots.
- **Instances:** an element with `cid` set to the component id plus its overrides (`properties`, `variant`, slot children). An instance has no children of its own unless they are slot children.
- **Inside components:** custom CSS targets `.brxe-<id>`, not `#brxe-<id>`. `{prop.key}` dynamic tags resolve per instance.
- `find.php` searches inside component definitions too, and `lint.php` flags instances that point at a missing component.

## Workflow: turn a repeated section into a component

1. Find the copies (`find.php type:<name>` or a class name) and compare them with `dump.php … <id>`. List what actually differs between them: those values become properties.
2. Route A: `extract-component-from-elements` on the best copy, then add properties for the differing values.
3. Replace the other copies with instances that set those properties. Keep a `bx_backup` of every page you touch.
4. Check each page renders the same as before (`boxes.js` before and after).

## Gotchas

- An instance pointing at a missing component is silently skipped on the frontend.
- Deleting a slot stops its children rendering. Unlinking detaches an instance from future component edits.
- Export important components before heavy changes (`export-transfer-package`, or a `bx_backup` of `bricks_components`).
