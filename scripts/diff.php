<?php
/**
 * What changed, in words.
 *
 *   diff.php <backup.json.gz> [key ...]     every value in a bx_backup file against the database now
 *   diff.php revision <revision-id>         a WordPress revision of a Bricks post against the post now
 *
 * Keys look like post:120:_bricks_page_content_2 or option:bricks_global_classes.
 */
require_once __DIR__ . '/bx.php';
$a = bx_args( $args ?? [] );
if ( ! $a ) { bx_die( 'usage: diff.php <backup.json.gz> [key ...] | diff.php revision <id>' ); }

if ( $a[0] === 'revision' ) {
	$rev = get_post( (int) ( $a[1] ?? 0 ) );
	if ( ! $rev || $rev->post_type !== 'revision' ) { bx_die( 'no revision ' . ( $a[1] ?? '' ) ); }
	foreach ( [ 'content', 'header', 'footer', 'settings' ] as $area ) {
		$old = get_post_meta( $rev->ID, bx_key( $area ), true ); $now = get_post_meta( $rev->post_parent, bx_key( $area ), true );
		if ( ! $old && ! $now ) { continue; }
		$d = bx_diff( $old ?: [], $now ?: [] );
		bx_log( "post {$rev->post_parent} $area since revision {$rev->ID} ({$rev->post_date}): " . ( $d ? count( $d ) . ' changes' : 'no change' ) );
		bx_print_diff( $d, 200 );
	}
	return;
}

if ( ! file_exists( $a[0] ) ) { bx_die( "no file {$a[0]}" ); }
$only = array_slice( $a, 1 );
foreach ( bx_backup_read( $a[0] ) as $k => $then ) {
	if ( $only && ! in_array( $k, $only, true ) ) { continue; }
	if ( preg_match( '/^post:(\d+):(.+)$/', $k, $m ) ) { $rows = get_post_meta( (int) $m[1], $m[2] ); $now = $rows ? $rows[0] : null; $label = get_the_title( (int) $m[1] ) . " ($k)"; }
	else { $now = get_option( substr( $k, 7 ), null ); $label = $k; }
	$d = bx_diff( $then ?? [], $now ?? [] );
	bx_log( "$label: " . ( $d ? count( $d ) . ' changes since the backup' : 'no change' ) );
	bx_print_diff( $d, 200 );
}
