<?php
/**
 * Custom CSS -> native Bricks controls, with Bricks' own HTML/CSS-to-Bricks parser and control mapper
 * (includes/html-to-bricks, Bricks 2.4+), so every setting has the shape Bricks itself writes.
 *
 *   native.php <post> [apply] [from=<code element id>] [area=content|header|footer] [host=<class>:<element id>]...
 *   native.php class:<name> [apply] [as=<element name>]
 *
 * Without "apply" it only reports; read the report before applying. Then lint, verify, and prove the look did not
 * change with parity.js (record before, compare after).
 *
 * Post mode converts the page CSS (Settings > Page settings > Custom code > CSS), or with from=<id> the CSS of a
 * CSS-only Code element:
 *   - a selector belongs to the element its root (first class or id) is on;
 *   - a root on one element -> that element's native settings (class rules first, "ROOT .item" rules next, id rules
 *     last, in source order, as the cascade had them); a class on several elements -> a global class with native
 *     settings, linked to them;
 *   - "#section .item" / ".block .item" -> native settings on each matching element inside that one element;
 *   - classes found only in text (spans) -> the custom CSS of the element holding them, or of the global class all
 *     holders share; markup a script creates -> host=<class>:<element id or css id>;
 *   - what Bricks has no control for (pseudo-elements, sibling and state selectors on other elements, list-style,
 *     counters, fractional rotation, media queries matching no breakpoint) -> the element's or class's own custom
 *     CSS, written with the element's real selector: %root% is a builder placeholder that only the builder and the
 *     ability save pipeline turn into a selector, so a direct write would print it as is.
 * A leading Bricks wrapper that only scopes a rule (#brx-content, #brx-header, #brx-footer, main, body) is looked
 * past; rules on the wrapper itself (e.g. CSS variables) stay in the source.
 * Fixes on top of Bricks' mapper: rules in a media query that matches no breakpoint (or the base width) never reach
 * it (it would merge them into the base values); font stacks become font-family + fallback; margin/padding
 * shorthands, text-wrap, object-fit, whole-degree rotate() and background images from the media library are mapped;
 * element keys are checked against the element's control list. A native value the element already has is kept (it
 * won over the CSS before) and reported.
 *
 * Class mode moves a global class's own custom CSS (incl. per-breakpoint custom CSS) into its native settings;
 * as=<element> picks the element schema used for mapping (default div; e.g. as=button for button classes).
 */
require_once __DIR__ . '/bx.php';
if ( ! defined( 'BRICKS_PATH' ) || ! is_dir( BRICKS_PATH . 'includes/html-to-bricks' ) ) { bx_die( 'needs Bricks 2.4 or later (includes/html-to-bricks)' ); }
foreach ( glob( BRICKS_PATH . 'includes/html-to-bricks/*.php' ) as $f ) { require_once $f; }
foreach ( glob( BRICKS_PATH . 'includes/html-to-bricks/css-to-controls/*.php' ) as $f ) { require_once $f; }
if ( empty( \Bricks\Elements::$elements ) ) { \Bricks\Elements::load_elements(); }
use Bricks\Html_To_Bricks_Css_Parser as BxNP;
use Bricks\Html_To_Bricks_Css_Control_Mapper as BxNM;

$a = bx_args( $args ?? [] );
$apply = in_array( 'apply', $a, true );
$opt = [ 'host' => [] ];
foreach ( $a as $x ) {
	if ( preg_match( '/^(from|as)=(.+)$/', $x, $m ) ) { $opt[ $m[1] ] = $m[2]; }
	elseif ( preg_match( '/^host=([A-Za-z0-9_-]+):([A-Za-z0-9_-]+)$/', $x, $m ) ) { $opt['host'][ $m[1] ] = $m[2]; }
}
$target = (string) ( $a[0] ?? '' );
if ( $target === '' ) { bx_die( 'usage: native.php <post> [apply] [from=<code element id>] [area=…] [host=<class>:<element>]… | class:<name> [apply] [as=<element>]' ); }
bx_user();

