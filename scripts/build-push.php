<?php
/**
 * Packages Bricks changes made on a dev copy as a one-time plugin for the target site (staging or live).
 *
 *   wp eval-file build-push.php <backup.json.gz> <out-dir> <slug> <target-url> [<dev-host> <target-host>] [only=keys] [add=ids]
 *
 *   backup.json.gz  written by bx_backup() before the work: the "base" (what the target should still have)
 *   out-dir         where <slug>/ and <slug>.zip go
 *   slug            plugin folder, Tools page and WP-CLI command name, e.g. acme-update-4
 *   target-url      home URL of the target; the plugin refuses to run anywhere else
 *   dev/target host replaced in every string of base and new, e.g. acme.local acme.com
 *   only=           limit to some backup keys, e.g. post:120:_bricks_page_content_2,option:bricks_global_classes
 *   add=            ids of pages or templates created on the dev copy (not in the backup); the plugin creates them
 *
 * Posts are matched on the target by id, then by post type + slug, so differing ids are fine. Post ids inside
 * template conditions, internal links and Template elements are translated on the target.
 */
require_once __DIR__ . '/bx.php';
require_once __DIR__ . '/merge.php';   /* BX_Merge_v1::signed() */
$a = bx_args( $args ?? [] );
$only = bx_conf( 'only' ) ? explode( ',', bx_conf( 'only' ) ) : [];
$add = bx_conf( 'add' ) ? array_map( 'intval', explode( ',', bx_conf( 'add' ) ) ) : [];
if ( count( $a ) < 4 ) { bx_die( 'usage: wp eval-file build-push.php <backup.json.gz> <out-dir> <slug> <target-url> [<dev-host> <target-host>] [only=keys] [add=ids]' ); }
[ $bk, $out, $slug, $target ] = $a;
$from = $a[4] ?? null; $to = $a[5] ?? null;
if ( ! preg_match( '/^[a-z][a-z0-9-]{2,40}$/', $slug ) ) { bx_die( 'slug: lowercase letters, digits and hyphens, starting with a letter' ); }
if ( ! file_exists( $bk ) ) { bx_die( "no backup at $bk" ); }

$swap = function ( $v ) use ( &$swap, $from, $to ) {
	if ( ! $from ) { return $v; }
	if ( is_string( $v ) ) { return str_replace( $from, $to, $v ); }
	if ( is_array( $v ) ) { $o = []; foreach ( $v as $k => $x ) { $o[ is_string( $k ) ? str_replace( $from, $to, $k ) : $k ] = $swap( $x ); } return $o; }
	return $v;
};
/* post ids a value refers to: template conditions, internal links, Template elements */
$refs = function ( $v ) use ( &$refs ) {
	$o = [];
	if ( ! is_array( $v ) ) { return $o; }
	if ( ( $v['main'] ?? '' ) === 'ids' && isset( $v['ids'] ) && is_array( $v['ids'] ) ) { $o = array_merge( $o, $v['ids'] ); }
	if ( ( $v['type'] ?? '' ) === 'internal' && isset( $v['postId'] ) && is_numeric( $v['postId'] ) ) { $o[] = $v['postId']; }
	if ( ( $v['name'] ?? '' ) === 'template' && isset( $v['settings']['template'] ) && is_numeric( $v['settings']['template'] ) ) { $o[] = $v['settings']['template']; }
	foreach ( $v as $x ) { if ( is_array( $x ) ) { $o = array_merge( $o, $refs( $x ) ); } }
	return $o;
};
$describe = function ( $id, $new = false ) {
	$p = get_post( (int) $id );
	if ( ! $p ) { return null; }
	return [ 'type' => $p->post_type, 'slug' => $p->post_name, 'title' => $p->post_title, 'status' => $p->post_status, 'menu_order' => $p->menu_order, 'new' => $new ];
};

$base_all = bx_backup_read( $bk );
foreach ( $add as $id ) {
	if ( ! get_post( $id ) ) { bx_die( "add: no post $id here" ); }
	foreach ( [ '_bricks_page_content_2', '_bricks_page_header_2', '_bricks_page_footer_2', '_bricks_page_settings', '_bricks_template_type', '_bricks_template_settings', '_bricks_editor_mode' ] as $k ) {
		if ( metadata_exists( 'post', $id, $k ) && ! array_key_exists( "post:$id:$k", $base_all ) ) { $base_all[ "post:$id:$k" ] = null; }
	}
}

