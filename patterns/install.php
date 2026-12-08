<?php
/**
 * Install a verified section pattern, built with global classes and native controls so it stays editable in Bricks.
 *
 *   bricks pattern list
 *   bricks pattern <name> <post> [parent: id | #css-id | 0] [at: first | before:<id> | after:<id>] [dry=1]
 *   bricks pattern <name> new ["Template title"]          create a draft Bricks template of the pattern's type (no conditions)
 *   bricks pattern <name> clipboard <file.json>           clipboard JSON with its classes, to paste in the builder (writes nothing)
 *
 * Classes are created only when missing (by name, prefix bxp-); existing ones are reused untouched, so a site's tweaks
 * survive re-installs. A hero's h1 becomes h2 when the page already has an h1.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
if ( ! function_exists( 'bxp_v' ) ) {
	require_once __DIR__ . '/_base.php';
	foreach ( glob( __DIR__ . '/*.php' ) as $f ) { if ( ! in_array( basename( $f ), [ '_base.php', 'install.php' ], true ) ) { require_once $f; } }
}
bx_need_bricks();
$a = bx_args( $args ?? [] );
$name = $a[0] ?? 'list';
if ( $name === 'list' ) {
	foreach ( bx_pattern( '*' ) as $n => $p ) { bx_log( sprintf( '%-18s %-8s %s', $n, $p['type'], $p['description'] ) ); }
	return;
}
$p = bx_pattern( $name ) ?? bx_die( "no pattern $name (bricks pattern list)" );
$mode = $a[1] ?? bx_die( 'usage: pattern <name> <post> | new ["title"] | clipboard <file>' );
bx_user();

/* classes the spec uses, resolved to ids (created when missing) */
$spec = ( $p['build'] )();
/* label wrappers and text roles from their class, as Bricks' wireframes label ~80% of elements, so the structure panel reads well */
$label = function ( $node ) use ( &$label ) {
	$c = (string) ( ( $node['settings']['_cssGlobalClasses'] ?? [] )[0] ?? '' );
	if ( empty( $node['label'] ) && $c !== '' && in_array( $node['name'] ?? '', [ 'section', 'container', 'block', 'div', 'text-basic' ], true ) ) {
		$part = strpos( $c, '__' ) !== false ? substr( $c, strpos( $c, '__' ) + 2 ) : preg_replace( '/^bxp-/', '', $c );
		$node['label'] = ucfirst( str_replace( [ '-', 'lead' ], [ ' ', 'lede' ], $part ) );
	}
	foreach ( $node['children'] ?? [] as $k => $ch ) { $node['children'][ $k ] = $label( $ch ); }
	return $node;
};
$spec = $label( $spec );
$defs = array_merge( bxp_common_classes(), $p['extra_classes'] ?? [], $p['classes'] ?? [] );
$used = [];
$collect = function ( $node ) use ( &$collect, &$used ) { foreach ( (array) ( $node['settings']['_cssGlobalClasses'] ?? [] ) as $c ) { $used[ $c ] = true; } foreach ( $node['children'] ?? [] as $c ) { $collect( $c ); } };
$collect( $spec );
$classes = bx_option( 'bricks_global_classes' );
$by_name = array_column( $classes, null, 'name' );
$taken = array_fill_keys( array_column( $classes, 'id' ), true );
$ids = []; $new_classes = [];
foreach ( array_keys( $used ) as $cn ) {
	if ( isset( $by_name[ $cn ] ) ) { $ids[ $cn ] = $by_name[ $cn ]['id']; continue; }
	if ( ! isset( $defs[ $cn ] ) ) { bx_die( "pattern $name uses class $cn but does not define it" ); }
	$c = [ 'id' => bx_new_id( $taken ), 'name' => $cn, 'settings' => $defs[ $cn ], 'modified' => time(), 'user_id' => get_current_user_id() ];
	$new_classes[] = $c; $ids[ $cn ] = $c['id'];
}
$map = function ( $node ) use ( &$map, $ids ) {
	if ( isset( $node['settings']['_cssGlobalClasses'] ) ) { $node['settings']['_cssGlobalClasses'] = array_map( fn( $c ) => $ids[ $c ], $node['settings']['_cssGlobalClasses'] ); }
	foreach ( $node['children'] ?? [] as $k => $c ) { $node['children'][ $k ] = $map( $c ); }
	return $node;
};
$spec = $map( $spec );