$bps = \Bricks\Breakpoints::get_breakpoints();
$base_key = 'desktop'; $bp_width = [];
foreach ( $bps as $b ) { if ( ! empty( $b['base'] ) ) { $base_key = $b['key']; } else { $bp_width[ $b['key'] ] = (int) $b['width']; } }
$known_bp = array_keys( $bp_width );

/* ---------- shared helpers ---------- */
$flatten = function ( $css, $bp_hint = '' ) use ( $bp_width ) {   /* CSS -> targets in source order (+ raw at-rules kept as is) */
	$targets = []; $raw = [];
	$walk = function ( $rules ) use ( &$walk, &$targets, &$raw, $bp_hint, $bp_width ) {
		foreach ( $rules as $r ) {
			if ( ! empty( $r['isAtRule'] ) ) {
				if ( ( $r['atRuleName'] ?? '' ) === 'media' && ! empty( $r['nestedRules'] ) ) { $walk( $r['nestedRules'] ); } else { $raw[] = $r['raw'] ?? ''; }
				continue;
			}
			foreach ( $r['selectors'] as $sel ) {
				$orig = BxNM::normalize_selector( $sel );
				/* a leading Bricks wrapper only scopes the rule (e.g. "#brx-content .card"): look past it to the element */
				$norm = preg_replace( '/^(?:#brx-(?:content|header|footer)|main|body|html)\s+(?=[.#])/', '', $orig );
				$sp = BxNM::strip_trailing_pseudo( $norm );
				$t = [ 'order' => count( $targets ), 'selector' => $sel, 'orig' => $orig, 'norm' => $norm, 'selectorBase' => $sp['base'], 'pseudo' => $sp['pseudo'],
					'declarations' => $r['declarations'], 'atRules' => $r['atRules'] ?? [], 'breakpoint' => $r['breakpoint'] ?? '', 'mediaQuery' => $r['mediaQuery'] ?? '' ];
				if ( $bp_hint && empty( $t['atRules'] ) ) {   /* per-breakpoint custom CSS of a class: Bricks wraps it in that breakpoint */
					$t['breakpoint'] = $bp_hint; $t['mediaQuery'] = "(max-width: {$bp_width[ $bp_hint ]}px)"; $t['atRules'] = [ [ 'name' => 'media', 'params' => $t['mediaQuery'] ] ];
				}
				$targets[] = $t;
			}
		}
	};
	$walk( BxNP::parse_css( $css ) );
	return [ $targets, $raw ];
};
$unknown_media = fn( $t ) => ! empty( $t['atRules'] ) && ( count( $t['atRules'] ) > 1 || ! in_array( $t['breakpoint'], $known_bp, true ) );
$css_of = function ( array $ts, $root, $replace, $raise = false ) {   /* targets -> CSS, root token replaced; $raise: "body " in media */
	$out = [];
	foreach ( $ts as $t ) {
		$sel = $root === '' ? ( $t['orig'] ?? $t['norm'] ) : preg_replace( '/^' . preg_quote( $root, '/' ) . '(?![A-Za-z0-9_-])/', $replace, $t['norm'] );
		if ( $raise && $t['atRules'] && strpos( $sel, $replace ) === 0 ) { $sel = 'body ' . $sel; }   /* Bricks prints element custom CSS before its breakpoint blocks */
		$body = "$sel {\n" . implode( '', array_map( fn( $k, $v ) => "  $k: $v;\n", array_keys( $t['declarations'] ), $t['declarations'] ) ) . '}';
		foreach ( array_reverse( $t['atRules'] ) as $at ) { $body = "@{$at['name']} {$at['params']} {\n" . preg_replace( '/^/m', '  ', $body ) . "\n}"; }
		$out[] = $body;
	}
	return implode( "\n", $out );
};
$is_obj = fn( $k ) => (bool) preg_match( '/^_(padding|margin|typography|border|background|transform)/', $k );
$merge = function ( array $a, array $b ) use ( $is_obj ) {   /* later wins; spacing/border/typography objects merge per property */
	foreach ( $b as $k => $v ) {
		if ( is_array( $v ) && isset( $a[ $k ] ) && is_array( $a[ $k ] ) && $is_obj( $k ) ) {
			foreach ( $v as $kk => $vv ) { $a[ $k ][ $kk ] = ( is_array( $vv ) && isset( $a[ $k ][ $kk ] ) && is_array( $a[ $k ][ $kk ] ) && in_array( $kk, [ 'width', 'radius' ], true ) ) ? array_replace( $a[ $k ][ $kk ], $vv ) : $vv; }
		} else { $a[ $k ] = $v; }
	}
	return $a;
};
$fix = function ( array $settings, array $unmapped ) use ( $merge, $base_key ) {   /* -> [ settings, still unmapped targets ] */
	foreach ( $settings as $k => $v ) {
		if ( strpos( $k, '_typography' ) === 0 && is_array( $v ) && ! empty( $v['font-family'] ) && strpos( $v['font-family'], ',' ) !== false ) {
			$parts = array_map( 'trim', explode( ',', $v['font-family'] ) );
			$settings[ $k ]['font-family'] = trim( array_shift( $parts ), "\"' " );
			$settings[ $k ]['fallback'] = implode( ', ', $parts );
		}
	}
	$left = [];
	foreach ( $unmapped as $t ) {
		if ( $t['pseudo'] !== '' || $t['selectorBase'] !== $t['root'] ) { $left[] = $t; continue; }
		$bp = ( $t['breakpoint'] && $t['breakpoint'] !== $base_key ) ? ':' . $t['breakpoint'] : '';
		$rest = [];
		foreach ( $t['declarations'] as $prop => $val ) {
			if ( in_array( $prop, [ 'margin', 'padding' ], true ) ) {
				$s = array_intersect_key( (array) BxNP::parse_spacing_shorthand( $val ), array_flip( [ 'top', 'right', 'bottom', 'left' ] ) );
				$settings = $merge( $settings, [ "_$prop$bp" => array_map( fn( $x ) => ( $x === 0 ) ? '0' : $x, $s ) ] );
			} elseif ( preg_match( '/^(margin|padding)-(top|right|bottom|left)$/', $prop, $mm ) ) {
				$settings = $merge( $settings, [ "_{$mm[1]}$bp" => [ $mm[2] => $val ] ] );
			} elseif ( $prop === 'object-fit' ) {
				$settings = $merge( $settings, [ "_objectFit$bp" => $val ] );
			} elseif ( $prop === 'text-wrap' ) {
				$settings = $merge( $settings, [ "_typography$bp" => [ 'text-wrap' => $val ] ] );
			} elseif ( $prop === 'background-image' && preg_match( '#^url\(\s*["\']?([^"\')]+/wp-content/uploads/[^"\')]+)["\']?\s*\)$#', $val, $u ) && ( $att = attachment_url_to_postid( $u[1] ) ) ) {
				$settings = $merge( $settings, [ "_background$bp" => [ 'image' => [ 'id' => $att, 'filename' => basename( $u[1] ), 'size' => 'full', 'full' => $u[1], 'url' => $u[1] ] ] ] );
			} elseif ( $prop === 'transform' && ( $val === 'none' || preg_match( '/^rotate\((-?\d+)deg\)$/', $val, $rm ) ) ) {
				/* whole degrees only: Bricks' transform control writes intval(); "none" becomes rotateZ(0deg), the same matrix */
				$settings = $merge( $settings, [ "_transform$bp" => [ 'rotateZ' => $val === 'none' ? '0deg' : $rm[1] . 'deg' ] ] );
			} else { $rest[ $prop ] = $val; }
		}
		if ( $rest ) { $t['declarations'] = $rest; $left[] = $t; }
	}
	return [ $settings, $left ];
};
$controls_of = function ( $name ) { static $c = []; if ( ! isset( $c[ $name ] ) ) { $cls = \Bricks\Elements::$elements[ $name ]['class'] ?? null; if ( ! $cls ) { bx_die( "no element type $name" ); } $el = new $cls(); $el->load(); $c[ $name ] = $el->controls; } return $c[ $name ]; };
$invalid_to_css = function ( $name, array $settings ) use ( $controls_of, $bp_width ) {   /* keys the element has no control for -> CSS */
	$ok = $controls_of( $name ); $ref = $controls_of( 'div' ); $css = [];
	foreach ( $settings as $k => $v ) {
		$parts = explode( ':', $k ); $base = $parts[0]; $bp = $parts[1] ?? '';
		if ( isset( $ok[ $base ] ) ) { continue; }
		$prop = $ref[ $base ]['css'][0]['property'] ?? '';
		if ( ! $prop || ! is_scalar( $v ) ) { bx_die( "$name has no control $base and it cannot be written back as CSS; convert by hand" ); }
		$rule = "%ROOTSEL% {\n  $prop: $v;\n}";
		if ( $bp && isset( $bp_width[ $bp ] ) ) { $rule = "@media (max-width: {$bp_width[ $bp ]}px) {\n  body " . substr( preg_replace( '/^/m', '  ', $rule ), 2 ) . "\n}"; }
		$css[] = $rule; unset( $settings[ $k ] );
	}
	return [ $settings, implode( "\n", $css ) ];
};
$map = function ( $element_name, $root, array $targets ) use ( $fix ) {   /* -> [ settings, custom targets ] */
	$res = $targets ? BxNM::map_targets_with_schema( $element_name, $root, $targets ) : [ 'settings' => [], 'unmappedTargets' => [] ];
	$um = array_map( function ( $u ) use ( $root ) {
		$u['root'] = $root; $u['pseudo'] = $u['pseudo'] ?? ''; $u['selectorBase'] = $u['selectorBase'] ?? $root;
		$u['norm'] = $u['norm'] ?? BxNM::normalize_selector( $u['selector'] ?? $root ); $u['atRules'] = $u['atRules'] ?? []; $u['breakpoint'] = $u['breakpoint'] ?? ''; $u['order'] = $u['order'] ?? 0;
		return $u;
	}, $res['unmappedTargets'] ?? [] );
	return $fix( $res['settings'] ?? [], $um );
};
/* add native settings without overriding what the element or class already sets natively (that value won before) */
$keep_existing = function ( array $s, array $add, $who ) use ( $is_obj ) {
	$kept = [];
	foreach ( $add as $k => $v ) {
		if ( ! array_key_exists( $k, $s ) ) { $s[ $k ] = $v; continue; }
		if ( is_array( $v ) && is_array( $s[ $k ] ) && $is_obj( $k ) ) {
			foreach ( $v as $kk => $vv ) { if ( array_key_exists( $kk, $s[ $k ] ) ) { $kept[] = "$k.$kk"; } else { $s[ $k ][ $kk ] = $vv; } }
		} elseif ( $s[ $k ] !== $v ) { $kept[] = $k; }
	}
	if ( $kept ) { bx_warn( "$who already sets " . implode( ', ', $kept ) . ' natively; kept (it won over the CSS before). Check with parity.js' ); }
	return $s;
};

