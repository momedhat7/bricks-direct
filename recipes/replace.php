<?php
/**
 * Replace text or URLs everywhere Bricks stores them: every page and template (elements and page settings),
 * global classes, theme styles and components. Also handles values stored as JSON strings inside settings
 * (escaped slashes), which plain search-replace tools miss.
 *
 *   bricks run recipes/replace.php "<search>" "<replace>"            preview: prints every change, writes nothing
 *   bricks run recipes/replace.php "<search>" "<replace>" apply=1    write the changes
 *   bricks run recipes/replace.php pairs=/path/pairs.json [apply=1]  pairs.json: {"old": "new", ...} (a rebrand map)
 *
 * A sitewide change is previewed by default; nothing is written without apply=1.
 * Matching is exact and case-sensitive. Colours: list each spelling you use (#49051F and #49051f).
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$pairs = [];
foreach ( $a as $x ) { if ( strpos( $x, 'pairs=' ) === 0 ) { $pairs = json_decode( file_get_contents( substr( $x, 6 ) ), true ) ?: bx_die( 'pairs file is not a JSON object' ); } }
$a = array_values( array_filter( $a, fn( $x ) => strpos( $x, 'pairs=' ) !== 0 && $x !== 'apply=1' ) );
if ( ! $pairs ) { if ( count( $a ) < 2 || $a[0] === '' ) { bx_die( 'usage: replace.php "<search>" "<replace>" | replace.php pairs=file.json' ); } $pairs = [ $a[0] => $a[1] ]; }
if ( ! in_array( 'apply=1', $args ?? [], true ) ) { $GLOBALS['bx_conf']['dry'] = '1'; }
$a = array_values( array_diff( $a, [ 'apply=1' ] ) );
bx_user();
/* each pair also in its JSON-escaped form, for values like Splide options stored as JSON strings */
$all = [];
foreach ( $pairs as $s => $r ) { $all[ $s ] = $r; $es = trim( json_encode( $s ), '"' ); if ( $es !== $s ) { $all[ $es ] = trim( json_encode( $r ), '"' ); } }
$walk = function ( $v ) use ( &$walk, $all ) {
	if ( is_string( $v ) ) { return strtr( $v, $all ); }
	if ( is_array( $v ) ) { foreach ( $v as $k => $x ) { $v[ $k ] = $walk( $x ); } }
	return $v;
};
$total = 0;
global $wpdb;
$rows = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2','_bricks_page_settings') AND p.post_type <> 'revision' AND p.post_status <> 'trash' ORDER BY m.post_id" );
foreach ( $rows as $r ) {
	$area = bx_area( $r->meta_key );
	$old = bx_get( (int) $r->post_id, $area );
	if ( ! $old ) { continue; }
	$new = $walk( $old );
	if ( $new === $old ) { continue; }
	$total++;
	$area === 'settings' ? bx_save_settings( (int) $r->post_id, $new ) : bx_save( (int) $r->post_id, $area, $new );
}
foreach ( [ 'bricks_global_classes', 'bricks_theme_styles', 'bricks_components', 'bricks_global_variables', 'bricks_color_palette' ] as $o ) {
	$old = bx_option( $o ); $new = $walk( $old );
	if ( $new !== $old ) { $total++; $o === 'bricks_global_classes' ? bx_save_classes( $new ) : bx_save_option( $o, $new ); }
}
bx_log( $total ? "$total place" . ( $total === 1 ? '' : 's' ) . ( bx_flag( 'dry' ) ? ' would change. Preview only: run again with apply=1 to write.' : ' changed' ) : 'nothing matched' );
