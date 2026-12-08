<?php
/* Recipes, run in-process with their own $args. Unique bx-selftest tokens keep the sitewide ones away from real content. */
require __DIR__ . '/lib.php';
$R = dirname( __DIR__, 2 ) . '/recipes';
$runr = function ( $file, array $argv ) use ( $R ) { $GLOBALS['bx_conf'] = [ 'verify' => '0' ]; $args = $argv; ob_start(); include "$R/$file"; return ob_get_clean(); };
bx_user();
$p = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'bx selftest recipes' ] );
update_post_meta( $p, '_bricks_editor_mode', 'bricks' );
$st = [ '_padding' => [ 'top' => '12px' ], '_background' => [ 'color' => [ 'hex' => '#123456' ] ] ];
$els = []; $sec = bx_add( $els, 0, [ 'name' => 'section', 'children' => [
	[ 'name' => 'div', 'settings' => $st + [ '_cssId' => 'bx-selftest-card' ], 'children' => [ [ 'name' => 'text-basic', 'settings' => [ 'text' => 'bx-selftest-token-111 https://old.bx-selftest.example/x' ] ] ] ],
	[ 'name' => 'div', 'settings' => $st ],
	[ 'name' => 'div', 'settings' => [ '_padding' => [ 'top' => '99px' ] ] ],
] ] );
$GLOBALS['bx_conf'] = [ 'verify' => '0' ]; bx_save( $p, 'content', $els );
/* extract-class */
$out = $runr( 'extract-class.php', [ (string) $p, '#bx-selftest-card', 'bx-selftest-card' ] );
$els = t_meta( $p, '_bricks_page_content_2' );
$cls = array_values( array_filter( get_option( 'bricks_global_classes' ), fn( $c ) => $c['name'] === 'bx-selftest-card' ) );
$with = array_filter( $els, fn( $e ) => in_array( $cls[0]['id'] ?? '-', (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ), true ) );
t_ok( $cls && count( $with ) === 2 && ! array_filter( $with, fn( $e ) => isset( $e['settings']['_padding'] ) ), 'extract-class: class created, applied to both identical elements, their own copies removed' );
t_ok( (bool) array_filter( $els, fn( $e ) => ( $e['settings']['_padding']['top'] ?? '' ) === '99px' ), 'extract-class: a differently styled element is left alone' );
/* replace: preview, then apply */
$out = $runr( 'replace.php', [ 'bx-selftest-token-111', 'bx-selftest-token-222' ] );
t_ok( strpos( $out, 'Preview only' ) !== false && bx_find( t_meta( $p, '_bricks_page_content_2' ), 'bx-selftest-token-111' ), 'replace: previews by default and writes nothing' );
$out = $runr( 'replace.php', [ 'bx-selftest-token-111', 'bx-selftest-token-222', 'apply=1' ] );
t_ok( bx_find( t_meta( $p, '_bricks_page_content_2' ), 'bx-selftest-token-222' ) && ! bx_find( t_meta( $p, '_bricks_page_content_2' ), 'bx-selftest-token-111' ), 'replace: apply=1 writes it' );
$out = $runr( 'replace.php', [ 'https://old.bx-selftest.example', 'https://new.bx-selftest.example', 'apply=1' ] );
t_ok( bx_find( t_meta( $p, '_bricks_page_content_2' ), 'new.bx-selftest.example' ) !== [], 'replace: URLs' );
/* copy-section */
$q = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'bx selftest recipes target' ] );
update_post_meta( $q, '_bricks_editor_mode', 'bricks' );
$out = $runr( 'copy-section.php', [ (string) $p, '#bx-selftest-card', (string) $q ] );
$c = t_meta( $q, '_bricks_page_content_2' );
t_ok( is_array( $c ) && count( $c ) === 2 && bx_check( $c ) === [] && bx_find( $c, '#bx-selftest-card-copy' ), 'copy-section: subtree copied with fresh ids and a unique css id' );
$out = $runr( 'copy-section.php', [ (string) $p, '#bx-selftest-card', (string) $q ] );
t_ok( strpos( $out, 'already copied' ) !== false && count( t_meta( $q, '_bricks_page_content_2' ) ) === 2, 'copy-section: running it again adds nothing' );
/* clone-template */
$out = $runr( 'clone-template.php', [ (string) $p, 'bx selftest clone' ] );
$cl = get_posts( [ 'post_type' => 'page', 'title' => 'bx selftest clone', 'post_status' => 'any', 'numberposts' => 1 ] )[0] ?? null;
t_ok( $cl && serialize( get_post_meta( $cl->ID, '_bricks_page_content_2', true ) ) === serialize( t_meta( $p, '_bricks_page_content_2' ) ), 'clone-template: draft copy with the same content' );
/* unused-classes */
$out = $runr( 'unused-classes.php', [] );
t_ok( strpos( $out, 'global classes look unused' ) !== false && strpos( $out, 'bx-selftest-card' ) === false, 'unused-classes: a class in use is not listed' );
