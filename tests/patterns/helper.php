<?php
/* Helper for tests/patterns/run.sh: page <title> | attach <template> <page> | html <post-or-url> <needle> | match <post-or-url> <regex> | classes | cleanup <class-list-file> */
require_once dirname( __DIR__, 2 ) . '/scripts/bx.php';
$a = bx_args( $args ?? [] );
bx_user();
switch ( $a[0] ?? '' ) {
	case 'page':
		$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'bx selftest ' . ( $a[1] ?? 'pattern' ) ] );
		update_post_meta( $id, '_bricks_editor_mode', 'bricks' );
		echo "$id " . get_permalink( $id ) . "\n"; break;
	case 'attach':
		update_post_meta( (int) $a[1], '_bricks_template_settings', wp_slash( array_merge( (array) get_post_meta( (int) $a[1], '_bricks_template_settings', true ), [ 'templateConditions' => [ [ 'id' => 'bxtst1', 'main' => 'ids', 'ids' => [ (int) $a[2] ] ] ] ] ) ) );
		wp_update_post( [ 'ID' => (int) $a[1], 'post_status' => 'publish' ] );
		echo "attached\n"; break;
	case 'html':
		$r = wp_remote_get( add_query_arg( 'bxv', time(), $a[1] ), [ 'sslverify' => false, 'timeout' => 45 ] );
		echo strpos( wp_remote_retrieve_body( $r ), $a[2] ) !== false ? "FOUND\n" : "MISSING\n"; break;
	case 'match':   /* match <post-or-url> <regex>: FOUND when the fetched HTML matches */
		$r = wp_remote_get( add_query_arg( 'bxv', time(), $a[1] ), [ 'sslverify' => false, 'timeout' => 45 ] );
		echo preg_match( '#' . str_replace( '#', '\\#', $a[2] ) . '#s', wp_remote_retrieve_body( $r ) ) ? "FOUND\n" : "MISSING\n"; break;
	case 'classes':
		echo implode( ',', array_column( array_filter( (array) get_option( 'bricks_global_classes', [] ), fn( $c ) => strpos( $c['name'], 'bxp-' ) === 0 ), 'name' ) ), "\n"; break;
	case 'cleanup':
		foreach ( get_posts( [ 'post_type' => [ 'page', 'bricks_template' ], 'post_status' => 'any', 'numberposts' => -1, 's' => 'bx selftest' ] ) as $p ) { if ( strpos( $p->post_title, 'bx selftest' ) === 0 ) { wp_delete_post( $p->ID, true ); } }
		$keep = array_filter( explode( ',', $a[1] ?? '' ) );
		$cls = (array) get_option( 'bricks_global_classes', [] );
		$after = array_values( array_filter( $cls, fn( $c ) => strpos( $c['name'], 'bxp-' ) !== 0 || in_array( $c['name'], $keep, true ) ) );
		if ( count( $after ) !== count( $cls ) ) { $GLOBALS['bx_conf']['verify'] = '0'; bx_save_classes( $after ); }
		echo "cleaned\n"; break;
}
