<?php
/* Expected to stop unless force=1: the page is open in the builder. */
require __DIR__ . '/lib.php';
$args = bx_args( $args ?? [] );
$id = t_post(); [ 'h' => $h ] = t_ids();
update_post_meta( $id, '_edit_lock', time() . ':999999' );
$els = bx_get( $id ); bx_set( $els, $h, 'text', 'Edited while locked' );
bx_save( $id, 'content', $els );
delete_post_meta( $id, '_edit_lock' );
t_ok( bx_flag( 'force' ), 'saved through the lock only because force=1 was given' );
