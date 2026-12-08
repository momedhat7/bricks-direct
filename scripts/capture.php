<?php
/**
 * How does this site store an element type? Real value shapes, before you write one.
 *
 *   capture.php <element> [examples=3]
 *
 * Prints the defaults its controls declare in this Bricks version, then every setting key found on stored
 * instances across the site with how often it appears and one real value. Copy shapes from here instead of guessing;
 * when the site has no instance yet, build one in the builder (or through an ability) and run this again.
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$name = $a[0] ?? ''; $n = (int) ( $a[1] ?? 3 );
if ( $name === '' ) { bx_die( 'usage: capture.php <element> [examples]' ); }
bx_user();
if ( empty( \Bricks\Elements::$elements ) ) { \Bricks\Elements::load_elements(); }
$cls = \Bricks\Elements::$elements[ $name ]['class'] ?? null;
if ( ! $cls ) { bx_die( "no element type $name here (schema.php lists them)" ); }
$el = new $cls(); $el->load();
$defaults = [];
foreach ( $el->controls as $k => $c ) { if ( array_key_exists( 'default', $c ) ) { $defaults[ $k ] = $c['default']; } }
bx_log( "== $name: control defaults in Bricks " . BRICKS_VERSION . ' (' . count( $defaults ) . ')' );
foreach ( $defaults as $k => $v ) { bx_log( sprintf( '  %-28s %s', $k, mb_strimwidth( bx_json( $v ), 0, 140, '…' ) ) ); }

global $wpdb;
$rows = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2') AND p.post_type <> 'revision' AND p.post_status <> 'trash'" );
$keys = []; $first = []; $count = 0; $examples = [];
foreach ( $rows as $r ) {
	foreach ( (array) get_post_meta( $r->post_id, $r->meta_key, true ) as $e ) {
		if ( ( $e['name'] ?? '' ) !== $name ) { continue; }
		$count++;
		if ( count( $examples ) < $n ) { $examples[] = [ 'post' => (int) $r->post_id, 'area' => bx_area( $r->meta_key ), 'element' => $e ]; }
		foreach ( (array) ( $e['settings'] ?? [] ) as $k => $v ) { $keys[ $k ] = ( $keys[ $k ] ?? 0 ) + 1; $first[ $k ] = $first[ $k ] ?? $v; }
	}
}
bx_log( "\n== stored on this site: $count instance" . ( $count === 1 ? '' : 's' ) );
arsort( $keys );
foreach ( $keys as $k => $c ) { bx_log( sprintf( '  %-34s %4d×  %s', $k, $c, mb_strimwidth( bx_json( $first[ $k ] ), 0, 120, '…' ) ) ); }
foreach ( $examples as $i => $x ) { bx_log( "\n== example " . ( $i + 1 ) . " (post {$x['post']} {$x['area']})\n" . bx_json( $x['element'], true ) ); }
