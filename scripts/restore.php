<?php
/**
 * Put back what a bx_backup file holds, through the same safe writes as bx_save (diff, revision, read-back, verify).
 *
 *   restore.php <backup.json.gz> [key ...] [dry=1] [confirm=production]
 *
 * Run diff.php on the same file first to see what will change.
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( ! $a || ! file_exists( $a[0] ) ) { bx_die( 'usage: restore.php <backup.json.gz> [key ...]' ); }
bx_user();
bx_restore( $a[0], array_slice( $a, 1 ) );