/* ======================= class mode ======================= */
if ( strpos( $target, 'class:' ) === 0 ) {
	$name = substr( $target, 6 ); $as = $opt['as'] ?? 'div'; $controls_of( $as );
	$classes = get_option( 'bricks_global_classes', [] );
	$i = array_search( $name, array_column( $classes, 'name' ), true );
	if ( $i === false ) { bx_die( "no global class $name" ); }
	$c = $classes[ $i ]; $root = '.' . $name; $mappable = []; $custom = []; $raw = [];
	foreach ( $c['settings'] ?? [] as $k => $v ) {
		if ( strpos( $k, '_cssCustom' ) !== 0 || ! is_string( $v ) || trim( $v ) === '' ) { continue; }
		$bp = explode( ':', $k )[1] ?? '';
		if ( $bp && ! isset( $bp_width[ $bp ] ) ) { continue; }
		[ $ts, $r ] = $flatten( str_replace( '%root%', $root, $v ), $bp ); $raw = array_merge( $raw, $r );
		foreach ( $ts as $t ) { $t['root'] = $root; ( $t['selectorBase'] === $root && ! $unknown_media( $t ) ) ? $mappable[] = $t : $custom[] = $t; }
		unset( $c['settings'][ $k ] );
	}
	if ( ! $mappable && ! $custom ) { echo "class $name has no custom CSS\n"; return; }
	[ $settings, $left ] = $map( $as, $root, $mappable );
	$custom = array_merge( $left, $custom );
	$c['settings'] = $keep_existing( $c['settings'], $settings, "class $name" );
	$rest = trim( implode( "\n", array_merge( $raw, [ $css_of( $custom, $root, $root ) ] ) ) );
	if ( $rest !== '' ) { $c['settings']['_cssCustom'] = $rest; }
	echo "class $name: native ", implode( ',', array_keys( $settings ) ), "\n  custom CSS left:\n", preg_replace( '/^/m', '    ', $rest ?: '(none)' ), "\n";
	if ( ! $apply ) { echo "REPORT ONLY (add 'apply' to write)\n"; return; }
	$classes[ $i ] = $c;
	bx_save_classes( $classes );
	return;
}

