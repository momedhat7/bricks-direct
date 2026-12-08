<?php
/**
 * Duplicate a page or Bricks template as a draft, without template conditions, so the copy renders nowhere until
 * you give it conditions. A safe way to try a new header, footer or layout.
 *
 *   bricks run recipes/clone-template.php <post> "<new title>" [dry=1]
 *
 * Copies every Bricks area, the page settings, the template type and the template settings (conditions removed).
 * Element ids stay the same (they are per post), so page-settings CSS that targets #brxe-<id> keeps working.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
if ( count( $a ) < 2 ) { bx_die( 'usage: clone-template.php <post> "<new title>"' ); }
[ $src, $title ] = [ (int) $a[0], $a[1] ];
$p = get_post( $src ) ?: bx_die( "no post $src" );
bx_user();
if ( $dup = get_posts( [ 'post_type' => $p->post_type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] ) ) { bx_log( "\"$title\" already exists (post {$dup[0]}); nothing done" ); return; }
if ( bx_flag( 'dry' ) ) { bx_log( "DRY RUN: would create a draft {$p->post_type} \"$title\" from post $src" ); return; }
bx_guard_write( "clone of post $src" );
$id = wp_insert_post( [ 'post_type' => $p->post_type, 'post_status' => 'draft', 'post_title' => $title ], true );
if ( is_wp_error( $id ) ) { bx_die( $id->get_error_message() ); }
foreach ( [ '_bricks_editor_mode', '_bricks_template_type' ] as $k ) { if ( metadata_exists( 'post', $src, $k ) ) { update_post_meta( $id, $k, get_post_meta( $src, $k, true ) ); } }
$ts = get_post_meta( $src, '_bricks_template_settings', true );
if ( is_array( $ts ) ) { unset( $ts['templateConditions'] ); update_post_meta( $id, '_bricks_template_settings', wp_slash( $ts ) ); }
$GLOBALS['bx_conf']['verify'] = '0';
foreach ( [ 'content', 'header', 'footer' ] as $area ) { $els = bx_get( $src, $area ); if ( $els ) { bx_get( $id, $area ); bx_save( $id, $area, $els ); } }
$ps = get_post_meta( $src, '_bricks_page_settings', true );
if ( is_array( $ps ) && $ps ) { bx_save_settings( $id, $ps ); }
bx_log( "created draft post $id \"$title\" (no template conditions: it renders nowhere until you add some)" );
