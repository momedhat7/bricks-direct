<?php
/* After the library insert test: the site's classes, variables and palettes are exactly as before. */
require __DIR__ . '/lib.php';
bx_user();
$GLOBALS['bx_conf']['verify'] = '0';
$f = $GLOBALS['T'] . '/lib-globals.json.gz';
bx_restore( $f );
$diff = [];
foreach ( bx_backup_read( $f ) as $k => $v ) {
	$o = preg_replace( '/^option:/', '', $k );
	wp_cache_delete( $o, 'options' ); wp_cache_delete( 'alloptions', 'options' );
	if ( wp_json_encode( get_option( $o, null ) ) !== wp_json_encode( $v ) ) { $diff[] = $o; }
}
t_ok( ! $diff, 'library: shared design data is back exactly as before' . ( $diff ? ' (differs: ' . implode( ', ', $diff ) . ')' : '' ) );
