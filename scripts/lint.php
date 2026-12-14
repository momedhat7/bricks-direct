<?php
/**
 * Lint Bricks data against the Bricks version installed on this site.
 *
 *   lint.php <post> [area]          a stored page or template (area: content | header | footer; default: by template type)
 *   lint.php file <path.json>       clipboard JSON ({"content":[…]}), an element list, or a bx spec export
 *   lint.php all                    every post with Bricks data (summary per post)
 *
 * Errors (exit 1): broken tree, unknown element type, missing global class or component, %root% or unbalanced CSS
 * stored in custom CSS, executable Code element without a signature.
 * Warnings: setting keys that no control of that element defines (typos are silently ignored by Bricks),
 * values of the wrong shape for their control, select values outside the options, missing media,
 * fake links, more than one h1, skipped heading levels, images without alt text, CSS/JS kept in Code elements,
 * custom tags Bricks will not render, {echo:} functions not on the allow-list, deprecated elements,
 * a Toggle without a selector next to an Offcanvas, more than one "Is main query" loop.
 * Clipboard JSON: classes listed in its globalClasses count as present.
 * Also errors: signed code (Code, SVG code, query editor) whose signature is missing or invalid on THIS site
 * (salts differ after a migration or push), malformed custom selectors (2.0+).
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( ! $a ) { bx_die( 'usage: lint.php <post> [area] | lint.php file <path.json> | lint.php all' ); }
bx_user();   /* some controls (e.g. Code > Execute code) only exist for users allowed to use them */
if ( empty( \Bricks\Elements::$elements ) ) { \Bricks\Elements::load_elements(); }

/* settings Bricks stores that are not element controls */
const BX_LINT_INTERNAL = [ '_cssGlobalClasses', '_hidden', 'signature', 'isStaticArea', 'user_id', 'time', 'tag', 'customTag', '_conditions', '_interactions', 'hasLoop', 'query', '_cssId', '_cssClasses', '_attributes', 'useDynamicData', 'label', 'parentComponent', 'cid', 'properties', 'variant', 'executeCode', '_hideElementFrontend', '_hideElementBuilder' ];

function bx_lint_controls( $name ) {
	static $cache = [];
	if ( isset( $cache[ $name ] ) ) { return $cache[ $name ]; }
	$cls = \Bricks\Elements::$elements[ $name ]['class'] ?? null;
	if ( ! $cls || ! class_exists( $cls ) ) { return $cache[ $name ] = null; }
	$el = new $cls(); $el->load();
	return $cache[ $name ] = $el->controls;
}
function bx_lint_shape( $type, $v ) {
	$arr = [ 'color', 'typography', 'spacing', 'border', 'box-shadow', 'background', 'link', 'image', 'icon', 'repeater', 'dimensions', 'gradient', 'text-shadow', 'filters', 'transform', 'image-gallery', 'svg' ];
	if ( in_array( $type, $arr, true ) && ! is_array( $v ) ) { return "a $type control needs an array/object, got " . gettype( $v ); }
	if ( $type === 'repeater' && is_array( $v ) && $v && array_values( $v ) !== $v ) { return 'a repeater needs a list of rows'; }
	if ( in_array( $type, [ 'text', 'textarea', 'code', 'editor' ], true ) && is_array( $v ) ) { return "a $type control needs text, got an array"; }
	if ( $type === 'color' && is_array( $v ) && ! array_intersect( array_keys( $v ), [ 'hex', 'rgb', 'hsl', 'raw', 'id', 'name', 'light', 'dark' ] ) ) { return 'a colour needs hex, rgb, hsl, raw or a palette id'; }
	if ( $type === 'link' && is_array( $v ) ) {
		$t = (string) ( $v['type'] ?? '' );
		if ( $t === '' ) { return 'a link needs a type (external, internal, meta, media, taxonomy, lightboxImage, lightboxVideo)'; }
		if ( ! in_array( $t, [ 'external', 'internal', 'meta', 'media', 'taxonomy', 'lightboxImage', 'lightboxVideo' ], true ) ) { return "link type \"$t\" is not one Bricks renders, so the link has no href (a dynamic URL is type meta + useDynamicData: '{post_url}')"; }
		if ( $t === 'meta' && empty( $v['useDynamicData'] ) ) { return 'a meta (dynamic) link needs useDynamicData, e.g. {post_url}'; }
		if ( $t === 'external' && ! isset( $v['url'] ) ) { return 'an external link needs a url'; }
		if ( $t === 'internal' && empty( $v['postId'] ) ) { return 'an internal link needs a postId'; }
	}
	return null;
}

