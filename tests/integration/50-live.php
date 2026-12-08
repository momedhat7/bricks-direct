<?php
/* Run with BX_ASSUME_LIVE=1: stops without confirm=production, saves with it. */
require __DIR__ . '/lib.php';
$args = bx_args( $args ?? [] );
$id = t_post(); [ 'h' => $h ] = t_ids();
$els = bx_get( $id ); bx_set( $els, $h, 'text', 'Live edit ' . ( bx_conf( 'confirm' ) ?: 'unconfirmed' ) );
bx_save( $id, 'content', $els );
t_ok( bx_conf( 'confirm' ) === 'production', 'a live write went through only with confirm=production' );