$items = []; $lines = []; $posts = []; $mentioned = [];
foreach ( $base_all as $key => $base ) {
	if ( $only && ! in_array( $key, $only, true ) ) { continue; }
	if ( preg_match( '/^post:(\d+):(.+)$/', $key, $m ) ) {
		$rows = get_post_meta( (int) $m[1], $m[2] ); $new = $rows ? $rows[0] : null;
		$label = get_the_title( (int) $m[1] ) . ' (' . $m[1] . ', ' . bx_area( $m[2] ) . ')';
		$posts[ $m[1] ] = $posts[ $m[1] ] ?? $describe( $m[1], in_array( (int) $m[1], $add, true ) );
	} else {
		$new = get_option( substr( $key, 7 ), null ); $label = substr( $key, 7 );
	}
	if ( serialize( $base ) === serialize( $new ) ) { $lines[] = "$label: no change, left out"; continue; }
	if ( is_array( $new ) && isset( $new[0]['id'] ) ) {
		$bi = array_column( (array) $base, null, 'id' ); $ni = array_column( $new, null, 'id' );
		$chg = count( array_filter( array_keys( array_intersect_key( $ni, $bi ) ), fn( $i ) => serialize( $bi[ $i ] ) !== serialize( $ni[ $i ] ) ) );
		$lines[] = "$label: " . count( array_diff_key( $ni, $bi ) ) . ' added, ' . count( array_diff_key( $bi, $ni ) ) . " removed, $chg changed";
		if ( isset( $new[0]['children'] ) && ( $p = bx_check_new( is_array( $base ) ? $base : [], $new ) ) ) { bx_die( "$label: the change broke the tree, not packaging it:\n- " . implode( "\n- ", $p ) ); }
	} else {
		$lines[] = "$label: " . ( $base === null ? 'new' : 'changed' );
	}
	$mentioned = array_merge( $mentioned, $refs( $new ), $refs( $base ) );
	$items[] = [ 'key' => $key, 'label' => $label, 'base' => $swap( $base ), 'new' => $swap( $new ) ];
}
if ( ! $items ) { bx_die( 'nothing changed since the backup; no package built' ); }
foreach ( array_unique( $mentioned ) as $id ) { if ( ! isset( $posts[ (string) $id ] ) && ( $d = $describe( $id, in_array( (int) $id, $add, true ) ) ) ) { $posts[ (string) $id ] = $d; } }
$posts = array_filter( $posts );

/* posts created after the backup that hold Bricks data but are not in add= : probably forgotten */
$since = gmdate( 'Y-m-d H:i:s', filemtime( $bk ) );
global $wpdb;
$recent = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE m.meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2') AND p.post_type NOT IN ('revision') AND p.post_status <> 'trash' AND p.post_date_gmt > %s", $since ) );
$forgotten = array_diff( array_map( 'intval', $recent ), $add, array_map( 'intval', array_keys( $posts ) ) );
foreach ( $forgotten as $id ) { bx_warn( "post $id (\"" . get_the_title( $id ) . "\") was created after the backup and is not in the package. Add it with add=$id if it belongs to this change." ); }

/* signed code travels with its signature, which Bricks made with THIS site's salts (wp_hash) */
$signed = BX_Merge_v1::signed( array_column( $items, 'new' ) );
if ( $signed ) {
	bx_warn( count( $signed ) . ' signed code block(s) in the package (' . implode( ', ', array_unique( array_column( $signed, 'what' ) ) ) . '). Bricks signatures use the WordPress salts, so on a target with other salts this code stops running until it is signed there. The plugin lists them before applying; afterwards run lint on the target pages and have an admin do Bricks > Settings > Custom code: Code review, then sign. For code-heavy templates or components, Bricks\' own Global Import / Export (2.5) re-signs on import.' );
}

$json = bx_json( [ 'version' => 2, 'built' => gmdate( 'c' ), 'from' => home_url(), 'summary' => implode( '. ', $lines ) . '.', 'posts' => $posts, 'items' => $items ] );
if ( $from && strpos( $to, $from ) === false && strpos( bx_json( $items ), $from ) !== false ) { bx_die( "the payload still mentions $from after the swap" ); }   /* items only: the 'from' field names the dev site on purpose */
$dir = rtrim( $out, '/' ) . "/$slug";
if ( ! is_dir( $dir ) && ! mkdir( $dir, 0755, true ) ) { bx_die( "cannot create $dir" ); }
file_put_contents( "$dir/payload.json.gz", gzencode( $json, 9 ) );

$title = ucwords( str_replace( '-', ' ', $slug ) );
$class = 'BX_Push_' . str_replace( '-', '_', $slug );
$code = file_get_contents( dirname( __DIR__ ) . '/assets/push-plugin.php' );
$code = str_replace( [ 'BX_PUSH_CLASS', '__SLUG__', '__TARGET__', '__TITLE__' ], [ $class, $slug, untrailingslashit( $target ), $title ], $code );
file_put_contents( "$dir/$slug.php", $code );
copy( __DIR__ . '/merge.php', "$dir/merge.php" );

$zip = new ZipArchive();
$zf = rtrim( $out, '/' ) . "/$slug.zip";
if ( $zip->open( $zf, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) { bx_die( "cannot write $zf" ); }
foreach ( [ "$slug.php", 'merge.php', 'payload.json.gz' ] as $f ) { $zip->addFile( "$dir/$f", "$slug/$f" ); }
$zip->close();

foreach ( $lines as $l ) { bx_log( $l ); }
$new_posts = array_filter( $posts, fn( $p ) => $p['new'] );
if ( $new_posts ) { bx_log( 'new on the target: ' . implode( ', ', array_map( fn( $p ) => "{$p['type']} \"{$p['title']}\"", $new_posts ) ) ); }
bx_log( "package: $zf (" . round( filesize( $zf ) / 1024 ) . ' KB). Upload it on ' . untrailingslashit( $target ) . " under Plugins > Add New > Upload, activate, then Tools > $title." );