/** Lint one element list. Returns [ errors[], warnings[] ]. */
function bx_lint( array $els, $context = '' ) {
	$E = []; $W = [];
	foreach ( bx_check( array_values( $els ) ) as $p ) {
		if ( bx_is_orphan_problem( $p ) ) { $W[] = "orphan: $p (dead data; the cleanup-orphaned-elements ability removes it)"; } else { $E[] = "tree: $p"; }
	}
	$classes = array_column( array_merge( (array) get_option( 'bricks_global_classes', [] ), (array) ( $GLOBALS['bx_lint_extra_classes'] ?? [] ) ), 'name', 'id' );
	$components = array_column( (array) get_option( 'bricks_components', [] ), null, 'id' );
	$h1 = 0; $levels = []; $mains = [];
	/* a Toggle without a selector is ambiguous only with 2+ Offcanvas, or an Offcanvas plus a Nav (Nestable) mobile menu (Academy) */
	$count = fn( $n ) => count( array_filter( $els, fn( $x ) => is_array( $x ) && ( $x['name'] ?? '' ) === $n ) );
	$offcanvas = $count( 'offcanvas' ) >= 2 || ( $count( 'offcanvas' ) >= 1 && $count( 'nav-nested' ) >= 1 );
	foreach ( $els as $e ) {
		if ( ! is_array( $e ) || empty( $e['id'] ) ) { continue; }
		$id = $e['id']; $name = $e['name'] ?? ''; $s = is_array( $e['settings'] ?? null ) ? $e['settings'] : [];
		$who = "$name $id" . ( ! empty( $s['_cssId'] ) ? ' #' . $s['_cssId'] : '' );
		if ( ! empty( $e['cid'] ) ) {
			if ( ! isset( $components[ $e['cid'] ] ) ) { $E[] = "$who: component {$e['cid']} does not exist (the instance renders nothing)"; }
			continue;
		}
		$controls = bx_lint_controls( $name );
		if ( $controls === null ) {
			$why = strpos( $name, 'filter-' ) === 0 ? '; filter elements need Bricks > Settings > Query filters' : ( preg_match( '/^(woocommerce|product)-/', $name ) ? '; WooCommerce elements need WooCommerce active (v2 ones also need advanced modular elements)' : '' );
			$E[] = "$who: element type \"$name\" is not registered here (renders nothing$why)"; continue;
		}
		foreach ( $s as $key => $v ) {
			$base = explode( ':', (string) $key )[0];
			if ( in_array( $base, BX_LINT_INTERNAL, true ) ) { continue; }
			if ( ! isset( $controls[ $base ] ) ) { $W[] = "$who: \"$key\" is not a setting of $name (typo? Bricks ignores it)"; continue; }
			$c = $controls[ $base ];
			if ( $msg = bx_lint_shape( $c['type'] ?? '', $v ) ) { $W[] = "$who: $key: $msg"; }
			if ( ( $c['type'] ?? '' ) === 'select' && is_scalar( $v ) && ! empty( $c['options'] ) && is_array( $c['options'] ) && empty( $c['multiple'] ) && ! isset( $c['options'][ $v ] ) && $v !== '' ) {
				$W[] = "$who: $key = " . bx_short( $v ) . ' is not one of its options (' . mb_strimwidth( implode( '|', array_keys( $c['options'] ) ), 0, 60, '…' ) . ')';
			}
		}
		foreach ( (array) ( $s['_cssGlobalClasses'] ?? [] ) as $cid ) { if ( ! isset( $classes[ $cid ] ) ) { $E[] = "$who: global class $cid does not exist"; } }
		foreach ( $s as $key => $v ) {
			if ( strpos( (string) $key, '_cssCustom' ) !== 0 || ! is_string( $v ) ) { continue; }
			if ( strpos( $v, '%root%' ) !== false || strpos( $v, '%selector%' ) !== false ) { $E[] = "$who: $key stores a builder token (%root%/%selector%); the frontend prints it literally. Use #brxe-$id" . ( ! empty( $s['_cssId'] ) ? " or #{$s['_cssId']}" : '' ); }
			foreach ( bx_css_problems( $v ) as $p ) { if ( strpos( $p, '%root%' ) === false ) { $E[] = "$who: $key: $p"; } }
		}
		if ( $name === 'code' ) {
			if ( ! empty( $s['executeCode'] ) && ! empty( $s['code'] ) && empty( $s['signature'] ) ) { $E[] = "$who: executable code without a signature (shows an error until signed in the builder)"; }
			if ( ! empty( $s['cssCode'] ) || ! empty( $s['javascriptCode'] ) ) { $W[] = "$who: CSS/JS kept in a Code element. The Academy recommends Page Settings > Custom Code for page or template code (best-practices.md §1)"; }
			foreach ( bx_css_problems( (string) ( $s['cssCode'] ?? '' ) ) as $p ) { $E[] = "$who: cssCode: $p"; }
		}
		if ( ( $s['tag'] ?? '' ) === 'custom' && strtolower( (string) ( $s['customTag'] ?? '' ) ) === 'a' ) { $W[] = "$who: a fake link (custom tag a). Use the native link setting"; }
		foreach ( (array) ( $s['_attributes'] ?? [] ) as $at ) { if ( strtolower( (string) ( $at['name'] ?? '' ) ) === 'href' ) { $W[] = "$who: href set as a custom attribute. Use the native link setting"; } }
		if ( isset( $s['image']['id'] ) && is_numeric( $s['image']['id'] ) && ! get_post( (int) $s['image']['id'] ) ) { $W[] = "$who: image attachment {$s['image']['id']} does not exist"; }
		if ( $name === 'image' && ! empty( $s['image'] ) && empty( $s['image']['useDynamicData'] ) && trim( (string) ( $s['altText'] ?? '' ) ) === '' && ( empty( $s['image']['id'] ) || trim( (string) get_post_meta( (int) $s['image']['id'], '_wp_attachment_image_alt', true ) ) === '' ) && empty( $s['_hideAlt'] ) ) { $W[] = "$who: image without alt text (set altText, or alt in the media library; empty alt only for decoration)"; }
		if ( in_array( $name, [ 'heading', 'custom-title', 'post-title' ], true ) || preg_match( '/^h[1-6]$/', (string) ( $s['tag'] ?? '' ) ) ) {
			$t = $s['tag'] ?? ( $name === 'heading' ? 'h3' : '' );
			if ( preg_match( '/^h([1-6])$/', (string) $t, $m ) ) { $levels[] = (int) $m[1]; if ( $m[1] === '1' ) { $h1++; } }
		}
		/* custom selectors (Bricks 2.0+): [ { id, selector, settings } ] next to settings */
		if ( array_key_exists( 'selectors', $e ) ) {
			if ( ! is_array( $e['selectors'] ) ) { $E[] = "$who: selectors must be a list"; }
			foreach ( (array) $e['selectors'] as $i => $sel ) {
				if ( ! is_array( $sel ) || empty( $sel['id'] ) || ! is_string( $sel['selector'] ?? null ) || trim( $sel['selector'] ) === '' || ! is_array( $sel['settings'] ?? null ) ) { $E[] = "$who: custom selector #$i needs id, selector and settings"; continue; }
				foreach ( $sel['settings'] as $key => $v ) {
					$base = explode( ':', (string) $key )[0];
					if ( ! in_array( $base, BX_LINT_INTERNAL, true ) && ! isset( $controls[ $base ] ) ) { $W[] = "$who: selector \"{$sel['selector']}\": \"$key\" is not a setting of $name"; }
					if ( strpos( (string) $key, '_cssCustom' ) === 0 && is_string( $v ) && ( strpos( $v, '%root%' ) !== false || strpos( $v, '%selector%' ) !== false ) ) { $E[] = "$who: selector \"{$sel['selector']}\": $key stores a builder token (%root%/%selector%)"; }
				}
			}
		}
		/* custom HTML tags must be on Bricks' allow-list (wp_kses post tags + bricks/allowed_html_tags); otherwise the default tag is rendered silently */
		$ct = strtolower( trim( (string) ( $s['customTag'] ?? '' ) ) );
		if ( ( $s['tag'] ?? '' ) === 'custom' && $ct !== '' && $ct !== 'a' && method_exists( '\Bricks\Helpers', 'get_allowed_html_tags' ) && ! in_array( $ct, \Bricks\Helpers::get_allowed_html_tags(), true ) ) {
			$W[] = "$who: custom tag <$ct> is not allowed here, so Bricks renders its default tag instead. Allow it with the bricks/allowed_html_tags filter, or use a native element";
		}
		/* signed code: Code (execute), SVG (source: code), Query editor. A signature made on another site (other salts) or before an edit is invalid here */
		$signed = [];
		if ( $name === 'code' && ! empty( $s['executeCode'] ) && ! empty( $s['code'] ) ) { $signed['code'] = [ $s['code'], $s['signature'] ?? '' ]; }
		if ( $name === 'svg' && ( $s['source'] ?? '' ) === 'code' && ! empty( $s['code'] ) ) { $signed['SVG code'] = [ $s['code'], $s['signature'] ?? '' ]; }
		if ( ! empty( $s['query']['useQueryEditor'] ) && ! empty( $s['query']['queryEditor'] ) ) { $signed['query editor'] = [ $s['query']['queryEditor'], $s['query']['signature'] ?? '' ]; }
		foreach ( $signed as $what => [ $code, $sig ] ) {
			if ( $sig === '' ) { if ( $what !== 'code' ) { $E[] = "$who: $what without a signature (does not run until signed in the builder)"; } continue; }
			if ( method_exists( '\Bricks\Helpers', 'verify_code_signature' ) && ! \Bricks\Helpers::verify_code_signature( $sig, $code ) ) {
				$E[] = "$who: $what has an INVALID signature (edited after signing, or signed on a site with other WordPress salts, e.g. before a migration or push). It does not run: review it, then sign it in the builder or via Bricks > Settings > Custom code";
			}
		}
		/* {echo:fn} runs only for functions on the bricks/code/echo_function_names allow-list */
		if ( preg_match_all( '/\{echo:([A-Za-z_\\\\][A-Za-z0-9_\\\\:]*)/', bx_json( $s ), $m ) ) {
			foreach ( array_unique( $m[1] ) as $fn ) {
				$wl = apply_filters( 'bricks/code/echo_function_names', $fn ); $ok = false;
				if ( is_bool( $wl ) ) { $ok = $wl; }
				elseif ( is_array( $wl ) ) { foreach ( $wl as $item ) { if ( $item === $fn || ( is_string( $item ) && strpos( $item, '@' ) === 0 && @preg_match( '/' . substr( $item, 1 ) . '/', $fn ) ) ) { $ok = true; break; } } }
				elseif ( is_string( $wl ) ) { $ok = $wl === $fn && has_filter( 'bricks/code/echo_function_names' ); }
				if ( ! $ok ) { $W[] = "$who: {echo:$fn} prints nothing until $fn is allowed through the bricks/code/echo_function_names filter"; }
			}
		}
		if ( $name === 'html' ) { $W[] = "$who: the HTML element is deprecated. Use native elements, or a Code element for markup that must stay raw"; }
		if ( ! empty( $e['global'] ) || ! empty( $s['global'] ) ) { $W[] = "$who: a legacy global element (deprecated since Bricks 2.0). Convert it under Bricks > Settings > General > Convert, or make a component"; }
		/* Academy pitfalls */
		if ( $name === 'toggle' && trim( (string) ( $s['toggleSelector'] ?? '' ) ) === '' && $offcanvas && ! array_filter( bx_ancestors( $els, $id ), fn( $x ) => in_array( bx_el( $els, $x )['name'] ?? '', [ 'nav-nested', 'offcanvas' ], true ) ) ) {
			$W[] = "$who: a Toggle without a CSS selector opens the FIRST Offcanvas on the page, and this page has more than one thing to toggle. Set its CSS selector to the Offcanvas it should open";
		}
		if ( ! empty( $s['hasLoop'] ) && ! empty( $s['query']['is_archive_main_query'] ) ) { $mains[] = $who; }
	}
	if ( count( $mains ) > 1 ) { $W[] = 'page: ' . count( $mains ) . ' query loops are marked "Is main query" (' . implode( ', ', $mains ) . '). Only the first one becomes the archive main query'; }
	if ( $context === 'content' && $h1 > 1 ) { $W[] = "page: $h1 h1 headings (use one)"; }
	for ( $i = 1; $i < count( $levels ); $i++ ) { if ( $levels[ $i ] > $levels[ $i - 1 ] + 1 ) { $W[] = "page: heading level jumps from h{$levels[ $i - 1 ]} to h{$levels[ $i ]} (in flat-array order)"; break; } }
	return [ $E, $W ];
}
function bx_lint_print( $label, $E, $W, $verbose = true ) {
	bx_log( "$label: " . count( $E ) . ' error' . ( count( $E ) === 1 ? '' : 's' ) . ', ' . count( $W ) . ' warning' . ( count( $W ) === 1 ? '' : 's' ) );
	if ( ! $verbose ) { return; }
	foreach ( array_slice( $E, 0, 80 ) as $x ) { bx_log( "  ERROR $x" ); }
	foreach ( array_slice( $W, 0, 80 ) as $x ) { bx_log( "  warn  $x" ); }
	if ( count( $E ) + count( $W ) > 160 ) { bx_log( '  …' ); }
}

