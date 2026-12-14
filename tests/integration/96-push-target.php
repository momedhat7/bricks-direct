<?php
/* Push, pretend this site is the target: it lacks the new posts, has the old page plus its own edits. */
require __DIR__ . '/lib.php';
bx_user();
$id = t_post(); [ 'con' => $con, 'sec' => $sec ] = t_ids(); $p = json_decode( file_get_contents( "{$GLOBALS['T']}/push.json" ), true );
wp_delete_post( $p['n'], true ); wp_delete_post( $p['s'], true ); wp_delete_attachment( $p['m'], true );
$GLOBALS['bx_conf']['verify'] = '0';
$els = unserialize( file_get_contents( "{$GLOBALS['T']}/base.ser" ) );
bx_set( $els, $sec, '_cssId', 'edited-on-target' );
$y = bx_add( $els, $con, [ 'name' => 'divider' ] );
bx_save( $id, 'content', $els );
file_put_contents( "{$GLOBALS['T']}/target.ser", serialize( get_post_meta( $id, '_bricks_page_content_2', true ) ) );
file_put_contents( "{$GLOBALS['T']}/y", $y );
t_ok( ! get_post( $p['n'] ) && ! get_post( $p['s'] ) && ! get_post( $p['m'] ) && ! file_exists( wp_upload_dir()['basedir'] . '/' . $p['mrel'] ), 'push: target state prepared (no new page, template or media)' );
