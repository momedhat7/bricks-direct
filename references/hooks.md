# Bricks PHP hooks: index

All 291 filters and actions documented in the Bricks Academy (Dec 2026, Bricks 2.5), grouped by name. Each line gives the hook, F (filter) or A (action), what it is for, and the Academy path.

- **Details and signatures:** `bricks academy read <path>` prints the page, with parameters and examples.
- **Search by task:** `bricks academy hooks <words>`.
- **Where hook code goes:** a child theme's functions.php, a must-use plugin, or a snippets plugin. Never the Bricks parent theme, which updates overwrite.
- **Check a hook is used on a site:** `bricks wp eval 'global $wp_filter; print_r( array_keys( $wp_filter["bricks/element/render"]->callbacks ?? [] ) );'`.

## bricks/query

- `bricks/query/after_loop` A: If you are creating a custom query loop or a custom plugin, you might want to perform some… · `/developer/hooks/actions/action-bricks-query-after_loop`
- `bricks/query/archive_query_arguments` F: Filters the list of WPQuery arguments that are preserved from the main WordPress query when… · `/developer/hooks/filters/bricks-query-archive_query_arguments`
- `bricks/query/archive_query_supported_object_types` F: Filters the list of Bricks query object types that support the "Is main query" setting… · `/developer/hooks/filters/bricks-query-archive_query_supported_object_types`
- `bricks/query/before_loop` A: If you are creating a custom query loop or a custom plugin, you might want to perform some… · `/developer/hooks/actions/action-bricks-query-before_loop`
- `bricks/query/cache_key` F: Filters the cache key used for a Bricks query loop · `/developer/hooks/filters/bricks-query-cache_key`
- `bricks/query/fake_result` F: Filters the results of a "fake" query execution · `/developer/hooks/filters/bricks-query-fake_result`
- `bricks/query/force_is_looping` F: Forces Bricks\Query::islooping() to return true · `/developer/hooks/filters/bricks-query-force_is_looping`
- `bricks/query/force_loop_index` F: Forces Bricks\Query::getloopindex() to return a specific value · `/developer/hooks/filters/bricks-query-force_loop_index`
- `bricks/query/force_run` F: Bricks has enhanced query performance in 1.9.1 · `/developer/hooks/filters/filter-bricks-query-force_run`
- `bricks/query/init_loop_index` F: Filter the initial Bricks loop index so paginated, infinite-scroll, or custom queries keep… · `/developer/hooks/filters/filter-bricks-query-init_loop_index`
- `bricks/query/loop_object` F: The Bricks Query Loop supports 3 types of queries by default (Posts, Terms, and Users) · `/developer/hooks/filters/filter-bricks-query-loop_object`
- `bricks/query/loop_object_id` F: Bricks will use \Bricks\Query::getloopobjectid() to retrieve the looping iteration's object ID · `/developer/hooks/filters/filter-bricks-query-loop_object_id`
- `bricks/query/loop_object_type` F: Bricks will use \Bricks\Query::getloopobjecttype() to retrieve the looping iteration's object… · `/developer/hooks/filters/filter-bricks-query-loop_object_type`
- `bricks/query/no_results_content` F: You can programmatically change the query loop "no results content" using this filter · `/developer/hooks/filters/filter-bricks-query-no_results_content`
- `bricks/query/prepare_query_vars_from_settings` F: Filters the element settings before they are converted into query variables · `/developer/hooks/filters/bricks-query-prepare_query_vars_from_settings`
- `bricks/query/query_api_response` A: Runs after a Query API request is performed · `/developer/hooks/actions/bricks-query-query_api_response`
- `bricks/query/result` F: Modify fetched Bricks query results, including sorting posts or slicing an array returned by… · `/developer/hooks/filters/filter-bricks-query-result`
- `bricks/query/result_count` F: Filter the result count Bricks reports for a query object before pagination or related UI… · `/developer/hooks/filters/filter-bricks-query-result_count`
- `bricks/query/result_end` F: Filters the numeric ending result position reported by Query Results Summary · `/developer/hooks/filters/bricks-query-result_end`
- `bricks/query/result_max_num_pages` F: Filter the maximum number of pages Bricks reports for a query object, including the value… · `/developer/hooks/filters/filter-bricks-query-result_max_num_pages`
- `bricks/query/result_start` F: Filters the numeric starting result position reported by Query Results Summary · `/developer/hooks/filters/bricks-query-result_start`
- `bricks/query/run` F: The Bricks Query Loop supports 3 types of queries by default (Posts, Terms and Users) · `/developer/hooks/filters/filter-bricks-query-run`
- `bricks/query/run_fake` F: Defines the results of a "fake" query execution for custom or unsupported query types · `/developer/hooks/filters/bricks-query-run_fake`
- `bricks/query/supress_render_content` F: Determines whether to suppress the rendering of the query loop content · `/developer/hooks/filters/bricks-query-supress_render_content`
- `bricks_query_max_items_in_builder` F: Filters builder query results for custom object types when Bricks applies the builder… · `/developer/hooks/filters/bricks_query_max_items_in_builder`

## bricks/dynamic_data