if ( $mode === 'clipboard' ) {
	$file = $a[2] ?? bx_die( 'usage: pattern <name> clipboard <file.json>' );
	$taken2 = [];
	$els = bx_build( $spec, 0, $taken2 );
	$cls = array_values( array_filter( array_merge( $classes, $new_classes ), fn( $c ) => in_array( $c['id'], $ids, true ) ) );
	file_put_contents( $file, bx_json( [ 'content' => $els, 'source' => 'bricksCopiedElements', 'sourceUrl' => home_url(), 'version' => BRICKS_VERSION, 'globalClasses' => $cls ], true ) );
	bx_log( "wrote $file: " . count( $els ) . ' elements, ' . count( $cls ) . ' classes. Copy its contents and paste onto the Bricks canvas.' );
	return;
}

/* validate the target before writing anything (classes included) */
if ( $mode !== 'new' ) {
	if ( ! is_numeric( $mode ) || ! get_post( (int) $mode ) ) { bx_die( "no post $mode (use a post id, new, or clipboard)" ); }
	if ( $p['type'] !== 'section' ) { bx_die( "$name is a {$p['type']} template: use  pattern $name new" ); }
}
if ( $new_classes ) { bx_save_classes( array_merge( $classes, $new_classes ) ); }
if ( bx_flag( 'dry' ) ) { bx_log( "DRY RUN: pattern $name not inserted" ); return; }

if ( $mode === 'new' ) {
	$type = $p['type'] === 'section' ? 'section' : $p['type'];
	$title = $a[2] ?? ( $p['title'] . ' (pattern)' );
	bx_guard_write( "new template $title" );
	$tid = wp_insert_post( [ 'post_type' => 'bricks_template', 'post_status' => 'draft', 'post_title' => $title ], true );
	if ( is_wp_error( $tid ) ) { bx_die( $tid->get_error_message() ); }
	update_post_meta( $tid, '_bricks_template_type', $type );
	update_post_meta( $tid, '_bricks_editor_mode', 'bricks' );
	update_post_meta( $tid, '_bricks_template_settings', wp_slash( $p['template_settings'] ?? [] ) );
	$area = in_array( $type, [ 'header', 'footer' ], true ) ? $type : 'content';
	$els = bx_get( $tid, $area );
	bx_add( $els, 0, $spec );
	bx_save( $tid, $area, $els );
	bx_log( "created draft $type template $tid \"$title\". Add template conditions (and publish) for it to render." );
	return;
}

$post = (int) $mode;
$area = in_array( $t = get_post_meta( $post, '_bricks_template_type', true ), [ 'header', 'footer' ], true ) ? $t : 'content';
$els = bx_get( $post, $area );
if ( array_filter( $els, fn( $e ) => ( $e['label'] ?? '' ) === ( $spec['label'] ?? '' ) . ' (pattern)' ) ) { bx_log( "pattern $name is already on post $post" ); return; }
$spec['label'] = ( $spec['label'] ?? $p['title'] ) . ' (pattern)';
if ( $name === 'hero' && array_filter( $els, fn( $e ) => ( $e['settings']['tag'] ?? '' ) === 'h1' ) ) {
	$fix = function ( $n ) use ( &$fix ) { if ( ( $n['settings']['tag'] ?? '' ) === 'h1' ) { $n['settings']['tag'] = 'h2'; } foreach ( $n['children'] ?? [] as $k => $c ) { $n['children'][ $k ] = $fix( $c ); } return $n; };
	$spec = $fix( $spec );
	bx_log( 'the page already has an h1, so the hero title is an h2' );
}
$parent_q = $a[2] ?? '0';
$parent = $parent_q === '0' ? 0 : ( bx_find( $els, $parent_q )[0] ?? bx_die( "no parent $parent_q on post $post" ) );
$root = bx_add( $els, $parent, $spec, isset( $a[3] ) ? ( is_numeric( $a[3] ) ? (int) $a[3] : $a[3] ) : null );
bx_save( $post, $area, $els );
bx_log( "pattern $name added to post $post as $root" );
