<?php
/**
 * Search everything Bricks stores: every page, template, header and footer (elements and page settings),
 * global classes, theme styles, components and Bricks settings.
 *
 *   find.php <query> [limit=200]
 *
 * Query forms:
 *   text           any setting value containing the text (case-insensitive), plus labels
 *   #css-id        elements with this CSS id
 *   .class         elements carrying this custom class or global class
 *   type:heading   elements of a type
 *   id:k3x9qa      an element id (also finds it in interactions, conditions or CSS that mention it)
 *   url:/pricing   links, images and URLs containing the text
 *   css:.hero      custom CSS anywhere (element, class, page settings, theme styles, Code elements, Bricks settings)
 *   {post_title    dynamic data tags (start with "{")
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$q = $a[0] ?? '';
if ( $q === '' ) { bx_die( 'usage: find.php <query>   (text, #id, .class, type:name, id:x, url:x, css:x, {tag)' ); }
$limit = (int) ( $a[1] ?? 200 );
$names = bx_class_names();
[ $mode, $needle ] = preg_match( '/^(type|id|url|css):(.*)$/s', $q, $m ) ? [ $m[1], $m[2] ] : ( $q[0] === '#' ? [ 'cssid', substr( $q, 1 ) ] : ( $q[0] === '.' ? [ 'class', substr( $q, 1 ) ] : [ 'text', $q ] ) );
$hits = 0;

$leaf_match = function ( $path, $v ) use ( $mode, $needle ) {
	if ( ! is_string( $v ) && ! is_numeric( $v ) ) { return false; }
	$v = (string) $v;
	switch ( $mode ) {
		case 'url': return preg_match( '/(^|\.)(url|link|href|image|src|externalUrl)(\.|$)/i', $path ) && stripos( $v, $needle ) !== false;
		case 'css': return preg_match( '/(_cssCustom|customCss|cssCode|stylesheet|customScripts\w*|javascriptCode)/', $path ) && stripos( $v, $needle ) !== false;
		case 'id': return strpos( $v, $needle ) !== false;
		case 'text': return stripos( $v, $needle ) !== false;
	}
	return false;
};
$report = function ( $where, $what, $detail ) use ( &$hits, $limit ) {
	$hits++;
	if ( $hits <= $limit ) { bx_log( sprintf( '%-46s %-40s %s', mb_strimwidth( $where, 0, 46, '…' ), mb_strimwidth( $what, 0, 40, '…' ), $detail ) ); }
};
$snip = fn( $v ) => '"' . mb_strimwidth( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $v ) ), 0, 70, '…' ) . '"';
$scan_elements = function ( array $els, $where ) use ( $mode, $needle, $names, $leaf_match, $report, $snip ) {
	foreach ( $els as $e ) {
		if ( ! is_array( $e ) || empty( $e['id'] ) ) { continue; }
		$s = is_array( $e['settings'] ?? null ) ? $e['settings'] : [];
		$what = ( $e['name'] ?? '?' ) . ' ' . $e['id'] . ( ! empty( $s['_cssId'] ) ? ' #' . $s['_cssId'] : '' ) . ( ! empty( $e['label'] ) ? ' [' . $e['label'] . ']' : '' );
		if ( $mode === 'type' ) { if ( ( $e['name'] ?? '' ) === $needle ) { $report( $where, $what, '' ); } continue; }
		if ( $mode === 'cssid' ) { if ( ( $s['_cssId'] ?? '' ) === $needle ) { $report( $where, $what, '' ); } continue; }
		if ( $mode === 'class' ) {
			$cls = array_merge( preg_split( '/\s+/', (string) ( $s['_cssClasses'] ?? '' ) ), array_map( fn( $id ) => $names[ $id ] ?? '', (array) ( $s['_cssGlobalClasses'] ?? [] ) ) );
			if ( in_array( $needle, $cls, true ) ) { $report( $where, $what, '' ); }
			continue;
		}
		if ( $mode === 'id' && $e['id'] === $needle ) { $report( $where, $what, '(the element itself)' ); continue; }
		if ( $mode === 'text' && ! empty( $e['label'] ) && stripos( $e['label'], $needle ) !== false ) { $report( $where, $what, 'label' ); }
		foreach ( bx_flat( $s ) as $path => $v ) { if ( $leaf_match( $path, $v ) ) { $report( $where, $what, "$path = " . $snip( $v ) ); } }
	}
};

/* posts: elements in every area, and page settings */
global $wpdb;
$rows = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2','_bricks_page_settings') AND p.post_type NOT IN ('revision') AND p.post_status <> 'trash' ORDER BY m.post_id" );
foreach ( $rows as $r ) {
	$v = get_post_meta( $r->post_id, $r->meta_key, true );
	if ( ! is_array( $v ) ) { continue; }
	$p = get_post( $r->post_id );
	$where = $r->post_id . ' ' . $p->post_type . ' "' . $p->post_title . '" ' . bx_area( $r->meta_key ) . ( $p->post_status !== 'publish' ? " ({$p->post_status})" : '' );
	if ( $r->meta_key === '_bricks_page_settings' ) {
		if ( in_array( $mode, [ 'text', 'css', 'url', 'id' ], true ) ) { foreach ( bx_flat( $v ) as $path => $x ) { if ( $leaf_match( $path, $x ) ) { $report( $where, 'page settings', "$path = " . $snip( $x ) ); } } }
		continue;
	}
	$scan_elements( $v, $where );
}

/* global classes */
foreach ( (array) get_option( 'bricks_global_classes', [] ) as $c ) {
	if ( $mode === 'class' && ( $c['name'] ?? '' ) === $needle ) { $report( 'global class', $c['name'] . ' (' . $c['id'] . ')', 'definition' ); continue; }
	if ( $mode === 'text' && stripos( $c['name'] ?? '', $needle ) !== false ) { $report( 'global class', $c['name'] . ' (' . $c['id'] . ')', 'name' ); }
	if ( in_array( $mode, [ 'text', 'css', 'url', 'id' ], true ) ) { foreach ( bx_flat( $c['settings'] ?? [] ) as $path => $x ) { if ( $leaf_match( $path, $x ) ) { $report( 'global class', $c['name'] . ' (' . $c['id'] . ')', "$path = " . $snip( $x ) ); } } }
}
/* theme styles, components, Bricks settings */
if ( in_array( $mode, [ 'text', 'css', 'url', 'id' ], true ) ) {
	foreach ( (array) get_option( 'bricks_theme_styles', [] ) as $sid => $st ) {
		foreach ( bx_flat( $st['settings'] ?? [] ) as $path => $x ) { if ( $leaf_match( $path, $x ) ) { $report( 'theme style', ( $st['label'] ?? $sid ), "$path = " . $snip( $x ) ); } }
	}
	foreach ( (array) get_option( 'bricks_global_settings', [] ) as $k => $x ) {
		foreach ( bx_flat( [ $k => $x ] ) as $path => $y ) { if ( preg_match( '/^(customCss|customScripts)/', $path ) && $leaf_match( $path, $y ) ) { $report( 'Bricks settings', $k, $snip( $y ) ); } }
	}
}
foreach ( (array) get_option( 'bricks_components', [] ) as $c ) {
	if ( ! empty( $c['elements'] ) && is_array( $c['elements'] ) ) { $scan_elements( $c['elements'], 'component "' . ( $c['label'] ?? $c['id'] ?? '?' ) . '"' ); }
}
bx_log( $hits ? "$hits match" . ( $hits === 1 ? '' : 'es' ) . ( $hits > $limit ? " (first $limit shown)" : '' ) : "no matches for $q" );
