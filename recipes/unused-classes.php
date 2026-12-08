<?php
/**
 * Global classes that nothing uses: no element on any page or template, no component, and no custom CSS,
 * theme style, page setting or Bricks setting mentions them.
 *
 *   bricks run recipes/unused-classes.php                 list them
 *   bricks run recipes/unused-classes.php delete=1 [dry=1] remove them (back up first; Bricks 2.5 also keeps global revisions)
 *
 * Classes used only by JavaScript, PHP templates or other plugins can look unused here. On Bricks 2.5 compare with
 * the get-global-class-usage ability before deleting.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$delete = in_array( 'delete=1', $args ?? [], true );
$classes = bx_option( 'bricks_global_classes' );
$used = []; $text = '';
global $wpdb;
$rows = $wpdb->get_results( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2','_bricks_page_settings') AND p.post_type <> 'revision' AND p.post_status <> 'trash'" );
$scan = function ( $els ) use ( &$used, &$text ) {
	foreach ( (array) $els as $e ) {
		if ( ! is_array( $e ) ) { continue; }
		foreach ( (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ) as $c ) { $used[ $c ] = true; }
		$text .= ' ' . ( $e['settings']['_cssClasses'] ?? '' ) . ' ' . ( $e['settings']['_cssCustom'] ?? '' ) . ' ' . ( is_string( $e['settings']['cssCode'] ?? null ) ? $e['settings']['cssCode'] : '' );
	}
};
foreach ( $rows as $r ) {
	$v = get_post_meta( $r->post_id, $r->meta_key, true );
	$r->meta_key === '_bricks_page_settings' ? $text .= ' ' . bx_json( $v ) : $scan( $v );
}
foreach ( (array) get_option( 'bricks_components', [] ) as $c ) { $scan( $c['elements'] ?? [] ); }
$text .= ' ' . bx_json( get_option( 'bricks_theme_styles', [] ) ) . ' ' . bx_json( get_option( 'bricks_global_settings', [] ) );
foreach ( $classes as $c ) { $text .= ' ' . bx_json( $c['settings']['_cssCustom'] ?? '' ); }
$unused = array_values( array_filter( $classes, fn( $c ) => empty( $used[ $c['id'] ] ) && ! preg_match( '/(?<![\w-])\.?' . preg_quote( $c['name'], '/' ) . '(?![\w-])/', $text ) ) );
bx_log( count( $unused ) . ' of ' . count( $classes ) . ' global classes look unused' );
foreach ( $unused as $c ) { bx_log( sprintf( '  %-8s %s', $c['id'], $c['name'] ) ); }
if ( $delete && $unused ) {
	$ids = array_column( $unused, 'id' );
	bx_save_classes( array_values( array_filter( $classes, fn( $c ) => ! in_array( $c['id'], $ids, true ) ) ) );
}
