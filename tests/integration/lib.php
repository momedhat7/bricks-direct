<?php
/* Shared by the integration scenarios: loads bx.php, the throwaway post and a PASS/FAIL printer. */
require_once dirname( __DIR__, 2 ) . '/scripts/bx.php';
$GLOBALS['T'] = getenv( 'BX_TEST_DIR' ) ?: sys_get_temp_dir() . '/bx-test';
function t_ok( $cond, $msg ) { echo ( $cond ? 'PASS ' : 'FAIL ' ), $msg, "\n"; return $cond; }
function t_post() { return (int) file_get_contents( $GLOBALS['T'] . '/post' ); }
function t_ids() { return json_decode( file_get_contents( $GLOBALS['T'] . '/ids.json' ), true ); }
function t_meta( $id, $key ) { wp_cache_delete( $id, 'post_meta' ); return get_post_meta( $id, $key, true ); }