/* ======================= post mode ======================= */
$post = (int) $target;
if ( ! $post || ! get_post( $post ) ) { bx_die( "no post $target" ); }
$area = bx_conf( 'area' ) ?: ( in_array( get_post_meta( $post, '_bricks_template_type', true ), [ 'header', 'footer' ], true ) ? get_post_meta( $post, '_bricks_template_type', true ) : 'content' );
$els = bx_get( $post, $area );
$ps = bx_get_settings( $post ); $ps = is_array( $ps ) ? $ps : [];
$from = $opt['from'] ?? '';
if ( $from ) {
	$src = bx_el( $els, $from );
	if ( ! $src || ( $src['name'] ?? '' ) !== 'code' ) { bx_die( "from=$from is not a Code element in this $area" ); }
	$css = (string) ( $src['settings']['cssCode'] ?? '' );
} else { $css = (string) ( $ps['customCss'] ?? '' ); }
if ( trim( $css ) === '' ) { bx_die( $from ? "Code element $from has no CSS" : "post $post has no page CSS" ); }

[ $targets, $raw_left ] = $flatten( $css );
$by_class = []; $by_id = []; $by_el = []; $by_gclass = [];
foreach ( $els as $i => $e ) {
	$by_el[ $e['id'] ] = $i;
	foreach ( preg_split( '/\s+/', trim( (string) ( $e['settings']['_cssClasses'] ?? '' ) ) ) as $c ) { if ( $c !== '' ) { $by_class[ $c ][] = $e['id']; } }
	foreach ( (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ) as $gid ) { if ( isset( bx_class_names()[ $gid ] ) ) { $by_gclass[ bx_class_names()[ $gid ] ][] = $e['id']; } }
	if ( ! empty( $e['settings']['_cssId'] ) ) { $by_id[ $e['settings']['_cssId'] ][] = $e['id']; }
	$by_id[ 'brxe-' . $e['id'] ][] = $e['id'];
}
$host_of = function ( $cls ) use ( $els ) {   /* elements whose text holds markup with this class */
	$hosts = [];
	foreach ( $els as $e ) {
		$hay = wp_json_encode( array_intersect_key( $e['settings'] ?? [], array_flip( [ 'text', 'title', 'content' ] ) ) );
		if ( preg_match( '/class=\\\\"[^"\\\\]*\b' . preg_quote( $cls, '/' ) . '\b/', $hay ) ) { $hosts[] = $e['id']; }
	}
	return $hosts;
};

