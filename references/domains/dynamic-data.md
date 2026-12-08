# Dynamic data

## Route A

- `list-dynamic-data-tags` shows the tags available on this site, including those from ACF, Meta Box, JetEngine and WooCommerce.
- `preview-dynamic-tag` resolves a tag for a post. Try a tag here before writing it into an element.

## Syntax (Academy)

- `{tag}` or `{tag:modifier}`, with arguments as `@key:'value'`, e.g. `{post_date:F j, Y}` or `{acf_price @fallback:'Call us'}`.
- `@fallback:'…'` works on any tag. `@sanitize:false` turns off sanitising; use it with care.
- Native custom fields: `{cf_<key>}`. ACF true/false: compare with `:value`.
- `{echo:my_function('arg')}` runs only functions allowed through the `bricks/code/echo_function_names` filter (in a child theme or plugin), with arguments in single quotes.
- Inside loops, tags resolve against the current item.
- Component properties are `{prop.key}`, and they resolve only inside an instance.
- 2.5 adds the `:label` modifier for choice fields, `{post_type:label}` and `{wp_user_role:label}`.
- Unknown tags render as nothing. A typo in a tag fails silently, so preview first.

## Common tags and modifiers (Academy)

- **Post:** `{post_title}` `{post_id}` `{post_url}` `{post_slug}` `{post_type}` `{post_date}` `{post_modified}` `{post_excerpt:20}` `{featured_image:large}` `{read_more}` `{post_terms_<taxonomy>}` (`:plain`, `:slug`, `:term_id`)
- **Term:** `{term_name}` `{term_url}` `{term_meta:key}`, plus 2.4's `{term_parent}` and `{term_children}`
- **Author:** `{author_name}` `{author_meta:key}` `{author_avatar:96}`
- **User:** `{wp_user_display_name}` `{wp_user_meta:key}` `{wp_user_role:value}`
- **Site:** `{site_title}` `{site_url}` `{archive_title}` `{url_parameter:key}`
- **Loops:** `{query_loop_index @start-at:1 @pad:2}`, `{query_results_count:<loopId>}` (outside the loop), `{query_array @key:'x'}`, `{query_api @key:'x'}`
- **Dates:** `{current_date:Y}` is UTC and `{current_wp_date}` uses the site timezone. `{format_date @date:'…' @from:'Y-m-d' @to:'d M Y'}` (2.2) converts.
- **Modifiers:**
  - `:N` limits words;
  - `:link`, `:newTab`, `:tel`, `:image`, `:plain`, `:raw` (no parsing), `:url` (post id to URL), `:timestamp`;
  - `:array_value|key` reads one key of an array field;
  - `:value` returns stored values or ids instead of labels, and wins over `:label`.
- **Arguments:** `@fallback:'…'` (may contain tags), `@fallback-image:<id or url>`, `@sanitize:false|<sanitize_fn>`.
- **echo:** single quotes only, and the PHP function must **return** its value. `{do_action:hook}` takes no arguments and runs on the frontend only.
- **Filters (2.5):** `{search_term_filter}`, `{query_results_count_filter:<loopId>}`, `{active_filters_count}`, `{filter_geo_distance @to:'mi' @decimals:'1'}`.
- **Speed:** custom-field images should return an ID or object, not a URL; URLs force a slow attachment lookup.
- `bricks academy read /builder/dynamic-content/dynamic-data` has the complete list.

## Where tags go

- Text settings (`text`, `title`, link `url`) accept tags directly. An image takes one inside its image array: `'image' => [ 'useDynamicData' => '{featured_image}' ]`.
- Element conditions use them through `key: 'dynamic_data'` with a value to compare.
- Custom providers (your own tags) are PHP in a child theme or plugin, registered with `bricks/dynamic_data/register_providers` or the tag filters. `wp eval` checks they're registered.

## Checking

- `preview-dynamic-tag` for the exact post.
- `verify.php` on the page, and a look at the rendered HTML for the resolved value.
- `find.php '{tag'` lists every place a tag is used before you rename a field.
