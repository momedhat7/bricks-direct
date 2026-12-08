<?php
/**
 * Bricks' own template library (Wireframes and Design sets) without the builder.
 *
 *   library.php list [wireframes|design-sets|all] [words…]      e.g. list wireframes hero
 *   library.php show <name> [source] [bundle=<slug>]               outline, classes, variables and what this site lacks
 *   library.php insert <name> <post> [position=end|start|replace|before|after|append|prepend] [anchor=<element id>]
 *                      [area=content|header|footer] [assets=missing|none] [images=0|1] [route=auto|ability|direct] [bundle=<slug>]
 *   library.php refresh                                            drop the cached library data
 *
 * Data comes from Bricks' own loader (Templates::get_remote_templates_data), exactly what the builder's Browser requests,
 * so it needs an active Bricks license on this site. It is cached for 12 hours in a transient.
 *
 * insert, route=ability (the default when abilities are on): runs bricks/insert-remote-template, which imports missing
 *   classes, variables and palettes with rollback and gives the target a revision. bx guards run first (live site,
 *   open builder, 2.5 draft).
 * insert, route=direct: the same "missing" semantics in bx.php. A class whose name already exists on the site is reused
 *   (the site's styles win), missing classes, variables (with categories) and palettes are added, images become Bricks
 *   placeholders unless images=1, ids are fresh, and the page is saved by bx_save with every guard. dry=1 prints the plan.
 *   Theme styles are never imported here; use route=ability with assets=all, or the builder, for that.
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$cmd = $a[0] ?? 'list';
bx_user();

function bxl_sources( $s ) { return $s === 'all' || $s === '' ? [ 'wireframes', 'design-sets' ] : [ $s ]; }
function bxl_data( $src ) {
	$key = 'bx_library_' . md5( $src );
	$d = get_transient( $key );
	if ( is_array( $d ) && ! empty( $d['templates'] ) ) { return $d; }
	if ( ! class_exists( '\Bricks\Templates' ) || ! method_exists( '\Bricks\Templates', 'get_remote_templates_data' ) ) { bx_die( 'this Bricks version has no remote template loader' ); }
	$prev = $_POST['templateSource'] ?? null;
	$_POST['templateSource'] = $src;
	$d = \Bricks\Templates::get_remote_templates_data();
	if ( $prev === null ) { unset( $_POST['templateSource'] ); } else { $_POST['templateSource'] = $prev; }
	if ( ! is_array( $d ) || ! empty( $d['error'] ) || empty( $d['templates'] ) ) { bx_die( "could not load the $src library: " . ( is_array( $d ) ? ( $d['error'] ?? 'empty response' ) : 'no data' ) . ' (it needs an active Bricks license on this site)' ); }
	set_transient( $key, $d, 12 * HOUR_IN_SECONDS );
	return $d;
}
function bxl_elements( array $t, $area = null ) {
	$area = $area ?: ( in_array( $t['type'] ?? '', [ 'header', 'footer' ], true ) ? $t['type'] : 'content' );
	$els = $t[ $area ] ?? ( $t['content'] ?? ( $t['header'] ?? ( $t['footer'] ?? [] ) ) );
	return array_values( is_array( $els ) ? $els : [] );
}
function bxl_find( $name, $src, $bundle = '' ) {
	$hits = [];
	foreach ( bxl_sources( $src ) as $s ) {
		$d = bxl_data( $s );
		foreach ( $d['templates'] as $t ) {
			if ( $bundle && ! in_array( $bundle, (array) ( $t['bundles'] ?? [] ), true ) ) { continue; }
			if ( $t['name'] === $name || strcasecmp( $t['title'], $name ) === 0 || (string) $t['id'] === (string) $name ) { $hits[] = [ $s, $t, $d ]; }
		}
	}
	if ( ! $hits ) { bx_die( "no library template \"$name\" (try: library.php list all " . preg_replace( '/[-_]?\d+$/', '', $name ) . ')' ); }
	if ( count( $hits ) > 1 ) { bx_die( "\"$name\" matches " . count( $hits ) . ' templates; add bundle=<slug> or the source: ' . implode( ', ', array_map( fn( $h ) => $h[0] . '/' . implode( '+', (array) ( $h[1]['bundles'] ?? [] ) ), $hits ) ) ); }
	return $hits[0];
}
/** var(--x) names used anywhere in a value */
function bxl_vars( $v ) { preg_match_all( '/var\(\s*--([A-Za-z0-9_-]+)/', is_string( $v ) ? $v : bx_json( $v ), $m ); return array_values( array_unique( $m[1] ) ); }

