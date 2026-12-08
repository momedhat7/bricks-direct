<?php
/* The rendered-page check: passes on a clean page, catches %root% and broken CSS. */
require __DIR__ . '/lib.php';
$id = t_post(); [ 'h' => $h ] = t_ids();
$GLOBALS['bx_conf']['verify'] = '0';
wp_update_post( [ 'ID' => $id, 'post_status' => 'publish' ] );
$els = bx_get( $id ); bx_set( $els, $h, '_cssCustom', "#brxe-$h { color: #c00; }" ); bx_save( $id, 'content', $els );
t_ok( bx_verify( $id, 'content', [ $h ] ) === [], 'a clean published page passes (fetched over HTTP)' );
$els = bx_get( $id ); bx_set( $els, $h, '_cssCustom', '%root% { color: #c00; }' ); bx_save( $id, 'content', $els );
$p = bx_verify( $id, 'content', [ $h ] );
t_ok( (bool) preg_grep( '/%root%/', $p ), 'verify catches %root% written directly' );
$els = bx_get( $id ); bx_set( $els, $h, '_cssCustom', "#brxe-$h { color: calc(2 * 1px; }" ); bx_save( $id, 'content', $els );
$p = bx_verify( $id, 'content', [ $h ] );
t_ok( (bool) preg_grep( '/unbalanced/', $p ), 'verify catches unbalanced CSS' );
$els = bx_get( $id ); bx_set( $els, $h, '_cssCustom', null ); bx_save( $id, 'content', $els );
wp_update_post( [ 'ID' => $id, 'post_status' => 'draft' ] );
t_ok( bx_verify( $id, 'content', [ $h ] ) === [], 'a draft is checked by server render' );
