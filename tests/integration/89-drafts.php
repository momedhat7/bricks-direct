<?php
/*
 * Bricks 2.5: a route-B write to a page that has an active page draft warns, and global data written by
 * route B is recorded in global data revisions (step 1 writes, 90-history-check.php reads after shutdown).
 */
require __DIR__ . '/lib.php';
bx_user();
$GLOBALS['bx_conf']['verify'] = '0';
if ( ! class_exists( '\Bricks\Drafts' ) || ! method_exists( '\Bricks\Drafts', 'page_draft' ) ) { echo "  skip drafts and global history: Bricks " . BRICKS_VERSION . " has neither\n"; return; }
$post = t_post();
$settings = (array) get_option( 'bricks_global_settings', [] );
$was = $settings[ \Bricks\Drafts::SETTING ] ?? null;
$settings[ \Bricks\Drafts::SETTING ] = true; update_option( 'bricks_global_settings', $settings );
\Bricks\Drafts::ensure_tables();
$d = \Bricks\Drafts::create( 'page', 'bx selftest draft', $post );
if ( t_ok( is_array( $d ) && ! empty( $d['id'] ), 'drafts: a page draft was created for the test page' ) ) {
	ob_start(); $row = bx_draft_check( $post ); $out = ob_get_clean();
	t_ok( is_array( $row ) && (string) $row['id'] === (string) $d['id'] && $d['id'] !== '', 'drafts: bx_draft_check finds the active page draft (' . ( $row['id'] ?? 'none' ) . ')' );
	$els = bx_get( $post ); $h = bx_find( $els, 'type:heading' )[0] ?? null;
	if ( $h ) { bx_set( $els, $h, 'text', 'Changed while a draft exists' ); ob_start(); bx_save( $post, 'content', $els ); $log = ob_get_clean(); t_ok( strpos( $log, 'has an active Bricks draft' ) !== false && t_meta( $post, '_bricks_page_content_2' )[ bx_pos( $els, $h ) ]['settings']['text'] === 'Changed while a draft exists', 'drafts: bx_save warns about the draft and still writes the live page' ); }
	$r = \Bricks\Drafts::discard( (string) $d['id'] );
	if ( is_wp_error( $r ) ) { echo '  note: discard said ', $r->get_error_message(), "\n"; }
	t_ok( \Bricks\Drafts::page_draft( $post ) === null, 'drafts: the test draft was discarded' );
}
if ( $was === null ) { unset( $settings[ \Bricks\Drafts::SETTING ] ); } else { $settings[ \Bricks\Drafts::SETTING ] = $was; }
update_option( 'bricks_global_settings', $settings );

/* global data revisions: write a class the route-B way; 90 checks the history row after this process ends */
if ( class_exists( '\Bricks\Global_History' ) && \Bricks\Global_History::enabled() ) {
	$cls = (array) get_option( 'bricks_global_classes', [] );
	$id = 'bxh' . substr( md5( (string) microtime( true ) ), 0, 3 );
	$cls[] = [ 'id' => $id, 'name' => 'bx-selftest-history', 'settings' => [ '_padding' => [ 'top' => '1px' ] ] ];
	bx_save_classes( $cls );
	file_put_contents( $GLOBALS['T'] . '/history_class', $id );
	t_ok( true, 'history: class written through bx_save_classes' );
}
