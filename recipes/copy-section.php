<?php
/**
 * Copy an element (and everything inside it) from one page or template to another on the same site, with fresh ids.
 * Global classes carry over by themselves (same site). For another site, use build-push.php instead.
 *
 *   bricks run recipes/copy-section.php <from-post> <element: id | #css-id> <to-post> [parent: id | #css-id | 0] [at: first | before:<id> | after:<id>] [dry=1]
 *
 * Areas are taken from the template type (header/footer) or default to content. Idempotent: the copy is labelled
 * "Copy of <id> from <post>" and is not added twice.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( count( $a ) < 3 ) { bx_die( 'usage: copy-section.php <from-post> <element> <to-post> [parent] [at]' ); }
[ $from, $q, $to ] = [ (int) $a[0], $a[1], (int) $a[2] ];
$parent_q = $a[3] ?? '0'; $at = $a[4] ?? null;
$area = fn( $p ) => in_array( $t = get_post_meta( $p, '_bricks_template_type', true ), [ 'header', 'footer' ], true ) ? $t : 'content';
bx_user();
$src = bx_get( $from, $area( $from ) );
$id = bx_find( $src, $q )[0] ?? bx_die( "no element $q on post $from" );
$dst = bx_get( $to, $area( $to ) );
$label = "Copy of $id from $from";
if ( array_filter( $dst, fn( $e ) => ( $e['label'] ?? '' ) === $label ) ) { bx_log( 'already copied (an element labelled "' . $label . '" exists)' ); return; }
$parent = $parent_q === '0' ? 0 : ( bx_find( $dst, $parent_q )[0] ?? bx_die( "no parent $parent_q on post $to" ) );
$copy = bx_copy( $src, $id, $dst );
$copy[0]['label'] = $label;
$root = bx_insert( $dst, $parent, $copy, is_numeric( $at ) ? (int) $at : $at );
$ps = get_post_meta( $from, '_bricks_page_settings', true );
foreach ( bx_subtree( $src, $id ) as $old ) {
	if ( ! empty( $ps['customCss'] ) && strpos( $ps['customCss'], "brxe-$old" ) !== false ) { bx_warn( "the source page's custom CSS targets #brxe-$old; that CSS was not copied (it lives in the page settings of post $from)" ); }
}
bx_save( $to, $area( $to ), $dst );
bx_log( "copied $id from post $from as $root on post $to" );
