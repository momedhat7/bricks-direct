<?php
/* A throwaway draft page with a small tree. */
require __DIR__ . '/lib.php';
bx_user();
$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'bx selftest (delete me)' ] );
file_put_contents( "{$GLOBALS['T']}/post", $id );
update_post_meta( $id, '_bricks_editor_mode', 'bricks' );
wp_set_current_user( 0 );
update_post_meta( $id, '_bricks_page_content_2', [ [ 'id' => 'aaaaaa', 'name' => 'section', 'parent' => 0, 'children' => [], 'settings' => [] ] ] );
t_ok( t_meta( $id, '_bricks_page_content_2' ) === '', 'a write without a builder user is silently dropped (the reason bx_save picks one)' );
$els = bx_get( $id );
$sec = bx_add( $els, 0, [ 'name' => 'section', 'label' => 'Test', 'children' => [
	[ 'name' => 'container', 'children' => [
		[ 'name' => 'heading', 'settings' => [ 'text' => 'Hello', 'tag' => 'h2' ] ],
		[ 'name' => 'text-basic', 'settings' => [ 'text' => 'Old text' ] ],
	] ],
] ] );
$con = bx_el( $els, $sec )['children'][0];
$h = bx_find( $els, 'type:heading' )[0];
$p = bx_find( $els, 'type:text-basic' )[0];
bx_save( $id, 'content', $els );
t_ok( count( t_meta( $id, '_bricks_page_content_2' ) ) === 4, 'saved with an automatically chosen builder user' );
file_put_contents( "{$GLOBALS['T']}/ids.json", json_encode( compact( 'sec', 'con', 'h', 'p' ) ) );
