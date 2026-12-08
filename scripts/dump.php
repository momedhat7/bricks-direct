<?php
/**
 * Read Bricks data without the MCP. Run with wp eval-file (through local-wp.sh on a Local site):
 *
 *   dump.php site                         Bricks version, CSS loading method, breakpoints, builder users, counts
 *   dump.php pages                        every post with Bricks data: id, type, status, title, areas, element counts
 *   dump.php templates                    Bricks templates: id, type, status, title, conditions
 *   dump.php <post> [area]                outline of the element tree (area: content | header | footer)
 *   dump.php <post> <area> <query>        full JSON of matching elements (query: id, #css-id, .class, type:name, or text)
 *   dump.php settings <post>              page settings (custom CSS, scripts, ...)
 *   dump.php classes [filter]             global classes: id, name, setting keys
 *   dump.php option <name>                any option as JSON (bricks_global_variables, bricks_theme_styles, ...)
 */
require_once __DIR__ . '/bx.php';
bx_need_bricks();
$a = bx_args( $args ?? [] );
$cmd = $a[0] ?? 'site';
$json = fn( $v ) => wp_json_encode( $v, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
$short = fn( $s, $n = 50 ) => mb_strimwidth( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $s ) ) ), 0, $n, '…' );

if ( $cmd === 'site' ) {
	$gs = get_option( 'bricks_global_settings', [] );
	bx_log( 'Bricks ' . BRICKS_VERSION . ' | theme ' . get_stylesheet() . ' | ' . home_url() );
	bx_log( 'CSS loading: ' . bx_css_mode() . ' | abilities API (MCP): ' . ( ! empty( $gs['abilitiesApi'] ) ? 'on' : 'off' ) );
	bx_log( 'Breakpoints: ' . implode( ', ', array_map( fn( $b ) => $b['key'] . ( ! empty( $b['base'] ) ? ' (base)' : '' ) . ' ' . $b['width'], \Bricks\Breakpoints::get_breakpoints() ) ) );
	$users = [];
	foreach ( get_users( [ 'role' => 'administrator', 'orderby' => 'ID' ] ) as $u ) { wp_set_current_user( $u->ID ); if ( \Bricks\Capabilities::current_user_can_use_builder() ) { $users[] = $u->ID; } }
	wp_set_current_user( 0 );
	bx_log( 'Admin user ids who can use the builder: ' . ( $users ? implode( ', ', $users ) : 'none' ) );
	foreach ( [ 'bricks_global_classes', 'bricks_global_variables', 'bricks_color_palette', 'bricks_theme_styles', 'bricks_components', 'bricks_global_queries' ] as $o ) { bx_log( str_pad( $o, 26 ) . count( (array) get_option( $o, [] ) ) ); }
	return;
}

if ( $cmd === 'pages' ) {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT post_id, meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE meta_key IN ('_bricks_page_content_2','_bricks_page_header_2','_bricks_page_footer_2') AND p.post_type <> 'revision' ORDER BY post_id" );
	$by = [];
	foreach ( $rows as $r ) { $by[ $r->post_id ][] = bx_area( $r->meta_key ) . ' ' . count( bx_get( $r->post_id, bx_area( $r->meta_key ) ) ); }
	foreach ( $by as $id => $areas ) { $p = get_post( $id ); bx_log( sprintf( '%-6d %-15s %-8s %-40s %s', $id, $p->post_type, $p->post_status, $short( $p->post_title, 40 ), implode( ', ', $areas ) ) ); }
	return;
}

if ( $cmd === 'templates' ) {
	foreach ( get_posts( [ 'post_type' => 'bricks_template', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ] ) as $p ) {
		$c = get_post_meta( $p->ID, '_bricks_template_settings', true )['templateConditions'] ?? [];
		$cond = implode( ' | ', array_map( function ( $x ) {
			$what = $x['main'] ?? '?';
			foreach ( [ 'ids', 'postType', 'terms', 'archiveType' ] as $k ) { if ( ! empty( $x[ $k ] ) ) { $what .= ':' . implode( ',', (array) $x[ $k ] ); } }
			return ( ! empty( $x['exclude'] ) ? 'NOT ' : '' ) . $what;
		}, $c ) );
		bx_log( sprintf( '%-6d %-10s %-8s %-40s %s', $p->ID, get_post_meta( $p->ID, '_bricks_template_type', true ), $p->post_status, $short( $p->post_title, 40 ), $cond ?: '(no conditions)' ) );
	}
	return;
}

