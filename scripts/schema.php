<?php
/**
 * Setting keys and value shapes, read from the Bricks version installed on this site (so they are never out of date).
 *
 *   wp eval-file schema.php                      every element name
 *   wp eval-file schema.php <element>            its controls: key, type, label, CSS property it writes
 *   wp eval-file schema.php <element> <filter>   only controls whose key, label or CSS property contains <filter>
 *   wp eval-file schema.php <element> <key> full   one control in full (options, defaults, units)
 *
 * Responsive and state variants are not separate controls: add ':<breakpoint>' and/or ':<state>' to a key,
 * e.g. _padding:mobile_landscape, _background:hover, _typography:tablet_portrait:hover.
 * Global classes take the same keys as elements in their 'settings'.
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$full = in_array( 'full', $a, true );
$a = array_values( array_diff( $a, [ 'full' ] ) );
if ( empty( \Bricks\Elements::$elements ) ) { \Bricks\Elements::load_elements(); }

if ( ! $a ) {
	$names = array_keys( \Bricks\Elements::$elements ); sort( $names );
	bx_log( count( $names ) . ' elements: ' . implode( ', ', $names ) );
	return;
}
$name = $a[0];
if ( empty( \Bricks\Elements::$elements[ $name ]['class'] ) ) { bx_die( "no element called $name (run without arguments for the list)" ); }
$cls = \Bricks\Elements::$elements[ $name ]['class'];
$el = new $cls();
$el->load();
$filter = $a[1] ?? '';

if ( $full ) {
	if ( ! isset( $el->controls[ $filter ] ) ) { bx_die( "$name has no control $filter" ); }
	bx_log( wp_json_encode( $el->controls[ $filter ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	return;
}
bx_log( "$name ($cls), " . count( $el->controls ) . ' controls. Keys starting with _ are the shared style controls.' );
foreach ( $el->controls as $key => $c ) {
	$type = $c['type'] ?? '';
	if ( in_array( $type, [ 'separator', 'info' ], true ) ) { continue; }
	$props = implode( ',', array_unique( array_filter( array_map( fn( $x ) => $x['property'] ?? '', (array) ( $c['css'] ?? [] ) ) ) ) );
	$line = sprintf( '%-34s %-14s %-34s %s', $key, $type, mb_strimwidth( wp_strip_all_tags( (string) ( $c['label'] ?? '' ) ), 0, 34, '…' ), $props );
	if ( $filter && stripos( $line, $filter ) === false ) { continue; }
	$extra = [];
	if ( ! empty( $c['options'] ) && is_array( $c['options'] ) ) { $extra[] = 'options: ' . mb_strimwidth( implode( '|', array_keys( $c['options'] ) ), 0, 80, '…' ); }
	if ( isset( $c['default'] ) && is_scalar( $c['default'] ) ) { $extra[] = 'default: ' . $c['default']; }
	if ( ! empty( $c['required'] ) ) { $extra[] = 'shown when: ' . wp_json_encode( $c['required'] ); }
	bx_log( rtrim( $line ) . ( $extra ? '  [' . implode( '; ', $extra ) . ']' : '' ) );
}