$owners = []; $scoped = [];
foreach ( $targets as $k => $t ) {   /* "ROOT .item" where ROOT is one element: native settings on each .item inside it */
	if ( ! preg_match( '/^([.#])([A-Za-z0-9_-]+) \.([A-Za-z0-9_-]+)$/', $t['norm'], $m ) || $unknown_media( $t ) ) { continue; }
	$outer = $m[1] === '#' ? ( $by_id[ $m[2] ] ?? [] ) : ( $by_class[ $m[2] ] ?? [] );
	if ( count( $outer ) !== 1 ) { continue; }
	$inside = array_values( array_intersect( bx_subtree( $els, $outer[0] ), $by_class[ $m[3] ] ?? [] ) );
	if ( ! $inside ) { continue; }
	foreach ( $inside as $id ) { $scoped[ $id ][] = $t + [ 'inner' => '.' . $m[3] ]; }
	unset( $targets[ $k ] );
}
foreach ( $targets as $t ) {
	if ( ! preg_match( '/^([.#])([A-Za-z0-9_-]+)/', $t['norm'], $m ) ) { $owners['page:']['kind'] = 'page'; $owners['page:']['targets'][] = $t; continue; }
	$root = $m[1] . $m[2];
	if ( ! isset( $owners[ $root ] ) ) {
		$ids = $m[1] === '#' ? ( $by_id[ $m[2] ] ?? [] ) : ( $by_class[ $m[2] ] ?? [] );
		$kind = count( $ids ) === 1 ? 'element' : ( count( $ids ) > 1 ? 'class' : 'loose' );
		if ( ! $ids && $m[1] === '.' && ! empty( $by_gclass[ $m[2] ] ) ) { $ids = $by_gclass[ $m[2] ]; $kind = 'gclass'; }   /* page rules on a global class stay page rules: native settings on its elements here */
		$owners[ $root ] = [ 'kind' => $kind, 'ids' => $ids, 'targets' => [], 'first' => $t['order'], 'name' => $m[2], 'sigil' => $m[1] ];
	}
	$owners[ $root ]['targets'][] = $t;
}

