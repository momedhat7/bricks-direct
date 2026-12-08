<?php
/**
 * Does a post's Bricks data render cleanly? Fetches the public page (or renders on the server when there is
 * no public URL) and checks: HTTP 200, the given elements are present, every CSS block is balanced,
 * no %root%, no Code-element signature errors, no PHP errors.
 *
 *   verify.php <post> [area] [element-id ...]
 *
 * Exit code 1 when a problem is found. bx_save runs the same check after every write (verify=0 turns it off).
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( ! $a || ! is_numeric( $a[0] ) ) { bx_die( 'usage: verify.php <post> [area] [element-id ...]' ); }
$post = (int) $a[0];
$area = $a[1] ?? ( get_post_type( $post ) === 'bricks_template' ? ( get_post_meta( $post, '_bricks_template_type', true ) === 'footer' ? 'footer' : ( get_post_meta( $post, '_bricks_template_type', true ) === 'header' ? 'header' : 'content' ) ) : 'content' );
$problems = bx_verify( $post, $area, array_slice( $a, 2 ) );
if ( $problems ) { if ( class_exists( 'WP_CLI' ) ) { WP_CLI::halt( 1 ); } exit( 1 ); }
