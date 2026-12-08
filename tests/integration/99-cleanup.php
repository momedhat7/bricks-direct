<?php
/* Removes every throwaway post and push-test backup option. */
require __DIR__ . '/lib.php';
$n = 0;
foreach ( get_posts( [ 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 's' => 'bx selftest' ] ) as $p ) { if ( strpos( $p->post_title, 'bx selftest' ) === 0 ) { wp_delete_post( $p->ID, true ); $n++; } }
bx_user();
$cls = (array) get_option( 'bricks_global_classes', [] );
$keep = array_values( array_filter( $cls, fn( $c ) => strpos( $c['name'] ?? '', 'bx-selftest' ) !== 0 ) );
if ( count( $keep ) !== count( $cls ) ) { $GLOBALS['bx_conf']['verify'] = '0'; bx_save_classes( $keep ); }
global $wpdb; $o = $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bx-selftest%'" );
t_ok( ! get_posts( [ 'post_type' => 'any', 'post_status' => 'any', 's' => 'bx selftest', 'numberposts' => 1 ] ), "cleanup: $n throwaway posts deleted" );