if ( $cmd === 'settings' ) { bx_log( $json( get_post_meta( (int) ( $a[1] ?? 0 ), '_bricks_page_settings', true ) ) ); return; }
if ( $cmd === 'option' ) { bx_log( $json( get_option( $a[1] ?? '' ) ) ); return; }

if ( $cmd === 'classes' ) {
	foreach ( (array) get_option( 'bricks_global_classes', [] ) as $c ) {
		if ( isset( $a[1] ) && stripos( $c['name'], $a[1] ) === false ) { continue; }
		bx_log( sprintf( '%-8s %-32s %s', $c['id'], $c['name'], implode( ' ', array_keys( $c['settings'] ?? [] ) ) ) );
	}
	return;
}

if ( ! is_numeric( $cmd ) ) { bx_die( "unknown command $cmd (see the top of dump.php)" ); }
$post = (int) $cmd; $area = $a[1] ?? 'content';
$els = bx_get( $post, $area );
if ( ! $els ) { bx_die( "post $post has no Bricks $area data (templates keep theirs in the area of their type: header, footer or content)" ); }

if ( isset( $a[2] ) ) {
	$ids = bx_find( $els, $a[2] );
	if ( ! $ids ) { bx_die( "nothing matches {$a[2]}" ); }
	foreach ( $ids as $id ) { bx_log( $json( bx_el( $els, $id ) ) ); }
	return;
}

$names = bx_class_names();
$by = array_column( $els, null, 'id' );
$seen = [];
$line = function ( $id, $depth ) use ( &$line, $by, $names, $short, &$seen ) {
	if ( ! isset( $by[ $id ] ) || isset( $seen[ $id ] ) ) { return; }
	$seen[ $id ] = true;
	$e = $by[ $id ]; $s = $e['settings'] ?? [];
	$cls = array_merge( array_map( fn( $c ) => $names[ $c ] ?? $c, (array) ( $s['_cssGlobalClasses'] ?? [] ) ), array_filter( preg_split( '/\s+/', (string) ( $s['_cssClasses'] ?? '' ) ) ) );
	$bp = count( array_filter( array_keys( $s ), fn( $k ) => strpos( $k, ':' ) !== false ) );
	$flags = array_filter( [ isset( $e['cid'] ) ? 'component' : '', ! empty( $s['hasLoop'] ) ? 'loop' : '', ! empty( $s['_conditions'] ) ? 'conditions' : '', ! empty( $s['_interactions'] ) ? 'interactions' : '', $bp ? "$bp responsive/state keys" : '', ! empty( $s['_cssCustom'] ) ? 'custom css' : '' ] );
	$text = $s['text'] ?? ( $s['title'] ?? '' );
	bx_log( str_repeat( '  ', $depth ) . $e['name'] . ' ' . $id
		. ( ! empty( $s['_cssId'] ) ? ' #' . $s['_cssId'] : '' )
		. ( $cls ? ' .' . implode( ' .', $cls ) : '' )
		. ( ! empty( $e['label'] ) ? ' [' . $e['label'] . ']' : '' )
		. ( is_string( $text ) && $text !== '' ? ' "' . $short( $text ) . '"' : '' )
		. ( $flags ? ' {' . implode( ', ', $flags ) . '}' : '' ) );
	foreach ( $e['children'] ?? [] as $c ) { $line( $c, $depth + 1 ); }
};
bx_log( "post $post $area: " . count( $els ) . ' elements' );
foreach ( $els as $e ) { if ( empty( $e['parent'] ) ) { $line( $e['id'], 0 ); } }
$lost = array_diff( array_keys( $by ), array_keys( $seen ) );
if ( $lost ) { bx_log( 'Not reachable from the top level (never rendered): ' . implode( ', ', $lost ) ); }
if ( $p = bx_check( $els ) ) { bx_log( "Tree problems:\n- " . implode( "\n- ", $p ) ); }
