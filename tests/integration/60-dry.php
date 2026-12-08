<?php
/* dry=1 prints the diff and writes nothing. */
require __DIR__ . '/lib.php';
$args = bx_args( $args ?? [] );
$id = t_post(); [ 'h' => $h ] = t_ids();
$before = serialize( t_meta( $id, '_bricks_page_content_2' ) );
$els = bx_get( $id ); bx_set( $els, $h, 'text', 'Dry run text' );
ob_start(); bx_save( $id, 'content', $els ); $out = ob_get_clean(); echo $out;
t_ok( strpos( $out, 'DRY RUN' ) !== false && strpos( $out, 'Dry run text' ) !== false, 'dry run prints the change' );
t_ok( serialize( t_meta( $id, '_bricks_page_content_2' ) ) === $before, 'dry run writes nothing' );
