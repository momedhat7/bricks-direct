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

**More loop types and settings (Academy):**
- **"Is main query":** `query.is_archive_main_query`. Set it on exactly one loop in an archive or search template; `lint` warns about two.
- **ACF date in a meta query:**
  - The key is the field name.
  - Date: value `{current_wp_date:Ymd}`, type `NUMERIC`.
  - Date-time: `{current_wp_date:Y-m-d H:i:s}`, type `DATETIME`.
  - Use `{current_date:…}` for UTC.
- **Array loops (2.2):**
  - The source is any tag returning an array, e.g. `{acf_checkbox}` or `{echo:fn()}`.
  - Items print with `{query_array}` or `{query_array @key:'name'}`; nest loops for nested arrays.
  - "Results filter" rules (AND) drop items before rendering.
- **Lists:** build them as Div `ul` > Div `li` (looping). A Block is flex and loses the markers.
- **API loops (2.1, experimental):**
  - The response path must resolve to an **array**.
  - Keep secrets in PHP constants named with the loop's element id in upper case.
  - Set a cache duration.
  - No filters, Live Search or components.
- **2.5 dynamic class styles:** a global class may use dynamic data in its style controls (a featured-image background, say), and it resolves per loop item. Dynamic tags in a class's Custom CSS do not.
- **PHP query editor errors (2.5):** shown only to users with Execute code, in the builder or the logged-in frontend.

## Query filters

1. Switch on Bricks › Settings › General › Query filters (route A: `set-global-settings`).
2. Add filter elements (checkbox, radio, select, range, datepicker, search, …) and set each one's **target query** to the loop element's id. Route A: `set-filter-target-query`; `list-query-filters` / `get-filter-element` / `update-filter-element`.
3. Save the page so indexing runs (route A: `reindex-filters`). Counts show 0 until indexing finishes.
   - **Route B:** Bricks 2.5 notices direct writes to the content meta and queues index jobs, which WP-Cron processes.
     - On a local site without traffic, run `bricks wp eval "do_action('bricks/query_filters/reindex');"`, or use Bricks › Settings › Query filters › Continue index job.
     - Duplicated, imported or moved filter elements may need "Fix corrupted database" there.
     - HTTP authentication on the site breaks background indexing.

**Gotchas:**
- Filters don't work inside components.
- Filters and Live Search don't support API or array loops.
- Serialized meta fields filter unreliably.
- AJAX pagination needs AJAX on and the same target.
- Defaults must be stored values, not labels.
- Dates are `YYYY-MM-DD`; multiple values are comma-separated.
- 2.5 adds Global Filters, which link only to the same filter type. A referenced global filter cannot be deleted or retyped.

**2.5 filter additions:**
- **Default values** are stored values, not labels. Dates are `YYYY-MM-DD`. Reset clears defaults and does not restore them.
- Taxonomy filters have "Count: include children".
- Pagination elements for different queries keep separate page numbers.
- **Filter - Geolocation:** saved lat/lng fields; Map Connectors inside the results loop.
- Meta Box and JetEngine relationship filters.
- **Global filters** are shared per element type. Linked copies share settings and one index; selections are per target query.

## Checking

- Load the page and check the loop renders the expected number of items (count `.brxe-<loopId>` occurrences in the HTML).
- Apply each filter once through the UI or its URL parameters and confirm the results change.
- `lint.php` catches loops nested inside elements whose types aren't registered, and broken trees.