- `bricks/dynamic_data/after_do_action` A: Runs after the dynamic data {doaction:myhook} tag is processed · `/developer/hooks/actions/bricks-dynamic_data-after_do_action`
- `bricks/dynamic_data/allowed_keys` F: Filter which argument keys Bricks accepts inside dynamic data tags, so you can support custom… · `/developer/hooks/filters/bricks-dynamic_data-allowed_keys`
- `bricks/dynamic_data/author_value` F: Filters the value returned by {author...} dynamic data tags (e.g., {authorname}, {authoremail}) · `/developer/hooks/filters/bricks-dynamic_data-author_value`
- `bricks/dynamic_data/before_do_action` A: Runs before the dynamic data {doaction:myhook} tag is processed · `/developer/hooks/actions/bricks-dynamic_data-before_do_action`
- `bricks/dynamic_data/do_action_context` F: Filters the action context used by the dynamic data do_action tag · `/developer/hooks/filters/bricks-dynamic_data-do_action_context`
- `bricks/dynamic_data/exclude_tags` F: Dynamic data tags are strings with a special syntax wrapped by curly brackets · `/developer/hooks/filters/filter-bricks-dynamic_data-exclude_tags`
- `bricks/dynamic_data/format_value` F: Filters the final processed value of any dynamic data tag before it is rendered · `/developer/hooks/filters/bricks-dynamic_data-format_value`
- `bricks/dynamic_data/meta_value/{meta_key}` F: Filter the value returned for a specific custom-field key when Bricks resolves dynamic data… · `/developer/hooks/filters/bricks-dynamic_data-meta_value-meta_key`
- `bricks/dynamic_data/post_terms_links` F: When rendering the terms assigned to a post using the dynamic data tag {posttermsmytaxonomy},… · `/developer/hooks/filters/filter-bricks-dynamic_data-post_terms_links`
- `bricks/dynamic_data/post_terms_separator` F: Programmatically set the post term separator like so: · `/developer/hooks/filters/filter-bricks-dynamic_data-post_terms_separator`
- `bricks/dynamic_data/read_more` F: If you use the dynamic data tag {readmore} you'll get an anchor tag (link) to the post with… · `/developer/hooks/filters/filter-bricks-dynamic_data-read_more`
- `bricks/dynamic_data/register_hook` F: Filters the WordPress action hook used to register Bricks dynamic data providers and tags · `/developer/hooks/filters/bricks-dynamic_data-register_hook`
- `bricks/dynamic_data/register_providers` F: Filters the dynamic data providers registered by Bricks · `/developer/hooks/filters/bricks-dynamic_data-register_providers`
- `bricks/dynamic_data/render_content` F: Filter the content string that Bricks parses for dynamic data tags before those tags are… · `/developer/hooks/filters/bricks-dynamic_data-render_content`
- `bricks/dynamic_data/render_tag` F: Handle single dynamic data tags through the legacy render filter, with fallback behavior for… · `/developer/hooks/filters/bricks-dynamic_data-render_tag`
- `bricks/dynamic_data/render_tag/{tag}` F: Handle a specific dynamic data tag without running unrelated single-tag render callbacks · `/developer/hooks/filters/bricks-dynamic_data-render_tag-tag`
- `bricks/dynamic_data/replace_nonexistent_tags` F: Dynamic data tags are strings with a special syntax wrapped by curly brackets · `/developer/hooks/filters/filter-bricks-dynamic_data-replace_nonexistent_tags`
- `bricks/dynamic_data/tag_value_parsed` A: Runs after Bricks parses a dynamic data tag value · `/developer/hooks/actions/bricks-dynamic_data-tag_value_parsed`
- `bricks/dynamic_data/tags_registered` A: Runs after all core dynamic data tags have been registered · `/developer/hooks/actions/bricks-dynamic_data-tags_registered`
- `bricks/dynamic_data/text_separator` F: Filters the separator used when joining array values in a dynamic data tag (text context) · `/developer/hooks/filters/bricks-dynamic_data-text_separator`
- `bricks/dynamic_data/user_value` F: Filters the value returned by {wpuser...} dynamic data tags (e.g., {wpuseremail}, {wpuserrole}) · `/developer/hooks/filters/bricks-dynamic_data-user_value`

## bricks/builder