$updates = []; $new_classes = []; $left_rules = []; $loose = []; $report = [];
$taken = array_fill_keys( array_column( (array) get_option( 'bricks_global_classes', [] ), 'id' ), true );
$existing_names = array_column( (array) get_option( 'bricks_global_classes', [] ), 'name' );
foreach ( $owners as $root => $o ) {
	if ( $o['kind'] === 'page' ) { foreach ( $o['targets'] as $t ) { $left_rules[] = $t; } continue; }
	if ( $o['kind'] === 'loose' ) { $loose[ $root ] = $o; continue; }
	if ( $o['kind'] === 'gclass' ) {
		$gsettings = []; foreach ( (array) get_option( 'bricks_global_classes', [] ) as $gc ) { if ( ( $gc['name'] ?? '' ) === $o['name'] ) { $gsettings = (array) ( $gc['settings'] ?? [] ); } }
		foreach ( $o['ids'] as $id ) {
			$el = $els[ $by_el[ $id ] ]; $mappable = []; $custom = [];
			foreach ( $o['targets'] as $t ) { $t['root'] = $root; ( $t['selectorBase'] === $root && ! $unknown_media( $t ) ) ? $mappable[] = $t : $custom[] = $t; }
			[ $settings, $left ] = $map( $el['name'], $root, $mappable );
			$lost = array_values( array_intersect( array_keys( $settings ), array_keys( $gsettings ) ) );
			foreach ( $lost as $k ) { unset( $settings[ $k ] ); }   /* the class prints these as .name.brxe-<type>, which beat this page rule */
			[ $settings, $bad ] = $invalid_to_css( $el['name'], $settings );
			$updates[ $id ]['native'][] = [ 'order' => $o['first'], 'settings' => $settings ];
			$custom = array_merge( $left, $custom ); usort( $custom, fn( $x, $y ) => $x['order'] <=> $y['order'] );
			$css_text = trim( $bad . "\n" . $css_of( $custom, $root, '%ROOTSEL%', true ) );
			if ( $css_text !== '' ) { $updates[ $id ]['css'][] = [ 'order' => $o['first'], 'text' => $css_text ]; }
			$report[] = "$root (global class, page rule) -> element $id ({$el['name']}): " . ( implode( ', ', array_keys( $settings ) ) ?: 'no native settings' ) . ( $lost ? ' (skipped, the class sets them: ' . implode( ', ', $lost ) . ')' : '' ) . ( $css_text !== '' ? ' + custom CSS' : '' );
		}
		continue;
	}
	$el = $els[ $by_el[ $o['ids'][0] ] ];
	$mappable = []; $custom = [];
	foreach ( $o['targets'] as $t ) { $t['root'] = $root; ( $t['selectorBase'] === $root && ! $unknown_media( $t ) ) ? $mappable[] = $t : $custom[] = $t; }
	[ $settings, $left ] = $map( $el['name'], $root, $mappable );
	$custom = array_merge( $left, $custom ); usort( $custom, fn( $x, $y ) => $x['order'] <=> $y['order'] );
	if ( $o['kind'] === 'element' ) {
		[ $settings, $bad ] = $invalid_to_css( $el['name'], $settings );
		$updates[ $o['ids'][0] ]['native'][] = [ 'order' => ( $o['sigil'] === '#' ? 100000 : 0 ) + $o['first'], 'settings' => $settings ];
		$css_text = trim( $bad . "\n" . $css_of( $custom, $root, '%ROOTSEL%', true ) );
		if ( $css_text !== '' ) { $updates[ $o['ids'][0] ]['css'][] = [ 'order' => $o['first'], 'text' => $css_text ]; }
		$report[] = "$root -> element {$o['ids'][0]} ({$el['name']}): " . ( implode( ', ', array_keys( $settings ) ) ?: 'no native settings' ) . ( $css_text !== '' ? ' + custom CSS' : '' );
	} else {
		if ( in_array( $o['name'], $existing_names, true ) ) { bx_die( "a global class named {$o['name']} exists already; convert it with class:{$o['name']} or rename the page class first" ); }
		$cls = [ 'id' => bx_new_id( $taken ), 'name' => $o['name'], 'settings' => $settings ];
		if ( $custom ) { $cls['settings']['_cssCustom'] = $css_of( $custom, $root, $root ); }
		$new_classes[ $o['name'] ] = [ 'class' => $cls, 'elements' => $o['ids'] ];
		$report[] = "$root -> global class on " . count( $o['ids'] ) . ' elements: ' . implode( ', ', array_keys( $settings ) ) . ( $custom ? ' + custom CSS' : '' );
	}
}
foreach ( $scoped as $id => $ts ) {
	$el = $els[ $by_el[ $id ] ];
	foreach ( $ts as $t ) {
		$inner = $t['inner']; $t2 = array_merge( $t, [ 'selectorBase' => $inner, 'norm' => $inner, 'root' => $inner, 'pseudo' => '' ] );
		[ $settings, $left ] = $map( $el['name'], $inner, [ $t2 ] );
		[ $settings, $bad ] = $invalid_to_css( $el['name'], $settings );
		$updates[ $id ]['native'][] = [ 'order' => 50000 + $t['order'], 'settings' => $settings ];
		$css_text = trim( $bad . "\n" . $css_of( $left, $inner, '%ROOTSEL%', true ) );
		if ( $css_text !== '' ) { $updates[ $id ]['css'][] = [ 'order' => 50000 + $t['order'], 'text' => $css_text ]; }
		$report[] = "{$t['norm']} -> element $id ({$el['name']}): " . ( implode( ', ', array_keys( $settings ) ) ?: 'no native settings' ) . ( $css_text !== '' ? ' + custom CSS' : '' );
	}
}
foreach ( $loose as $root => $o ) {
	$hosts = $o['sigil'] === '.' ? $host_of( $o['name'] ) : [];
	if ( ! $hosts && isset( $opt['host'][ $o['name'] ] ) ) { $h = $opt['host'][ $o['name'] ]; $hosts = $by_id[ $h ] ?? ( isset( $by_el[ $h ] ) ? [ $h ] : [] ); }
	$shared = null;
	if ( count( $hosts ) > 1 ) { foreach ( $new_classes as $n => $c ) { if ( ! array_diff( $hosts, $c['elements'] ) ) { $shared = $n; break; } } }
	if ( count( $hosts ) === 1 ) {
		$updates[ $hosts[0] ]['css'][] = [ 'order' => $o['first'], 'text' => $css_of( $o['targets'], $root, '%ROOTSEL% ' . $root, true ) ];
		$report[] = "$root (markup inside element {$hosts[0]}) -> its custom CSS";
	} elseif ( $shared ) {
		$new_classes[ $shared ]['class']['settings']['_cssCustom'] = trim( ( $new_classes[ $shared ]['class']['settings']['_cssCustom'] ?? '' ) . "\n" . $css_of( $o['targets'], $root, ".$shared $root" ) );
		$report[] = "$root (markup inside " . count( $hosts ) . " elements) -> custom CSS of global class $shared";
	} else {
		foreach ( $o['targets'] as $t ) { $left_rules[] = $t; }
		$report[] = "$root -> stays in the source CSS (" . ( $hosts ? count( $hosts ) . ' elements hold it, no shared class' : 'no element found; markup made by a script? pass host=' . $o['name'] . ':<element id>' ) . ')';
	}
}
usort( $left_rules, fn( $x, $y ) => $x['order'] <=> $y['order'] );
$source_left = trim( implode( "\n", array_merge( $raw_left, [ $css_of( $left_rules, '', '' ) ] ) ) );

