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

## Where tags go

- Text settings (`text`, `title`, link `url`) accept tags directly. An image takes one inside its image array: `'image' => [ 'useDynamicData' => '{featured_image}' ]`.
- Element conditions use them through `key: 'dynamic_data'` with a value to compare.
- Custom providers (your own tags) are PHP in a child theme or plugin, registered with `bricks/dynamic_data/register_providers` or the tag filters. `wp eval` checks they're registered.

## Checking

- `preview-dynamic-tag` for the exact post.
- `verify.php` on the page, and a look at the rendered HTML for the resolved value.
- `find.php '{tag'` lists every place a tag is used before you rename a field.