- `bricks/builder/codemirror_config` F: Use this filter to customize the configuration of CodeMirror 5, the code editor used within… · `/developer/hooks/filters/filter-bricks-builder-codemirror_config`
- `bricks/builder/color_palette` F: Place and customize the following filter to display a different default color palette for the… · `/developer/hooks/filters/filter-color-palette`
- `bricks/builder/current_page_type` F: Filters the detected current page type stored in Database::$pagedata['currentpagetype'] · `/developer/hooks/filters/bricks-builder-current_page_type`
- `bricks/builder/data_post_id` F: Filters the post ID used by Bricks to retrieve page data (header, content, footer) · `/developer/hooks/filters/bricks-builder-data_post_id`
- `bricks/builder/dynamic_wrapper` F: Filters the dynamic wrappers available in the Bricks builder · `/developer/hooks/filters/bricks-builder-dynamic_wrapper`
- `bricks/builder/elements` F: Determine which elements to use in Bricks by out-commenting the ones you don't want to use · `/developer/hooks/filters/filter-bricks-builder-elements`
- `bricks/builder/first_element_category` F: Filters the default expanded element category in the Bricks builder panel · `/developer/hooks/filters/bricks-builder-first_element_category`
- `bricks/builder/i18n` F: Place and customize the following filter to add translatable string to the builder · `/developer/hooks/filters/filter-bricks-i18n`
- `bricks/builder/image_size_options` F: The bricks/builder/imagesizes hook gives developers the ability to customize image size… · `/developer/hooks/filters/filter-bricks-builder-image_size_options`
- `bricks/builder/map_styles` F: Filter the custom map styles available to the Bricks Map element in the builder · `/developer/hooks/filters/filter-bricks-builder-mapstyles`
- `bricks/builder/post_title` F: Filters the post title displayed in the Bricks builder interface (e.g., in search results,… · `/developer/hooks/filters/bricks-builder-post_title`
- `bricks/builder/save_messages` F: Place and customize the following filter to display different save message every time you… · `/developer/hooks/filters/filter-save-messages`
- `bricks/builder/standard_fonts` F: Place and customize the following filter to display a different set of web-safe fonts in the… · `/developer/hooks/filters/filter-standard-fonts`
- `bricks/builder/state_group_definitions` F: Filters builder state group definitions used for WooCommerce modular element preview states · `/developer/hooks/filters/bricks-builder-state_group_definitions`
- `bricks/builder/supported_post_types` F: Filters the list of post types that are enabled for editing with Bricks · `/developer/hooks/filters/bricks-builder-supported_post_types`
- `bricks/builder/switch_locale` A: Runs when Bricks switches the builder locale · `/developer/hooks/actions/bricks-builder-switch_locale`
- `bricks/builder/term_name` F: Filters the term name displayed in the Bricks builder interface (e.g., in taxonomy pickers) · `/developer/hooks/filters/bricks-builder-term_name`

## bricks/query_filters

- `bricks/query_filters/custom_field_index_rows` F: Filters the index rows generated for a custom field in the Query Filters system · `/developer/hooks/filters/bricks-query_filters-custom_field_index_rows`
- `bricks/query_filters/custom_field_meta_query` F: Filters the metaquery generated for a custom field filter in the Query Filters system · `/developer/hooks/filters/bricks-query_filters-custom_field_meta_query`
- `bricks/query_filters/datepicker_custom_field_meta_query` F: Filter the custom-field meta query generated by a Datepicker filter, with notes on separate… · `/developer/hooks/filters/bricks-query_filters-datepicker_custom_field_meta_query`
- `bricks/query_filters/default_value` F: Supply or disable initial query-filter selections using the original page, product, or… · `/developer/hooks/filters/bricks-query_filters-default_value`
- `bricks/query_filters/element_data` F: Filters the data for a filter element before it is saved to the internal index table… · `/developer/hooks/filters/bricks-query_filters-element_data`
- `bricks/query_filters/filter_query_vars` F: Filters the query variables generated by an active filter element before they are applied to… · `/developer/hooks/filters/bricks-query_filters-filter_query_vars`
- `bricks/query_filters/get_filter_object_ids` F: Filters the object IDs used to build query filter counts · `/developer/hooks/filters/bricks-query_filters-get_filter_object_ids`
- `bricks/query_filters/index_args` F: Filters the query arguments used by the Query Filters indexer to find objects (posts, terms,… · `/developer/hooks/filters/bricks-query_filters-index_args`
- `bricks/query_filters/index_post/before` A: Runs before a post is indexed for Query Filters · `/developer/hooks/actions/bricks-query_filters-index_post-before`
- `bricks/query_filters/index_post/meta_exists` F: Determines if a custom field (meta key) exists for a specific post during the indexing process · `/developer/hooks/filters/bricks-query_filters-index_post-meta_exists`
- `bricks/query_filters/index_post/wcField` F: A specialized hook for indexing WooCommerce product fields (like price, stock status, rating)… · `/developer/hooks/filters/bricks-query_filters-index_post-wcfield`
- `bricks/query_filters/index_post/{source}` F: Filters index rows generated for a post when the filter source is unknown or provided by an… · `/developer/hooks/filters/bricks-query_filters-index_post-source`
- `bricks/query_filters/index_user/before` A: Runs before a user is indexed for Query Filters · `/developer/hooks/actions/bricks-query_filters-index_user-before`
- `bricks/query_filters/index_user/meta_exists` F: Determines if a custom field (meta key) exists for a specific user during the indexing process · `/developer/hooks/filters/bricks-query_filters-index_user-meta_exists`
- `bricks/query_filters/range_custom_field_meta_query` F: Filters the metaquery generated for a range filter (slider) targeting a custom field · `/developer/hooks/filters/bricks-query_filters-range_custom_field_meta_query`
- `bricks/query_filters/reindex` A: Rebuild the Query Filters index from PHP after an import or on a recurring WP-Cron schedule · `/developer/hooks/actions/bricks-query_filters-reindex`
- `bricks/query_filters/sort_query_vars` F: Filters the query variables generated by an active "Sort" filter element · `/developer/hooks/filters/bricks-query_filters-sort_query_vars`

## bricks/woocommerce

- `bricks/woocommerce/ajax_render_post_id` F: Filters the post ID used for WooCommerce AJAX rendering · `/developer/hooks/filters/bricks-woocommerce-ajax_render_post_id`
- `bricks/woocommerce/cart_proceed_label` F: Allows you to modify the text of the "Proceed to checkout" button in the WooCommerce Cart… · `/developer/hooks/filters/bricks-woocommerce-cart_proceed_label`
- `bricks/woocommerce/dynamic_fragments/fragments` F: Filters WooCommerce dynamic fragments before the AJAX response is sent · `/developer/hooks/filters/bricks-woocommerce-dynamic_fragments-fragments`
- `bricks/woocommerce/dynamic_fragments/html` F: Filters rendered HTML for a WooCommerce dynamic fragment · `/developer/hooks/filters/bricks-woocommerce-dynamic_fragments-html`
- `bricks/woocommerce/dynamic_fragments/targets` F: Filters WooCommerce dynamic fragment targets before rendering · `/developer/hooks/filters/bricks-woocommerce-dynamic_fragments-targets`
- `bricks/woocommerce/predefined_elements/generated_payload` F: Filters a generated WooCommerce predefined element payload · `/developer/hooks/filters/bricks-woocommerce-predefined_elements-generated_payload`
- `bricks/woocommerce/predefined_elements/local_presets` F: Filters local WooCommerce predefined element presets · `/developer/hooks/filters/bricks-woocommerce-predefined_elements-local_presets`
- `bricks/woocommerce/predefined_elements/remote_payload` F: Filters the remote WooCommerce predefined elements payload · `/developer/hooks/filters/bricks-woocommerce-predefined_elements-remote_payload`
- `bricks/woocommerce/predefined_elements/remote_url` F: Filters the remote URL for WooCommerce predefined element presets · `/developer/hooks/filters/bricks-woocommerce-predefined_elements-remote_url`
- `bricks/woocommerce/products_filters/options` F: Allows you to modify the options available in the WooCommerce Products Filter element · `/developer/hooks/filters/bricks-woocommerce-products_filters-options`
- `bricks/woocommerce/products_orderby_options` F: Filters WooCommerce product order-by options used by Bricks · `/developer/hooks/filters/bricks-woocommerce-products_orderby_options`
- `bricks/woocommerce/shipping_options/primary_label` F: Customize the primary label of each rate in the WooCommerce Shipping options element · `/developer/hooks/filters/bricks-woocommerce-shipping_options-primary_label`
- `bricks/woocommerce/shipping_options/secondary_label` F: Customize or remove the secondary label of each rate in the WooCommerce Shipping options… · `/developer/hooks/filters/bricks-woocommerce-shipping_options-secondary_label`

## bricks/form

- `bricks/form/action/{form_action}` F: The bricks/form/action/{formaction} filter is triggered when a custom action (one that is not… · `/developer/hooks/filters/filter-bricks-form-action-form_action`
- `bricks/form/create_post/meta_value` F: is used within the Create post form action in Bricks · `/developer/hooks/filters/filter-bricks-form-create_post-meta_value`
- `bricks/form/custom_action` A: Runs when a form with a "Custom" action is submitted · `/developer/hooks/actions/bricks-form-custom_action`
- `bricks/form/file_directory` F: Filter the directory Bricks uses when uploaded form files are saved into a custom… · `/developer/hooks/filters/bricks-form-file_directory`
- `bricks/form/recaptcha_score_threshold` F: Filters the minimum score required for Google reCAPTCHA v3 validation in Bricks forms · `/developer/hooks/filters/bricks-form-recaptcha_score_threshold`
- `bricks/form/response` F: Filters the JSON response sent to the browser after a Bricks form submission · `/developer/hooks/filters/bricks-form-response`
- `bricks/form/save-submission/form_data` F: The bricks/form/save-submission/formdata filter allows you to modify submitted Bricks form… · `/developer/hooks/filters/bricks-form-save-submission-form_data`
- `bricks/form/submission-table/file_url` F: Filters the URL of an uploaded file displayed in the Form Submissions table in the admin area · `/developer/hooks/filters/bricks-form-submission-table-file_url`
- `bricks/form/tinymce_settings` F: Filters the TinyMCE configuration settings for "Rich Text" fields in Bricks forms · `/developer/hooks/filters/bricks-form-tinymce_settings`
- `bricks/form/update_post/meta_value` F: is part of the Update post form action in Bricks · `/developer/hooks/filters/filter-bricks-form-update_post-meta_value`
- `bricks/form/validate` F: Filters the validation errors for a form submission · `/developer/hooks/filters/bricks-form-validate`

## bricks/filter_element

- `bricks/filter_element/before_set_data_source_from_custom_field` A: Runs before setting the data source for a filter element that uses a custom field · `/developer/hooks/actions/bricks-filter_element-before_set_data_source_from_custom_field`
- `bricks/filter_element/controls` F: Filters the controls available for filter elements (e.g., Checkbox, Radio, Select, Range) · `/developer/hooks/filters/bricks-filter_element-controls`
- `bricks/filter_element/count_source_wcField` F: Filters the count data specifically for WooCommerce field filters (e.g., price, rating) · `/developer/hooks/filters/bricks-filter_element-count_source_wcfield`
- `bricks/filter_element/count_source_{filter_source}` F: Filters indexed count data for a specific custom filter source · `/developer/hooks/filters/bricks-filter_element-count_source-filter_source`
- `bricks/filter_element/data_source_wcField` F: Filters the data source (options) specifically for WooCommerce field filters · `/developer/hooks/filters/bricks-filter_element-data_source_wcfield`
- `bricks/filter_element/data_source_{filter_source}` F: Filters the data source (options) for a specific filter source · `/developer/hooks/filters/bricks-filter_element-data_source-filter_source`
- `bricks/filter_element/datepicker_date_format` F: Filters the PHP date format string used by the Filter: Datepicker element · `/developer/hooks/filters/bricks-filter_element-datepicker_date_format`
- `bricks/filter_element/datepicker_db_date_format` F: Filters the database date format used by a Datepicker filter element · `/developer/hooks/filters/bricks-filter_element-datepicker_db_date_format`
- `bricks/filter_element/filtered_source` F: Filters the data retrieved from the index representing the available filter options and their… · `/developer/hooks/filters/bricks-filter_element-filtered_source`
- `bricks/filter_element/populated_options` F: The bricks/filterelement/populatedoptions PHP filter allows you to modify the populated… · `/developer/hooks/filters/filter-bricks-filter_element-populated_options`

## bricks/element

- `bricks/element/builder_setup_query` F: Filters the query arguments used to set up the preview context in the builder (e.g., when… · `/developer/hooks/filters/bricks-element-builder_setup_query`
- `bricks/element/form/datepicker_options` F: Filters the Flatpickr options for the datepicker field in the Form element · `/developer/hooks/filters/bricks-element-form-datepicker_options`
- `bricks/element/form/honeypot/result` F: Filters the result returned when a honeypot field is triggered (spam detection) · `/developer/hooks/filters/bricks-element-form-honeypot-result`
- `bricks/element/maybe_set_aria_current_page` F: Filters the boolean value that determines whether to add the aria-current="page" attribute to… · `/developer/hooks/filters/bricks-element-maybe_set_aria_current_page`
- `bricks/element/render` F: Bricks 1.5 introduces the new bricks/element/render filter · `/developer/hooks/filters/filter-bricks-element-render`
- `bricks/element/render_attributes` F: Starting with Bricks 1.3.7 you may manipulate the HTML attributes of a given element using… · `/developer/hooks/filters/filter-bricks-element-render_attributes`
- `bricks/element/set_root_attributes` F: Bricks 1.4 with its improved & slimmer DOM structure now requires to add the element ID, root… · `/developer/hooks/filters/filter-bricks-set_root_attributes`
- `bricks/element/settings` F: Bricks 1.5 adds the possibility to change the element settings before it is rendered · `/developer/hooks/filters/filter-bricks-element-settings`

## bricks/frontend

- `bricks/frontend/after_render_data` A: Runs after the Bricks\Frontend::renderdata method has finished generating the HTML for a set… · `/developer/hooks/actions/bricks-frontend-after_render_data`
- `bricks/frontend/before_render_data` A: Runs before the Bricks\Frontend::renderdata method starts generating the HTML for a set of… · `/developer/hooks/actions/bricks-frontend-before_render_data`
- `bricks/frontend/disable_opengraph` F: Determines whether Bricks should generate and output Open Graph meta tags (e.g., og:title,… · `/developer/hooks/filters/bricks-frontend-disable_opengraph`
- `bricks/frontend/disable_seo` F: Determines whether Bricks should generate and output SEO meta tags (e.g., description,… · `/developer/hooks/filters/bricks-frontend-disable_seo`
- `bricks/frontend/render_data` F: The filter allows you to modify the rendered content for different areas like header,… · `/developer/hooks/filters/filter-bricks-frontend-render_data`
- `bricks/frontend/render_element` F: The bricks/frontend/renderelement filter allows you to modify the HTML output of any element… · `/developer/hooks/filters/filter-bricks-frontend-render_element`
- `bricks/frontend/render_loop` F: Filters the HTML output of a query loop iteration · `/developer/hooks/filters/bricks-frontend-render_loop`

## bricks/get

- `bricks/get_builder_edit_link` F: Filters the "Edit with Bricks" URL generated for a post · `/developer/hooks/filters/bricks-get_builder_edit_link`
- `bricks/get_remote_templates_data` F: Filters the data retrieved from a remote template source (e.g., the Bricks Community… · `/developer/hooks/filters/bricks-get_remote_templates_data`
- `bricks/get_template_authors` F: Filters the list of authors displayed in the Bricks template manager · `/developer/hooks/filters/bricks-get_template_authors`
- `bricks/get_template_bundles` F: Filters the list of template bundles displayed in the Bricks template manager · `/developer/hooks/filters/bricks-get_template_bundles`
- `bricks/get_template_tags` F: Filters the list of template tags displayed in the Bricks template manager · `/developer/hooks/filters/bricks-get_template_tags`
- `bricks/get_templates` F: Filters the list of templates returned by the Templates::gettemplates() method · `/developer/hooks/filters/bricks-get_templates`
- `bricks/get_the_title` F: Filters the page title returned by Helpers::getthetitle() · `/developer/hooks/filters/bricks-get_the_title`

## bricks/acf

- `bricks/acf/filter_field_groups` F: Filters the ACF field groups available in the Bricks dynamic data picker · `/developer/hooks/filters/bricks-acf-filter_field_groups`
- `bricks/acf/google_map/address_parts` F: Filters the parts of the address displayed when rendering an ACF Google Map field · `/developer/hooks/filters/bricks-acf-google_map-address_parts`
- `bricks/acf/google_map/show_as_address` F: Determines whether the ACF Google Map field dynamic data should be rendered as a formatted… · `/developer/hooks/filters/bricks-acf-google_map-show_as_address`
- `bricks/acf/google_map/text_output` F: Filters the final HTML output of the ACF Google Map field dynamic data · `/developer/hooks/filters/bricks-acf-google_map-text_output`
- `bricks/acf/taxonomy/show_as_link` F: Determines whether the ACF Taxonomy field dynamic data output should be rendered as links to… · `/developer/hooks/filters/bricks-acf-taxonomy-show_as_link`

## bricks/auth

- `bricks/auth/custom_login_redirect` F: allows customization of the redirect page ID for the login page · `/developer/hooks/filters/filter-bricks-auth-custom_login_redirect`
- `bricks/auth/custom_lost_password_redirect` F: enables the modification of the redirect page ID for the lost password page · `/developer/hooks/filters/filter-bricks-auth-custom_lost_password_redirect`
- `bricks/auth/custom_redirect_url` F: is distinct from other authentication-related filters in that it provides a broad scope for… · `/developer/hooks/filters/filter-bricks-auth-custom_redirect_url`
- `bricks/auth/custom_registration_redirect` F: allows for the customization of the redirect page ID for the registration page · `/developer/hooks/filters/filter-bricks-auth-custom_registration_redirect`
- `bricks/auth/custom_reset_password_redirect` F: provides a way to change the redirect page ID for the reset password page · `/developer/hooks/filters/filter-bricks-auth-custom_reset_password_redirect`

## bricks/code

- `bricks/code/allow_execution` F: An alternative to the Disable code execution setting under Bricks > Settings > Builder Access · `/developer/hooks/filters/filter-bricks-code-allow_execution`
- `bricks/code/disable_execution` F: This PHP filter allows you to disable code execution within the Bricks builder programmatically · `/developer/hooks/filters/filter-bricks-code-disable_execution`
- `bricks/code/disallow_keywords` F: introduces another level of security when using the Code element to run code · `/developer/hooks/filters/filter-bricks-code-disallow_keywords`
- `bricks/code/echo_everywhere` F: Determines whether the {echo:} dynamic data tag should be parsed recursively if it appears… · `/developer/hooks/filters/bricks-code-echo_everywhere`
- `bricks/code/echo_function_names` F: Starting at Bricks 1.9.7, you must explicitly allow any function names you want to call via… · `/developer/hooks/filters/filter-bricks-code-echo_function_names`

## bricks/elements

- `bricks/elements/&#123;element_name&#125;/controls` F: Since Bricks 1.3.2 it is possible to add custom controls to any element like so: · `/developer/hooks/filters/filter-bricks-elements-element_name-controls`
- `bricks/elements/nav_menu/menus` F: Filters the nav menus shown in the Nav Menu element while in the builder · `/developer/hooks/filters/bricks-elements-nav_menu-menus`
- `bricks/elements/nav_menu/name` F: Filters a nav menu label shown in the Nav Menu element · `/developer/hooks/filters/bricks-elements-nav_menu-name`
- `bricks/elements/{element_name}/control_groups` F: Since Bricks 1.4 it is possible to add custom control groups to a specific element like so: · `/developer/hooks/filters/filter-bricks-elements-element_name-control_groups`
- `bricks/elements/{element_name}/scripts` F: Filters the script handles registered for a specific element · `/developer/hooks/filters/bricks-elements-element_name-scripts`

## bricks/content

- `bricks/content/attributes` F: Programmatically add HTML attributes to the main tag · `/developer/hooks/filters/filter-bricks-content-attributes`
- `bricks/content/html_after_begin` F: Available since version 1.6, this filter allows you to customize or insert HTML strings after… · `/developer/hooks/filters/filter-bricks-content-html_after_begin`
- `bricks/content/html_before_end` F: Available since version 1.6, this filter allows you to customize or insert HTML strings… · `/developer/hooks/filters/filter-bricks-content-html_before_end`
- `bricks/content/tag` F: Filter which HTML tag Bricks uses for the #brx-content wrapper around rendered page content · `/developer/hooks/filters/filter-bricks-content-tag`

## bricks/database

- `bricks/database/bricks_get_all_templates_by_type_args` F: Filters the query arguments used to retrieve all Bricks templates · `/developer/hooks/filters/bricks-database-bricks_get_all_templates_by_type_args`
- `bricks/database/content_type` F: Filters the content type determined by Bricks for the current page request · `/developer/hooks/filters/bricks-database-content_type`
- `bricks/database/get_all_templates_by_type/after_query` A: Runs after Bricks queries templates by type · `/developer/hooks/actions/bricks-database-get_all_templates_by_type-after_query`
- `bricks/database/get_all_templates_cache_key` F: Filters the cache key used to store and retrieve the list of all Bricks templates · `/developer/hooks/filters/bricks-database-get_all_templates_cache_key`

## bricks/query_api

- `bricks/query_api/body` F: Filters the body used by a Query API element request · `/developer/hooks/filters/bricks-query_api-body`
- `bricks/query_api/headers` F: Filters the headers used by a Query API element request · `/developer/hooks/filters/bricks-query_api-headers`
- `bricks/query_api/request_args` F: Filters the request arguments used by a Query API element · `/developer/hooks/filters/bricks-query_api-request_args`
- `bricks/query_api/total_pages` F: Filters the total number of pages calculated for an external API query loop · `/developer/hooks/filters/bricks-query_api-total_pages`

## bricks/render

- `bricks/render_footer` F: Filters the rendered HTML of the Bricks footer template · `/developer/hooks/filters/bricks-render_footer`
- `bricks/render_header` F: Filters the rendered HTML of the Bricks header template · `/developer/hooks/filters/bricks-render_header`
- `bricks/render_query_loop_trail` F: Control whether Bricks renders the query loop trail node that frontend JavaScript uses to… · `/developer/hooks/filters/filter-bricks-render_query_loop_trail`
- `bricks/render_with_bricks` F: Determines whether a specific post or page should be rendered using Bricks · `/developer/hooks/filters/bricks-render_with_bricks`

## bricks/after

- `bricks_after_footer` A: Runs after Bricks renders the footer and before the site wrapper closes · `/developer/hooks/actions/bricks-after_footer`
- `bricks_after_header` A: Runs after Bricks renders the header template · `/developer/hooks/actions/bricks-after_header`
- `bricks_after_site_wrapper` A: Runs in footer.php after the footer render action and before wp_footer() · `/developer/hooks/actions/bricks-after_site_wrapper`

## bricks/before

- `bricks_before_footer` A: Runs before Bricks renders the footer template · `/developer/hooks/actions/bricks-before_footer`
- `bricks_before_header` A: Runs before Bricks renders the header template · `/developer/hooks/actions/bricks-before_header`
- `bricks_before_site_wrapper` A: Runs in header.php before the header render action · `/developer/hooks/actions/bricks-before_site_wrapper`

## bricks/breadcrumbs

- `bricks/breadcrumbs/home_label` F: Filters the label text used for the "Home" link in the Breadcrumbs element · `/developer/hooks/filters/bricks-breadcrumbs-home_label`
- `bricks/breadcrumbs/items` F: Filters the array of breadcrumb items (HTML strings) before they are rendered in the… · `/developer/hooks/filters/bricks-breadcrumbs-items`
- `bricks/breadcrumbs/separator` F: Filters the separator HTML displayed between items in the Breadcrumbs element · `/developer/hooks/filters/bricks-breadcrumbs-separator`

## bricks/combined_search

- `bricks/combined_search/post_ids` F: Filters the list of post IDs returned by the combined search logic (used in AJAX search… · `/developer/hooks/filters/bricks-combined_search-post_ids`
- `bricks/combined_search/term_ids` F: Filters the list of term IDs returned by the combined search logic (used in AJAX search… · `/developer/hooks/filters/bricks-combined_search-term_ids`
- `bricks/combined_search/user_ids` F: Filters the list of user IDs returned by the combined search logic (used in AJAX search… · `/developer/hooks/filters/bricks-combined_search-user_ids`

## bricks/conditions

- `bricks/conditions/groups` F: Filters the condition groups available in the element conditions interface · `/developer/hooks/filters/bricks-conditions-groups`
- `bricks/conditions/options` F: Filters the condition options available in the element conditions interface · `/developer/hooks/filters/bricks-conditions-options`
- `bricks/conditions/result` F: Filters the boolean result of a condition check · `/developer/hooks/filters/bricks-conditions-result`

## bricks/metabox

- `bricks/metabox/checkbox_value` F: Filters the output value of a Meta Box checkbox field when rendered via Bricks dynamic data · `/developer/hooks/filters/bricks-metabox-checkbox_value`
- `bricks/metabox/show_as_map` F: Determines whether a Meta Box map field should be rendered as a map (using rwmbmeta()) or as… · `/developer/hooks/filters/bricks-metabox-show_as_map`
- `bricks/metabox/taxonomy/show_as_link` F: Determines whether Meta Box taxonomy fields retrieved via dynamic data should be rendered as… · `/developer/hooks/filters/bricks-metabox-taxonomy-show_as_link`

## bricks/pagination

- `bricks/pagination/current_page` F: The bricks/pagination/currentpage filter allows you to modify the current page number used in… · `/developer/hooks/filters/bricks-pagination-current_page`
- `bricks/pagination/custom_logic` F: Enable custom pagination logic in Bricks when your query type needs custom current-page and… · `/developer/hooks/filters/bricks-pagination-custom_logic`
- `bricks/pagination/total_pages` F: The bricks/pagination/totalpages filter allows you to modify the total number of pages used… · `/developer/hooks/filters/bricks-pagination-total_pages`

## bricks/query_filters_indexer

- `bricks/query_filters_indexer/post/wcField` F: A specialized hook for the Query Filters Indexer to generate index rows for WooCommerce… · `/developer/hooks/filters/bricks-query_filters_indexer-post-wcfield`
- `bricks/query_filters_indexer/post/{filter_source}` F: Filters index rows generated by the Query Filters Indexer for an unknown or… · `/developer/hooks/filters/bricks-query_filters_indexer-post-filter_source`
- `bricks/query_filters_indexer/validate_job_settings` F: Validates the settings of a filter job before the Query Filters Indexer processes it · `/developer/hooks/filters/bricks-query_filters_indexer-validate_job_settings`

## bricks/svg

- `bricks/svg/allowed_attributes` F: Filters the list of allowed SVG attributes during sanitization · `/developer/hooks/filters/bricks-svg-allowed_attributes`
- `bricks/svg/allowed_tags` F: Filters the list of allowed SVG tags during sanitization · `/developer/hooks/filters/bricks-svg-allowed_tags`
- `bricks/svg/bypass_sanitization` F: Determines whether to bypass the SVG sanitization process when uploading SVG files · `/developer/hooks/filters/bricks-svg-bypass_sanitization`

## bricks/user_activation_email

- `bricks/user_activation_email/content` F: Filters the content for Bricks user activation emails · `/developer/hooks/filters/bricks-user_activation_email-content`
- `bricks/user_activation_email/from_name` F: Filters the sender name for Bricks user activation emails · `/developer/hooks/filters/bricks-user_activation_email-from_name`
- `bricks/user_activation_email/subject` F: Filters the subject for Bricks user activation emails · `/developer/hooks/filters/bricks-user_activation_email-subject`

## Other hooks

- `bricks//assets/load_webfonts` F: Bricks 1.4 introduces the possibility to "Disable Google Fonts" · `/developer/hooks/filters/filter-bricks-assets-load_webfonts`
- `bricks/active_templates` F: Filter the active Bricks templates applied to the current request so you can add, remove, or… · `/developer/hooks/filters/filter-bricks-active_templates`
- `bricks/active_templates` F: Filters the array of active templates (header, footer, content, popup) that Bricks has… · `/developer/hooks/filters/bricks-active_templates`
- `bricks/ajax/get_pages_args` F: Filters the query arguments used when searching for pages or posts within the Bricks builder… · `/developer/hooks/filters/bricks-ajax-get_pages_args`
- `bricks/allowed_html_tags` F: Filters the list of allowed HTML tags that can be used when selecting a "Custom" HTML tag in… · `/developer/hooks/filters/bricks-allowed_html_tags`
- `bricks/allowed_html_tags` F: Starting at version 1.10.2 Bricks restricts the allowed HTML tags to the WordPress core logic… · `/developer/hooks/filters/filter-bricks-allowed_html_tags`
- `bricks/api/get_templates_data` F: Filters the data returned by the Bricks REST API endpoint /get-templates-data/ · `/developer/hooks/filters/bricks-api-get_templates_data`
- `bricks/archive_product/after` A: Runs after the Bricks content is rendered on a WooCommerce product archive page when a Bricks… · `/developer/hooks/actions/bricks-archive_product-after`
- `bricks/archive_product/before` A: Runs before the Bricks content is rendered on a WooCommerce product archive page when a… · `/developer/hooks/actions/bricks-archive_product-before`
- `bricks/assets/generate_css_from_element` F: Add custom element names to Bricks CSS generation so looped child styles are included for… · `/developer/hooks/filters/filter-bricks-assets-generate_css_from_element`
- `bricks/body/attributes` F: Filter the HTML attributes Bricks adds to the body tag on the frontend · `/developer/hooks/filters/filter-bricks-body-attributes`
- `bricks/cmb2/checkbox_value` F: Filters the output value of a CMB2 checkbox field when rendered via Bricks dynamic data · `/developer/hooks/filters/bricks-cmb2-checkbox_value`
- `bricks/comments/author_tag` F: Filters the HTML tag used to wrap the comment author's name in the comments list · `/developer/hooks/filters/bricks-comments-author_tag`
- `bricks/comments/timestamp` F: When using the Bricks Post Comments element, the comment default timestamp text will show the… · `/developer/hooks/filters/filter-bricks-comments-timestamp`
- `bricks/content_analysis/full_post_content_id` F: Filters the post ID Bricks treats as the full-content target during content analysis · `/developer/hooks/filters/bricks-content_analysis-full_post_content_id`
- `bricks/custom_fonts/mime_types` F: Filters the list of allowed MIME types for custom font uploads in the Bricks Custom Fonts… · `/developer/hooks/filters/bricks-custom_fonts-mime_types`
- `bricks/default_page_title` F: Since 1.8, Bricks automatically adds default page titles to all non-Bricks pages · `/developer/hooks/filters/filter-bricks-default_page_title`
- `bricks/drafts/keep_days` F: Set the cleanup age for finished Bricks drafts and version publish undo points while keeping… · `/developer/hooks/filters/bricks-drafts-keep_days`
- `bricks/dynamic_tags_list` F: Filters the list of dynamic data tags available in the builder's dynamic data picker · `/developer/hooks/filters/bricks-dynamic_tags_list`
- `bricks/export_template_args` F: Filters the URL arguments used for the "Export Template" link in the Bricks templates list… · `/developer/hooks/filters/bricks-export_template_args`
- `bricks/filter-element/datepicker_options` F: Filters the Flatpickr options used by the Filter: Datepicker element · `/developer/hooks/filters/bricks-filter-element-datepicker_options`
- `bricks/filter/taxonomy_args` F: Filters the arguments passed to getterms() when generating options for taxonomy-based filter… · `/developer/hooks/filters/bricks-filter-taxonomy_args`
- `bricks/fix_filter_element_db` F: Allows plugins to intercept and handle the database update process for filter elements on a… · `/developer/hooks/filters/bricks-fix_filter_element_db`
- `bricks/footer/attributes` F: Programmatically add HTML attributes to the footer tag · `/developer/hooks/filters/filter-bricks-footer-attributes`
- `bricks/generate_css_file` A: If your CSS loading method is set to External files, this hook will be triggered when a CSS… · `/developer/hooks/actions/action-bricks-generate_css_file`
- `bricks/get_element_data/maybe_from_post_id` F: Provide an alternate post ID for Bricks element-data lookups when custom elements reference… · `/developer/hooks/filters/filter-bricks-get_element_data-maybe_from_post_id`
- `bricks/get_templates/query_after` A: Runs after Bricks queries templates · `/developer/hooks/actions/bricks-get_templates-query_after`
- `bricks/get_templates/query_vars` F: Filters the query arguments used by Templates::gettemplatesquery() to retrieve Bricks templates · `/developer/hooks/filters/bricks-get_templates-query_vars`
- `bricks/get_templates_query/cache_key` F: Filters the cache key used by Templates::gettemplatesquery() to store and retrieve template… · `/developer/hooks/filters/bricks-get_templates_query-cache_key`
- `bricks/get_terms_options/enable_limit` F: Enables a limit on the number of taxonomies queried when fetching terms for builder controls · `/developer/hooks/filters/bricks-get_terms_options-enable_limit`
- `bricks/get_terms_options/excluded_taxonomies` F: Filters the list of taxonomies excluded from term selection controls in the builder · `/developer/hooks/filters/bricks-get_terms_options-excluded_taxonomies`
- `bricks/global_history/keep_days` F: Set the age window that protects all recent global data history entries from automatic cleanup · `/developer/hooks/filters/bricks-global_history-keep_days`
- `bricks/global_history/keep_latest` F: Set the minimum number of recent history entries kept for each shared Bricks item during… · `/developer/hooks/filters/bricks-global_history-keep_latest`
- `bricks/handle_no_results_children_elements` F: Determines whether Bricks should run logic to handle children elements displayed when a query… · `/developer/hooks/filters/bricks-handle_no_results_children_elements`
- `bricks/header/attributes` F: Programmatically add HTML attributes to the header tag · `/developer/hooks/filters/filter-bricks-header-attributes`
- `bricks/helpers/get_posts_args` F: The bricks/helpers/getpostsargs filter allows you to modify the query arguments used when… · `/developer/hooks/filters/bricks-helpers-get_posts_args`
- `bricks/is_layout_element` F: Allows to define your custom elements as a layout element, so they are recognised like the… · `/developer/hooks/filters/filter-bricks-is_layout_element`
- `bricks/link_css_selectors` F: Use this filter in your child theme to overwrite/extend the CSS selectors the "Theme Styles >… · `/developer/hooks/filters/filter-bricks-link_css_selectors`
- `bricks/load_elements/after` A: Runs after Bricks loads element classes · `/developer/hooks/actions/bricks-load_elements-after`
- `bricks/load_elements/before` A: Runs before Bricks loads element classes · `/developer/hooks/actions/bricks-load_elements-before`
- `bricks/maintenance/should_apply` F: Override whether Bricks maintenance mode or coming-soon mode should be applied for the… · `/developer/hooks/filters/filter-bricks-maintenance-should_apply`
- `bricks/media_browser/health/file_status` F: Report the file status of offloaded attachments to Bricks Media Health without treating a… · `/developer/hooks/filters/bricks-media-browser-health-file-status`
- `bricks/nav_menu/menu` F: The bricks/navmenu/menu filter allows you to modify the navigation menu dynamically in Bricks… · `/developer/hooks/filters/filter-bricks-nav_menu-menu`
- `bricks/paginate_links_args` F: Filters the arguments passed to the WordPress paginatelinks() function when generating… · `/developer/hooks/filters/bricks-paginate_links_args`
- `bricks/password_protection/cookie_expires` F: Adjust the expiration time for the password cookie used by the password protection template · `/developer/hooks/filters/filter-bricks-password_protection-cookie-expires`
- `bricks/password_protection/is_active` F: Use this filter to add custom rules that determine whether a password protection template… · `/developer/hooks/filters/filter-bricks-password_protection-is_active`
- `bricks/placeholder_image` F: The bricks/placeholderimage filter allows you to override the default placeholder image used… · `/developer/hooks/filters/filter-bricks-placeholder_image`
- `bricks/polylang/builder_ajax_params` F: Filters the Polylang AJAX parameters injected into builder media requests · `/developer/hooks/filters/bricks-polylang-builder_ajax_params`
- `bricks/polylang/exclude_controls_from_translation` F: Filters Bricks control keys excluded from Polylang translation · `/developer/hooks/filters/bricks-polylang-exclude_controls_from_translation`
- `bricks/popup/attributes` F: Filters the HTML attributes of the popup container · `/developer/hooks/filters/bricks-popup-attributes`
- `bricks/posts/merge_query` F: Since Bricks 1.3.7 you'll be able to decide if a certain element query should be merged with… · `/developer/hooks/filters/filter-bricks-posts-merge_query`
- `bricks/posts/query_vars` F: Since Bricks 1.3.2 you may manipulate the posts, products, or Query Loop elements query vars… · `/developer/hooks/filters/filter-bricks-posts-query_vars`
- `bricks/query_filters_cf_integration/register_providers` F: Filters custom field providers used by query filter integrations · `/developer/hooks/filters/bricks-query_filters_cf_integration-register_providers`
- `bricks/registered_post_types_args` F: Available since version 1.6, this filter allows you to customise the post type args that are… · `/developer/hooks/filters/filter-bricks-registered_post_types_args`
- `bricks/related_posts/query_vars` F: Since Bricks 1.3.5 you may manipulate the related posts element query vars before the query… · `/developer/hooks/filters/filter-bricks-related_posts-query_vars`
- `bricks/remote_get` F: Filters the arguments passed to wpremoteget() when Bricks performs a remote GET request… · `/developer/hooks/filters/bricks-remote_get`
- `bricks/remote_post` F: Filters the arguments passed to wpremotepost() when Bricks performs a remote POST request… · `/developer/hooks/filters/bricks-remote_post`
- `bricks/render_popup_content/start` A: Runs at the start of the AJAX popup content rendering process (loadpopupcontent endpoint) · `/developer/hooks/actions/bricks-render_popup_content-start`
- `bricks/render_query_page/start` A: Runs at the start of the AJAX query page rendering process (loadquerypage endpoint - used for… · `/developer/hooks/actions/bricks-render_query_page-start`
- `bricks/render_query_result/start` A: Runs at the start of the AJAX query result rendering process (queryresult endpoint - used for… · `/developer/hooks/actions/bricks-render_query_result-start`
- `bricks/resolve_attachment_id` F: Filters an attachment ID before Bricks uses it for frontend output · `/developer/hooks/filters/bricks-resolve_attachment_id`
- `bricks/rtl_languages` F: Filters the list of language codes that Bricks considers right-to-left (RTL) · `/developer/hooks/filters/bricks-rtl_languages`
- `bricks/screen_conditions/scores` F: Bricks selects the template & theme style for a specific page according to the conditions… · `/developer/hooks/filters/filter-bricks-screen_conditions-scores`
- `bricks/search_form/home_url` F: The bricks/searchform/homeurl filter allows developers to customize the action URL of the… · `/developer/hooks/filters/filter-bricks-search_form-home_url`
- `bricks/section_template/run_on_hook` F: Control whether a Section template is injected at an action hook using custom PHP logic, such… · `/developer/hooks/filters/bricks-section_template-run_on_hook`
- `bricks/security_check_before_save/new_elements` F: Filters the array of new elements before they are saved to the database, specifically during… · `/developer/hooks/filters/bricks-security_check_before_save-new_elements`
- `bricks/setup/control_options` F: Bricks offers a WordPress filter to add or remove control options · `/developer/hooks/filters/filter-bricks-setup-control_options`
- `bricks/support_masonry_element` F: Filters the list of element names that support the Masonry layout option · `/developer/hooks/filters/bricks-support_masonry_element`
- `bricks/template_preview/supported_content_types` F: Filters the list of content types available for selection in the "Populate Content" (Template… · `/developer/hooks/filters/bricks-template_preview-supported_content_types`
- `bricks/terms/query_vars` F: Bricks terms query variables can be manipulated before the query runs like so: · `/developer/hooks/filters/filter-bricks-terms-query_vars`
- `bricks/theme_style_name` F: Filters the name of the Theme Style used when generating the CSS file name · `/developer/hooks/filters/bricks-theme_style_name`
- `bricks/theme_styles` F: Filters the array of Theme Styles loaded from the database · `/developer/hooks/filters/bricks-theme_styles`
- `bricks/theme_styles/control_groups` F: Filters the control groups available in the Theme Styles settings panel · `/developer/hooks/filters/bricks-theme_styles-control_groups`
- `bricks/theme_styles/controls` F: Filters the individual controls available within the Theme Styles settings · `/developer/hooks/filters/bricks-theme_styles-controls`
- `bricks/use_duplicate_content` F: Duplicate content is available for all users with the editpost capability · `/developer/hooks/filters/filter-bricks-use_duplicate_content`
- `bricks/users/query_vars` F: Bricks users query variables can be manipulated before the query runs like so: · `/developer/hooks/filters/filter-bricks-users-query_vars`
- `bricks/webhook/timeout` F: Allows you to modify the timeout duration (in seconds) for webhook requests triggered by the… · `/developer/hooks/filters/bricks-webhook-timeout`
- `bricks/woo_setup_wizard/register_presets` F: Filters Woo setup wizard presets · `/developer/hooks/filters/bricks-woo_setup_wizard-register_presets`
- `bricks/wpml/exclude_controls_from_translation` F: Filters Bricks control keys excluded from WPML translation · `/developer/hooks/filters/bricks-wpml-exclude_controls_from_translation`
- `bricks/wpml/translatable_control_types` F: Add Bricks control types, including selected code fields, to WPML translation jobs · `/developer/hooks/filters/bricks-wpml-translatable_control_types`
- `bricks/{object_type}s/query_vars` F: Allows you to modify the query variables for a specific object type query loop · `/developer/hooks/filters/bricks-object_types-query_vars`
- `bricks_body` A: Runs after the document head closes · `/developer/hooks/actions/bricks-body`
- `bricks_execute_filter_index_job` A: Runs before a query filter index job is executed · `/developer/hooks/actions/bricks-execute_filter_index_job`
- `bricks_indexer` A: Triggers the Bricks query filter indexer job runner · `/developer/hooks/actions/bricks-indexer`
- `bricks_meta_tags` A: Runs in the document head before wp_head() · `/developer/hooks/actions/bricks-meta_tags`
- `bricks_sendgrid_double_opt_in_handler` A: Runs before the SendGrid form action adds a new contact · `/developer/hooks/actions/bricks-sendgrid_double_opt_in_handler`
- `builder/settings/{type}/controls_data` F: Register custom controls for the Bricks Page Settings or Template Settings panels in the… · `/developer/hooks/filters/filter-builder-settings-type-controls_data`
- `render_footer` A: Runs at the footer render position · `/developer/hooks/actions/render_footer`
- `render_header` A: Runs at the header render position · `/developer/hooks/actions/render_header`
