<?php
/**
 * Turn an element's own style settings into a global class, the way the Academy recommends ("class selectors
 * for reusable styles, element IDs only for one-off exceptions"). Elements on the same page with exactly the
 * same styles get the class too, and their copies of those settings are removed.
 *
 *   bricks run recipes/extract-class.php <post> <element: id | #css-id> <class-name> [dry=1]
 *
 * Moves style keys (those starting with "_", responsive and state variants included) except identity and
 * behaviour keys (_cssId, _cssClasses, _cssGlobalClasses, _hidden, _conditions, _interactions, _attributes) and
 * element custom CSS (its selectors name the element). Stops if the class name exists with other settings.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( count( $a ) < 3 ) { bx_die( 'usage: extract-class.php <post> <element> <class-name>' ); }
[ $post, $q, $name ] = [ (int) $a[0], $a[1], $a[2] ];
if ( ! preg_match( '/^[a-z][a-z0-9_-]*$/i', $name ) ) { bx_die( 'class names: letters, digits, - and _, starting with a letter (no dot)' ); }
$keep = [ '_cssId', '_cssClasses', '_cssGlobalClasses', '_hidden', '_conditions', '_interactions', '_attributes', '_cssCustom' ];
$style = function ( array $s ) use ( $keep ) {
	$o = [];
	foreach ( $s as $k => $v ) { $base = explode( ':', (string) $k )[0]; if ( $base[0] === '_' && ! in_array( $base, $keep, true ) ) { $o[ $k ] = $v; } }
	ksort( $o ); return $o;
};
bx_user();
$area = in_array( $t = get_post_meta( $post, '_bricks_template_type', true ), [ 'header', 'footer' ], true ) ? $t : 'content';
$els = bx_get( $post, $area );
$id = bx_find( $els, $q )[0] ?? bx_die( "no element $q on post $post" );
$src = bx_el( $els, $id );
$st = $style( $src['settings'] ?? [] );
if ( ! $st ) { bx_die( "$id has no style settings of its own to move" ); }
$classes = bx_option( 'bricks_global_classes' );
$existing = array_values( array_filter( $classes, fn( $c ) => ( $c['name'] ?? '' ) === $name ) );
if ( $existing && $style( $existing[0]['settings'] ?? [] ) != $st ) { bx_die( "a class called $name already exists with different settings; pick another name" ); }
if ( $existing ) { $cid = $existing[0]['id']; bx_log( "class $name exists with the same settings; reusing it" ); }
else {
	$taken = array_fill_keys( array_column( $classes, 'id' ), true );
	$cid = bx_new_id( $taken );
	$classes[] = [ 'id' => $cid, 'name' => $name, 'settings' => $st, 'modified' => time(), 'user_id' => get_current_user_id() ];
}
$moved = 0;
foreach ( $els as &$e ) {
	if ( ( $e['name'] ?? '' ) !== $src['name'] || $style( $e['settings'] ?? [] ) != $st ) { continue; }
	foreach ( array_keys( $st ) as $k ) { unset( $e['settings'][ $k ] ); }
	$e['settings']['_cssGlobalClasses'] = array_values( array_unique( array_merge( (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ), [ $cid ] ) ) );
	$moved++;
}
unset( $e );
if ( ! $existing ) { bx_save_classes( $classes ); }
bx_save( $post, $area, $els );
bx_log( "class .$name ($cid): " . count( $st ) . " style settings, applied to $moved element" . ( $moved === 1 ? '' : 's' ) . ' on post ' . $post );