switch ( $cmd ) {
	case 'refresh':
		foreach ( [ 'wireframes', 'design-sets' ] as $s ) { delete_transient( 'bx_library_' . md5( $s ) ); }
		bx_log( 'library cache cleared' );
		break;

	case 'list':
		$src = in_array( $a[1] ?? '', [ 'wireframes', 'design-sets', 'all' ], true ) ? $a[1] : 'all';
		$words = array_map( 'strtolower', array_slice( $a, $src === ( $a[1] ?? '' ) ? 2 : 1 ) );
		$n = 0;
		foreach ( bxl_sources( $src ) as $s ) {
			foreach ( bxl_data( $s )['templates'] as $t ) {
				$hay = strtolower( $t['name'] . ' ' . $t['title'] . ' ' . $t['type'] . ' ' . implode( ' ', (array) ( $t['bundles'] ?? [] ) ) . ' ' . implode( ' ', (array) ( $t['tags'] ?? [] ) ) );
				if ( $words && array_filter( $words, fn( $w ) => strpos( $hay, $w ) === false ) ) { continue; }
				$n++;
				printf( "%-34s %-13s %-22s %-14s %3d elements\n", $t['name'], $s, mb_strimwidth( implode( ',', (array) ( $t['bundles'] ?? [] ) ), 0, 22 ), $t['type'], count( bxl_elements( $t ) ) );
			}
		}
		bx_log( "$n templates" . ( $words ? ' matching "' . implode( ' ', $words ) . '"' : '' ) . '. Details: library.php show <name>' );
		break;

	case 'show':
		$name = $a[1] ?? bx_die( 'usage: library.php show <name> [source]' );
		[ $s, $t, $d ] = bxl_find( $name, $a[2] ?? 'all', (string) bx_conf( 'bundle', '' ) );
		$els = bxl_elements( $t );
		bx_log( "{$t['title']} ({$t['name']}, $s, type {$t['type']}, bundles " . implode( ',', (array) ( $t['bundles'] ?? [] ) ) . ', ' . count( $els ) . " elements)\n{$t['permalink']}" );
		$cls = array_column( (array) ( $t['global_classes'] ?? [] ), 'name', 'id' );
		$by = array_column( $els, null, 'id' );
		$walk = function ( $id, $depth ) use ( &$walk, $by, $cls ) {
			$e = $by[ $id ] ?? null; if ( ! $e ) { return; }
			$s = is_array( $e['settings'] ?? null ) ? $e['settings'] : [];
			$c = array_map( fn( $x ) => $cls[ $x ] ?? "($x missing)", (array) ( $s['_cssGlobalClasses'] ?? [] ) );
			$txt = isset( $s['text'] ) && is_string( $s['text'] ) ? ' "' . mb_strimwidth( wp_strip_all_tags( $s['text'] ), 0, 40, '…' ) . '"' : '';
			echo str_repeat( '  ', $depth ), $e['name'], ( ! empty( $s['tag'] ) && is_string( $s['tag'] ) ? '<' . ( $s['tag'] === 'custom' ? ( $s['customTag'] ?? '?' ) : $s['tag'] ) . '>' : '' ), ! empty( $e['label'] ) ? " [{$e['label']}]" : '', $c ? ' .' . implode( ' .', $c ) : '', $txt, "\n";
			foreach ( (array) ( $e['children'] ?? [] ) as $ch ) { $walk( $ch, $depth + 1 ); }
		};
		foreach ( $els as $e ) { if ( empty( $e['parent'] ) ) { $walk( $e['id'], 1 ); } }
		$site_cls = array_column( (array) get_option( 'bricks_global_classes', [] ), 'id', 'name' );
		$site_vars = array_column( (array) get_option( 'bricks_global_variables', [] ), 'value', 'name' );
		$palette_vars = [];
		foreach ( (array) get_option( 'bricks_color_palette', [] ) as $p ) { foreach ( (array) ( $p['colors'] ?? [] ) as $c ) { foreach ( bxl_vars( $c['raw'] ?? '' ) as $v ) { $palette_vars[ $v ] = true; } } }
		$names = array_values( $cls );
		$vars = bxl_vars( [ $els, $t['global_classes'] ?? [] ] );
		bx_log( 'classes: ' . count( $names ) . ' (' . count( array_filter( $names, fn( $n ) => isset( $site_cls[ $n ] ) ) ) . ' already on this site, whose styles would be kept)' );
		$missing_vars = array_filter( $vars, fn( $v ) => ! isset( $site_vars[ $v ] ) && ! isset( $palette_vars[ $v ] ) );
		bx_log( 'variables used: ' . count( $vars ) . ', missing here: ' . count( $missing_vars ) . ( $missing_vars ? ' (' . mb_strimwidth( implode( ', ', $missing_vars ), 0, 200, '…' ) . ')' : '' ) );
		bx_log( 'theme style in the template: ' . ( ! empty( $t['themeStyles'] ) ? implode( ', ', array_column( (array) $t['themeStyles'], 'label' ) ) . ' (not imported by route=direct)' : 'none' ) );
		break;

	case 'insert':
		$name = $a[1] ?? bx_die( 'usage: library.php insert <name> <post> [position=end] [anchor=<id>] [area=content] [assets=missing|none] [images=0|1] [route=auto|ability|direct]' );
		$post = (int) ( $a[2] ?? 0 ); if ( ! $post || ! get_post( $post ) ) { bx_die( "no post $post" ); }
		[ $s, $t, $d ] = bxl_find( $name, (string) bx_conf( 'source', 'all' ), (string) bx_conf( 'bundle', '' ) );
		$position = (string) bx_conf( 'position', 'end' ); $anchor = (string) bx_conf( 'anchor', '' );
		$area = (string) bx_conf( 'area', in_array( $t['type'], [ 'header', 'footer' ], true ) ? $t['type'] : 'content' );
		$assets = (string) bx_conf( 'assets', 'missing' ); $images = bx_flag( 'images' );
		$route = (string) bx_conf( 'route', 'auto' );
		$ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( 'bricks/insert-remote-template' ) : null;
		if ( $route === 'ability' && ! $ability ) { bx_die( 'route=ability, but bricks/insert-remote-template is not registered (abilities off, or Bricks < 2.4)' ); }
		if ( in_array( $position, [ 'before', 'after', 'append', 'prepend' ], true ) && $anchor === '' ) { bx_die( "position=$position needs anchor=<element id>" ); }
		bx_log( "inserting {$t['title']} ($s) into post $post $area, position $position" . ( $anchor ? " of $anchor" : '' ) );

		if ( $ability && $route !== 'direct' && ! bx_flag( 'dry' ) ) {
			bx_guard_write( "insert-remote-template into post $post" );
			bx_lock_check( $post ); bx_draft_check( $post );
			$before = bx_get( $post, $area );
			$input = array_filter( [ 'source' => $s, 'remoteTemplateName' => $t['name'], 'remoteTemplateBundle' => (string) ( bx_conf( 'bundle', '' ) ?: ( $s === 'design-sets' ? ( (array) ( $t['bundles'] ?? [] ) )[0] ?? '' : '' ) ), 'targetPostId' => $post, 'position' => $position, 'anchorElementId' => $anchor, 'areaKey' => $area, 'importDesignAssets' => $assets, 'importImages' => $images ], fn( $v ) => $v !== '' && $v !== null );
			$snap = bx_lock_snapshot( [ $post ] ); $since = time();
			$r = $ability->execute( $input );
			bx_lock_restore( $snap, $since );
			if ( is_wp_error( $r ) ) { bx_die( 'insert-remote-template: ' . $r->get_error_message() ); }
			bx_log( 'route A result: ' . mb_strimwidth( bx_json( $r ), 0, 1200, '…' ) );
			wp_cache_delete( $post, 'post_meta' );
			$after = bx_get( $post, $area );
			bx_print_diff( bx_diff( $before, $after ) );
			$old = array_column( $before, 'id' );
			$new_ids = array_values( array_diff( array_column( $after, 'id' ), $old ) );
			/* Bricks' own library data carries some class ids it never defines (e.g. CTA Section 04's buttons); the official insert keeps them */
			$known = array_fill_keys( array_column( (array) get_option( 'bricks_global_classes', [] ), 'id' ), true ); $dangling = 0;
			foreach ( $after as &$e ) {
				if ( ! in_array( $e['id'], $new_ids, true ) || empty( $e['settings']['_cssGlobalClasses'] ) ) { continue; }
				$keep = array_values( array_filter( (array) $e['settings']['_cssGlobalClasses'], fn( $x ) => isset( $known[ $x ] ) ) );
				$dangling += count( $e['settings']['_cssGlobalClasses'] ) - count( $keep );
				if ( $keep ) { $e['settings']['_cssGlobalClasses'] = $keep; } else { unset( $e['settings']['_cssGlobalClasses'] ); }
			}
			unset( $e );
			if ( $dangling ) { bx_log( "removing $dangling class references the library data carries but never defines" ); $pv = $GLOBALS['bx_conf']['verify'] ?? null; $GLOBALS['bx_conf']['verify'] = '0'; bx_save( $post, $area, $after ); if ( $pv === null ) { unset( $GLOBALS['bx_conf']['verify'] ); } else { $GLOBALS['bx_conf']['verify'] = $pv; } }
			bx_verify( $post, $area, $new_ids );
			break;
		}

		/* ---- route B: the same "missing" semantics, through bx.php ---- */
		$src = bxl_elements( $t, $area );
		if ( ! $src ) { bx_die( 'the template has no elements for area ' . $area ); }
		/* classes: reuse by name, add the rest */
		$site = bx_option( 'bricks_global_classes' ); $site = is_array( $site ) ? array_values( $site ) : [];
		$by_name = array_column( $site, 'id', 'name' ); $taken = array_fill_keys( array_column( $site, 'id' ), true );
		$map = []; $added = []; $reused = 0;
		foreach ( (array) ( $t['global_classes'] ?? [] ) as $c ) {
			if ( empty( $c['id'] ) || empty( $c['name'] ) ) { continue; }
			$orig = $c['id'];
			if ( isset( $by_name[ $c['name'] ] ) ) { $map[ $orig ] = $by_name[ $c['name'] ]; $reused++; continue; }   /* the site's class wins */
			if ( $assets === 'none' ) { continue; }
			$id = isset( $taken[ $orig ] ) ? bx_new_id( $taken ) : $orig; $taken[ $id ] = true;
			$c['id'] = $id; $c['modified'] = time(); $c['user_id'] = get_current_user_id(); unset( $c['category'] );
			$site[] = $c; $added[] = $c['name']; $map[ $orig ] = $id; $by_name[ $c['name'] ] = $id;
		}
		$dangling = 0;
		foreach ( $src as &$e ) {
			if ( empty( $e['settings']['_cssGlobalClasses'] ) || ! is_array( $e['settings'] ) ) { continue; }
			$ids = []; foreach ( $e['settings']['_cssGlobalClasses'] as $x ) { if ( isset( $map[ $x ] ) ) { $ids[] = $map[ $x ]; } else { $dangling++; } }
			$e['settings']['_cssGlobalClasses'] = array_values( array_unique( $ids ) );
			if ( ! $e['settings']['_cssGlobalClasses'] ) { unset( $e['settings']['_cssGlobalClasses'] ); }
		}
		unset( $e );
		/* variables (and the variables they use), with their categories, and palettes whose colours are used */
		$vars_site = bx_option( 'bricks_global_variables' ); $vars_site = is_array( $vars_site ) ? array_values( $vars_site ) : [];
		$cats_site = get_option( 'bricks_global_variables_categories', [] ); $cats_site = is_array( $cats_site ) ? array_values( $cats_site ) : [];
		$pal_site = bx_option( 'bricks_color_palette' ); $pal_site = is_array( $pal_site ) ? array_values( $pal_site ) : [];
		$have = array_fill_keys( array_column( $vars_site, 'name' ), true );
		foreach ( $pal_site as $p ) { foreach ( (array) ( $p['colors'] ?? [] ) as $c ) { foreach ( bxl_vars( $c['raw'] ?? '' ) as $v ) { $have[ $v ] = true; } } }
		$lib_vars = array_column( (array) ( $d['globalVariables'] ?? [] ), null, 'name' );
		$lib_cats = array_column( (array) ( $d['globalVariablesCategories'] ?? [] ), 'name', 'id' );
		$cat_by_name = array_column( $cats_site, 'id', 'name' );
		$want = bxl_vars( [ $src, array_filter( $site, fn( $c ) => in_array( $c['name'], $added, true ) ) ] ); $want_all = $want; $vars_added = []; $pal_added = [];
		$cat_taken = array_fill_keys( array_column( $cats_site, 'id' ), true ); $var_taken = array_fill_keys( array_column( $vars_site, 'id' ), true );
		while ( $assets !== 'none' && $want ) {
			$v = array_shift( $want );
			if ( isset( $have[ $v ] ) || ! isset( $lib_vars[ $v ] ) ) { continue; }
			$row = $lib_vars[ $v ]; $have[ $v ] = true;
			if ( ! empty( $row['category'] ) && isset( $lib_cats[ $row['category'] ] ) ) {
				$cn = $lib_cats[ $row['category'] ];
				if ( ! isset( $cat_by_name[ $cn ] ) ) { $cid = bx_new_id( $cat_taken ); $cat_taken[ $cid ] = true; $cats_site[] = [ 'id' => $cid, 'name' => $cn ]; $cat_by_name[ $cn ] = $cid; }
				$row['category'] = $cat_by_name[ $cn ];
			} else { unset( $row['category'] ); }
			if ( empty( $row['id'] ) || isset( $var_taken[ $row['id'] ] ) ) { $row['id'] = bx_new_id( $var_taken ); }
			$var_taken[ $row['id'] ] = true;
			$vars_site[] = $row; $vars_added[] = $v;
			foreach ( bxl_vars( $row['value'] ?? '' ) as $dep ) { $want[] = $dep; }
		}
		if ( $assets !== 'none' ) {
			/* only what this insert brings: its elements, the classes it adds and the variables it adds (not the whole site) */
			$used = array_fill_keys( bxl_vars( [ $src, array_values( array_filter( $site, fn( $c ) => in_array( $c['name'], $added, true ) ) ), array_values( array_filter( $vars_site, fn( $v ) => in_array( $v['name'], $vars_added, true ) ) ) ] ), true );
			foreach ( $want_all ?? [] as $v ) { $used[ $v ] = true; }
			$pal_names = array_column( $pal_site, null, 'name' );
			foreach ( (array) ( $d['colorPalette'] ?? [] ) as $p ) {
				$cols = array_values( array_filter( (array) ( $p['colors'] ?? [] ), fn( $c ) => array_filter( bxl_vars( $c['raw'] ?? '' ), fn( $v ) => isset( $used[ $v ] ) ) ) );
				if ( ! $cols || isset( $pal_names[ $p['name'] ?? '' ] ) ) { continue; }   /* an existing palette of that name is left alone */
				if ( array_filter( $pal_site, fn( $x ) => ( $x['id'] ?? '' ) === ( $p['id'] ?? '' ) ) ) { $p['id'] = bx_new_id( $taken ); }
				$pal_site[] = $p; $pal_added[] = $p['name'];
			}
		}
		/* images: Bricks placeholders (the builder's default), or imported into the media library with images=1 */
		if ( class_exists( '\Bricks\Templates' ) && method_exists( '\Bricks\Templates', 'import_images' ) && method_exists( '\Bricks\Templates', 'replace_template_images' ) ) {
			\Bricks\Templates::$template_images = [];
			if ( ! bx_flag( 'dry' ) || ! $images ) { foreach ( $src as $e ) { if ( is_array( $e['settings'] ?? null ) ) { \Bricks\Templates::import_images( $e['settings'], $images ); } } }
			$conv = \Bricks\Templates::replace_template_images( $src ); if ( is_array( $conv ) ) { $src = $conv; }
			\Bricks\Templates::$template_images = [];
		} else {
			if ( $images ) { bx_warn( 'images=1 needs Bricks 2.5 (Templates::replace_template_images); using placeholders instead' ); }
			/* older Bricks (2.4): swap every library image for a placeholder WITHOUT the source site's attachment id, which does not exist here and renders nothing */
			$ph = method_exists( '\Bricks\Builder', 'get_template_placeholder_image' ) ? \Bricks\Builder::get_template_placeholder_image() : '';
			$swap = function ( $v ) use ( &$swap, $ph ) {
				if ( ! is_array( $v ) ) { return $v; }
				$remote = fn( $u ) => is_string( $u ) && strpos( $u, 'bricksbuilder.io' ) !== false;
				if ( ( isset( $v['url'] ) && $remote( $v['url'] ) ) || ( isset( $v['full'] ) && $remote( $v['full'] ) ) || ( isset( $v['id'], $v['filename'] ) && ! isset( $v['useDynamicData'] ) ) ) { return [ 'url' => $ph ]; }
				foreach ( $v as $k => $x ) { $v[ $k ] = $swap( $x ); }
				return $v;
			};
			foreach ( $src as $i => $e ) { if ( is_array( $e['settings'] ?? null ) ) { $src[ $i ]['settings'] = $swap( $e['settings'] ); } }
		}
		/* fresh ids, then place */
		$els = bx_get( $post, $area );
		$roots = array_values( array_filter( $src, fn( $e ) => empty( $e['parent'] ) ) );
		$new_ids = [];
		if ( $position === 'replace' ) { $els = []; }
		$parent = 0; $at = $position === 'start' ? 'first' : null;
		if ( $anchor !== '' ) {
			$ae = bx_el( $els, $anchor ) ?? bx_die( "anchor $anchor is not in post $post $area" );
			if ( in_array( $position, [ 'append', 'prepend' ], true ) ) { $parent = $anchor; $at = $position === 'prepend' ? 'first' : null; }
			else {
				$parent = $ae['parent'] ?: 0;
				$sib = $parent ? ( bx_el( $els, $parent )['children'] ?? [] ) : array_values( array_map( fn( $e ) => $e['id'], array_filter( $els, fn( $e ) => empty( $e['parent'] ) ) ) );
				$at = array_search( $anchor, $sib, true ) + ( $position === 'after' ? 1 : 0 );
			}
		}
		foreach ( $roots as $i => $r ) {
			$copy = bx_copy( $src, $r['id'], $els, true );
			$new_ids = array_merge( $new_ids, array_column( $copy, 'id' ) );
			bx_insert( $els, $parent, $copy, is_int( $at ) ? $at + $i : ( $at === 'first' ? $i : null ) );
		}
		bx_log( 'plan: ' . count( $new_ids ) . " elements; classes reused $reused, added " . count( $added ) . ( $dangling ? ", $dangling dangling class references dropped" : '' ) . '; variables added ' . count( $vars_added ) . '; palettes added ' . ( $pal_added ? implode( ', ', $pal_added ) : 'none' ) . '; images ' . ( $images ? 'imported' : 'placeholders' ) . ( ! empty( $t['themeStyles'] ) ? '; theme style NOT imported (route=ability assets=all, or the builder)' : '' ) );
		if ( bx_flag( 'dry' ) ) { bx_print_diff( bx_diff( bx_get( $post, $area ), $els ) ); bx_log( 'DRY RUN, nothing written' ); break; }
		bx_guard_write( "library insert into post $post" ); bx_lock_check( $post );
		if ( $added ) { bx_save_classes( $site ); }
		if ( $vars_added ) { update_option( 'bricks_global_variables_categories', $cats_site ); bx_save_option( 'bricks_global_variables', $vars_site ); }
		if ( $pal_added ) { bx_save_option( 'bricks_color_palette', $pal_site ); }
		bx_save( $post, $area, $els );
		break;

	default:
		bx_die( 'usage: library.php list | show <name> | insert <name> <post> | refresh' );
}
