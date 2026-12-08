<?php
require __DIR__ . '/lib.php';
$id = t_post(); [ 'h' => $h, 'p' => $p, 'con' => $con ] = t_ids();
$a = bx_get( $id ); $b = $a;
bx_set( $b, $h, 'text', 'Diff text' ); bx_remove( $b, $p ); bx_add( $b, $con, [ 'name' => 'button', 'settings' => [ 'text' => 'New' ] ] );
$d = implode( "\n", bx_diff( $a, $b ) );
t_ok( strpos( $d, '"Diff text"' ) !== false, 'diff shows a changed setting with old and new value' );
t_ok( strpos( $d, "- text-basic $p" ) !== false, 'diff shows a removed element' );
t_ok( (bool) preg_match( '/^\+ button \w{6} under ' . $con . '/m', $d ), 'diff shows an added element and where' );
t_ok( bx_diff( [ [ 'id' => 'a1', 'name' => 'card', 'settings' => [] ] ], [ [ 'id' => 'a1', 'name' => 'card', 'settings' => [ '_gap' => '8px' ] ] ] ) === [ '~ card (a1) settings._gap: (none) → "8px"' ], 'diff of a class list' );