echo "post $post ($area), ", $from ? "Code element $from" : 'page CSS', ': ', count( $targets ) + array_sum( array_map( 'count', $scoped ) ), ' selectors -> ', count( array_filter( $owners, fn( $o ) => $o['kind'] === 'element' ) ), ' elements, ', count( $new_classes ), ' global classes, ', count( $left_rules ), " rules left in the source\n";
foreach ( $report as $l ) { echo "  $l\n"; }
foreach ( $updates as $id => $u ) { if ( ! empty( $u['css'] ) ) { echo "  -- custom CSS kept on element $id:\n", preg_replace( '/^/m', '     ', implode( "\n", array_column( $u['css'], 'text' ) ) ), "\n"; } }
foreach ( $new_classes as $n => $c ) { if ( ! empty( $c['class']['settings']['_cssCustom'] ) ) { echo "  -- custom CSS kept on class $n:\n", preg_replace( '/^/m', '     ', $c['class']['settings']['_cssCustom'] ), "\n"; } }
echo '  -- left in the source CSS:', $source_left === '' ? " (none)\n" : "\n" . preg_replace( '/^/m', '     ', $source_left ) . "\n";
if ( ! $apply ) { echo "REPORT ONLY (add 'apply' to write)\n"; return; }

/* ---------- write ---------- */
foreach ( $updates as $id => $u ) {
	$i = $by_el[ $id ]; $s = $els[ $i ]['settings'] ?? [];
	$native = $u['native'] ?? []; usort( $native, fn( $x, $y ) => $x['order'] <=> $y['order'] );
	$add = []; foreach ( $native as $n ) { $add = $merge( $add, $n['settings'] ); }
	$s = $keep_existing( $s, $add, "element $id" );
	if ( ! empty( $u['css'] ) ) {
		usort( $u['css'], fn( $x, $y ) => $x['order'] <=> $y['order'] );
		$sel = ! empty( $s['_cssId'] ) ? '#' . $s['_cssId'] : '#brxe-' . $id;
		$s['_cssCustom'] = trim( ( $s['_cssCustom'] ?? '' ) . "\n" . str_replace( '%ROOTSEL%', $sel, implode( "\n", array_column( $u['css'], 'text' ) ) ) );
	}
	$els[ $i ]['settings'] = $s;
}
foreach ( $new_classes as $n => $c ) {
	foreach ( $c['elements'] as $id ) {
		$s = &$els[ $by_el[ $id ] ]['settings'];
		$s['_cssGlobalClasses'] = array_values( array_unique( array_merge( $s['_cssGlobalClasses'] ?? [], [ $c['class']['id'] ] ) ) );
		$keep = array_values( array_diff( preg_split( '/\s+/', trim( (string) ( $s['_cssClasses'] ?? '' ) ) ), [ $n, '' ] ) );
		if ( $keep ) { $s['_cssClasses'] = implode( ' ', $keep ); } else { unset( $s['_cssClasses'] ); }
		unset( $s );
	}
}
if ( $from ) {
	$els[ $by_el[ $from ] ]['settings']['cssCode'] = $source_left;
	if ( $source_left === '' ) { bx_warn( "Code element $from has no CSS left; remove it once nothing else in it is needed" ); }
}
$p = bx_check_new( bx_get( $post, $area ), $els ); if ( $p ) { bx_die( implode( '; ', $p ) ); }
if ( $new_classes ) { bx_save_classes( array_merge( (array) get_option( 'bricks_global_classes', [] ), array_column( $new_classes, 'class' ) ) ); }
bx_save( $post, $area, $els );
if ( ! $from ) {
	if ( $source_left !== '' ) { $ps['customCss'] = $source_left; } else { unset( $ps['customCss'] ); }
	bx_save_settings( $post, $ps );
}
echo "Next: bricks lint $post, then compare with a parity.js recording taken before.\n";