if ( defined( 'BX_LINT_LIBRARY' ) ) { return; }   /* included as a library: functions only */
$errors = 0;
if ( $a[0] === 'file' ) {
	$f = $a[1] ?? ''; if ( ! is_file( $f ) ) { bx_die( "no file $f" ); }
	$j = json_decode( file_get_contents( $f ), true );
	if ( ! is_array( $j ) ) { bx_die( "$f is not JSON" ); }
	$els = isset( $j['content'] ) ? $j['content'] : $j;
	$GLOBALS['bx_lint_extra_classes'] = (array) ( $j['globalClasses'] ?? [] );   /* the builder's clipboard carries the classes it uses */
	if ( isset( $j['source'] ) && $j['source'] !== 'bricksCopiedElements' ) { bx_warn( "source is \"{$j['source']}\"; the builder pastes only \"bricksCopiedElements\"" ); }
	[ $E, $W ] = bx_lint( $els, 'content' );
	bx_lint_print( $f, $E, $W ); $errors = count( $E );
} elseif ( $a[0] === 'all' ) {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2') AND p.post_type <> 'revision' AND p.post_status <> 'trash' ORDER BY m.post_id" );
	foreach ( $rows as $r ) {
		$area = bx_area( $r->meta_key );
		[ $E, $W ] = bx_lint( bx_get( (int) $r->post_id, $area ), $area );
		bx_lint_print( "{$r->post_id} \"" . get_the_title( $r->post_id ) . "\" $area", $E, $W, false );
		$errors += count( $E );
	}
} else {
	$post = (int) $a[0];
	$type = get_post_meta( $post, '_bricks_template_type', true );
	$area = $a[1] ?? ( in_array( $type, [ 'header', 'footer' ], true ) ? $type : 'content' );
	[ $E, $W ] = bx_lint( bx_get( $post, $area ), $area );
	$ps = get_post_meta( $post, '_bricks_page_settings', true );
	if ( is_array( $ps ) ) { foreach ( [ 'customCss' ] as $k ) { if ( ! empty( $ps[ $k ] ) ) { foreach ( bx_css_problems( $ps[ $k ] ) as $p ) { $E[] = "page settings $k: $p"; } } } }
	/* native controls first: page CSS, or a CSS-only Code element, that styles this page's elements by class or id */
	$els_l = bx_get( $post, $area ); $roots = [];
	foreach ( (array) $els_l as $e ) {
		foreach ( preg_split( '/\s+/', trim( (string) ( $e['settings']['_cssClasses'] ?? '' ) ) ) as $c ) { if ( $c !== '' ) { $roots[ ".$c" ] = true; } }
		foreach ( (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ) as $gid ) { if ( isset( bx_class_names()[ $gid ] ) ) { $roots[ '.' . bx_class_names()[ $gid ] ] = true; } }
		if ( ! empty( $e['settings']['_cssId'] ) ) { $roots[ '#' . $e['settings']['_cssId'] ] = true; }
		$roots[ '#brxe-' . $e['id'] ] = true;
	}
	$styled = function ( $css ) use ( $roots ) {
		$hit = [];
		preg_match_all( '/([^{}]+)\{/', preg_replace( '#/\*.*?\*/#s', '', (string) $css ), $m );
		foreach ( $m[1] as $sel ) { if ( ltrim( $sel )[0] === '@' ) { continue; } foreach ( explode( ',', $sel ) as $one ) { if ( preg_match( '/^\s*(?:(?:#brx-(?:content|header|footer)|main|body|html)\s+)?([.#][A-Za-z0-9_-]+)/', $one, $r ) && isset( $roots[ $r[1] ] ) ) { $hit[ $r[1] ] = true; } } }
		return count( $hit );
	};
	if ( is_array( $ps ) && ! empty( $ps['customCss'] ) && ( $n = $styled( $ps['customCss'] ) ) ) { $W[] = "page CSS styles $n classes/ids of this page's elements: native controls first (bricks native $post shows what moves; nothing is written without apply)"; }
	foreach ( (array) $els_l as $e ) {
		if ( ( $e['name'] ?? '' ) !== 'code' || trim( (string) ( $e['settings']['cssCode'] ?? '' ) ) === '' || trim( (string) ( $e['settings']['code'] ?? '' ) ) !== '' || trim( (string) ( $e['settings']['javascriptCode'] ?? '' ) ) !== '' ) { continue; }
		$W[] = "code {$e['id']}: a Code element holding only CSS: " . ( $styled( $e['settings']['cssCode'] ) ? "native controls first (bricks native $post from={$e['id']})" : 'CSS for one page belongs in Settings > Page settings > Custom code' );
	}
	bx_lint_print( "post $post $area", $E, $W ); $errors = count( $E );
}
if ( $errors ) { if ( class_exists( 'WP_CLI' ) ) { WP_CLI::halt( 1 ); } exit( 1 ); }
