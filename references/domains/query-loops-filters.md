# Query loops and query filters

## Query loops

- **Route A:**
  - `list-query-loop-types` to see the types available;
  - `get-element-schema` for the looping element's controls;
  - `update-element` to set the loop;
  - `list-global-queries` / `create-global-query` for reusable queries, which a loop references.
- **Route B:** set `hasLoop: true` and a `query` array on a layout element (section, container, block or div), an accordion or a slider. A shape seen in real data:
  ```php
  'hasLoop' => true,
  'query'   => [ 'objectType' => 'post', 'post_type' => [ 'post' ], 'posts_per_page' => '6', 'orderby' => 'date', 'order' => 'desc', 'tax_query_not' => [ 'category::56' ] ],
  ```
  Look up keys with `capture.php <element>` on a site that already has a loop, or `schema.php block query`.
- **Inside the loop:** children use dynamic tags (`{post_title}`, `{featured_image}`, `{post_url}`). Tags resolve against the current item. For nested loops there is no way to reach the parent item.

**Best practice and gotchas (Academy):**
- Never remove the `<!--brx-loop-start-…-->` comments from the output.
- Avoid `-1` (all posts) on large datasets.
- Add a stable secondary sort (ID) when paginating.
- Enable "Disable Query Merge" on secondary loops. Only one loop per page should be the main query.
- The query ID is the loop element's id without `brxe-`. Pagination elements need "Related query" pointing at it.
- PHP query editor: needs code execution and a valid signature. In 2.5 a missing or invalid signature, or a PHP error, leaves the query empty without any warning.

## Query filters

1. Switch on Bricks › Settings › General › Query filters (route A: `set-global-settings`).
2. Add filter elements (checkbox, radio, select, range, datepicker, search, …) and set each one's **target query** to the loop element's id. Route A: `set-filter-target-query`; `list-query-filters` / `get-filter-element` / `update-filter-element`.
3. Save the page so indexing runs (route A: `reindex-filters`). Counts show 0 until indexing finishes.

**Gotchas:**
- Filters don't work inside components.
- Filters and Live Search don't support API or array loops.
- Serialized meta fields filter unreliably.
- AJAX pagination needs AJAX on and the same target.
- Defaults must be stored values, not labels.
- Dates are `YYYY-MM-DD`; multiple values are comma-separated.
- 2.5 adds Global Filters, which link only to the same filter type. A referenced global filter cannot be deleted or retyped.

## Checking

- Load the page and check the loop renders the expected number of items (count `.brxe-<loopId>` occurrences in the HTML).
- Apply each filter once through the UI or its URL parameters and confirm the results change.
- `lint.php` catches loops nested inside elements whose types aren't registered, and broken trees.
