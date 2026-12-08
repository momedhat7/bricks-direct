<?php
/**
 * bx.php: helpers for editing Bricks 2.4+ data from `wp eval-file` scripts, without the Bricks MCP.
 *
 *   require __DIR__ . '/bx.php';            // from a script in this folder, or give the full path
 *   $args = bx_args( $args ?? [] );         // takes dry=1, confirm=production, force=1, user=<id>, verify=0 off the arguments
 *
 * Tree helpers (bx_find, bx_el, bx_set, bx_add, bx_remove, bx_check, bx_diff) are plain PHP and work on the
 * array you loaded. Nothing touches the database until a bx_save* function runs, and every save:
 *   refuses broken trees, refuses when the stored value changed since bx_get (compare-and-swap),
 *   refuses while the post is open in an editor, refuses on a live site without confirm=production,
 *   prints a readable diff (dry=1 stops there), takes a revision, writes, reads back,
 *   refreshes the CSS file and checks the rendered page.
 * Areas: 'content', 'header', 'footer', 'settings' (page settings).
 */

/* ---------- small things ---------- */

function bx_key( $area ) {
	$map = [ 'content' => '_bricks_page_content_2', 'header' => '_bricks_page_header_2', 'footer' => '_bricks_page_footer_2', 'settings' => '_bricks_page_settings' ];
	return $map[ $area ] ?? $area;
}
function bx_area( $key ) {
	$map = [ '_bricks_page_content_2' => 'content', '_bricks_page_header_2' => 'header', '_bricks_page_footer_2' => 'footer', '_bricks_page_settings' => 'settings' ];
	return $map[ $key ] ?? $key;
}
function bx_log( $msg ) { echo $msg, "\n"; }
function bx_warn( $msg ) { echo "WARNING: $msg\n"; }
function bx_die( $msg ) {
	if ( class_exists( 'WP_CLI' ) ) { WP_CLI::error( $msg ); }
	fwrite( STDERR, "Error: $msg\n" );
	exit( 1 );
}
function bx_json( $v, $pretty = false ) {
	$f = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | ( $pretty ? JSON_PRETTY_PRINT : 0 );
	return function_exists( 'wp_json_encode' ) ? wp_json_encode( $v, $f ) : json_encode( $v, $f );
}
function bx_need_bricks() {
	if ( ! defined( 'BRICKS_VERSION' ) || ! class_exists( '\Bricks\Capabilities' ) ) { bx_die( 'Bricks is not loaded here (run through wp eval-file on a site whose active theme is Bricks or a Bricks child theme).' ); }
	if ( version_compare( preg_replace( '/-.*/', '', BRICKS_VERSION ), '2.4', '<' ) ) { bx_warn( 'Bricks ' . BRICKS_VERSION . ' is older than 2.4, which this skill does not support.' ); }
}

/* ---------- run options: dry=1 confirm=production force=1 user=<id> verify=0 ---------- */

/** Takes known key=value words off a script's arguments into the run options; returns the other arguments. */
function bx_args( array $args ) {
	$rest = [];
	foreach ( $args as $a ) {
		if ( preg_match( '/^(dry|confirm|force|user|verify|out|only|add|route|position|anchor|area|assets|images|bundle|source)=(.*)$/s', (string) $a, $m ) ) { $GLOBALS['bx_conf'][ $m[1] ] = $m[2]; }
		else { $rest[] = $a; }
	}
	return $rest;
}
/** A run option from the arguments, a BX_<NAME> constant, or a BX_<NAME> environment variable. */
function bx_conf( $k, $default = null ) {
	if ( isset( $GLOBALS['bx_conf'][ $k ] ) ) { return $GLOBALS['bx_conf'][ $k ]; }
	$c = 'BX_' . strtoupper( $k );
	if ( defined( $c ) ) { return constant( $c ); }
	$e = getenv( $c );
	return $e === false ? $default : $e;
}
function bx_flag( $k, $default = false ) {
	$v = bx_conf( $k );
	if ( $v === null ) { return $default; }
	return ! in_array( strtolower( (string) $v ), [ '', '0', 'no', 'false', 'off' ], true );
}

/* ---------- user: writes to Bricks content are dropped without one ---------- */

/** Sets the current user to $user (ID, login or email; default: user= option), or to the first administrator who can use the builder. */
function bx_user( $user = null, $post_id = 0 ) {
	bx_need_bricks();
	$user = $user ?? bx_conf( 'user' );
	$try = $user ? [ $user ] : get_users( [ 'role' => 'administrator', 'orderby' => 'ID', 'fields' => 'ID' ] );
	foreach ( $try as $u ) {
		$obj = is_numeric( $u ) ? get_user_by( 'id', (int) $u ) : ( get_user_by( 'login', $u ) ?: get_user_by( 'email', $u ) );
		if ( ! $obj ) { continue; }
		wp_set_current_user( $obj->ID );
		if ( \Bricks\Capabilities::current_user_can_use_builder( $post_id ) ) { return $obj->ID; }
	}
	wp_set_current_user( 0 );
	bx_die( 'No user with Bricks builder access' . ( $user ? " ($user)" : '' ) . '. Writes to Bricks content would be silently dropped.' );
}

/* ---------- safety: compare-and-swap, live-site guard, editor lock ---------- */

function bx_hash( $v ) { return md5( serialize( $v ) ); }
function bx_seen( $slot, $value ) { $GLOBALS['bx_seen'][ $slot ] = bx_hash( $value ); }
/** Refuses when the stored value is no longer what this script read. */
function bx_cas( $slot, $current, $label ) {
	if ( ! isset( $GLOBALS['bx_seen'][ $slot ] ) || bx_flag( 'force' ) ) { return; }
	if ( $GLOBALS['bx_seen'][ $slot ] !== bx_hash( $current ) ) {
		bx_die( "$label changed in the database after this script read it (a builder save, a teammate or another script). Nothing was written. Run the script again so it starts from the new state; use force=1 only if overwriting that change is intended." );
	}
}
/** True when the site looks live: production environment type and a public host name. */
function bx_is_live() {
	if ( bx_flag( 'assume_live' ) ) { return true; }   /* BX_ASSUME_LIVE=1: used by the test suite */
	$env = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
	if ( in_array( $env, [ 'local', 'development', 'staging' ], true ) ) { return false; }
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return ! preg_match( '/(^localhost$|^127\.|^10\.|^192\.168\.|\.(local|test|wip|localhost|example|invalid|ddev\.site|lndo\.site|wpenv\.local)$)/i', $host );   /* .wip: Bricks' own list of local TLDs */
}
/** Stops writes to a live site unless the run was started with confirm=production (or confirm=<host>). */
function bx_guard_write( $what ) {
	if ( ! empty( $GLOBALS['bx_live_ok'] ) || ! bx_is_live() ) { return; }
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$c = (string) bx_conf( 'confirm', '' );
	if ( $c === 'production' || $c === $host ) { $GLOBALS['bx_live_ok'] = true; bx_log( "Writing to the live site $host (confirmed)." ); return; }
	bx_die( "$host looks like a live site (environment type " . wp_get_environment_type() . "). Nothing was written ($what). Make the change on a copy and ship it with build-push.php, or rerun with confirm=production if the user explicitly approved editing this site directly." );
}
/**
 * Bricks 2.5 drafts: warns when the post has an active page draft. Editors who open the builder land in that draft,
 * so they do not see a live write, and publishing the draft asks them to choose wherever both changed the same element.
 * Returns the draft row or null.
 */
function bx_draft_check( $post_id ) {
	if ( ! class_exists( '\Bricks\Drafts' ) || ! method_exists( '\Bricks\Drafts', 'page_draft' ) || ! \Bricks\Drafts::enabled() ) { return null; }
	$d = \Bricks\Drafts::page_draft( (int) $post_id );
	if ( ! $d ) { return null; }
	bx_warn( "post $post_id has an active Bricks draft (version " . ( $d['id'] ?? '?' ) . ', updated ' . ( $d['updated_at'] ?? '?' ) . '). This write goes to the live page: editors in the builder see the draft, not this change, and publishing the draft will ask them to choose wherever both touched the same element. To change the draft itself, run the ability with "draft": true (route A).' );
	return $d;
}
/** The _edit_lock values of some posts, taken before an ability call: Bricks abilities wp_set_post_lock() what they write. */
function bx_lock_snapshot( array $ids ) {
	$o = [];
	foreach ( $ids as $id ) { $o[ (int) $id ] = (string) get_post_meta( (int) $id, '_edit_lock', true ); }
	return $o;
}
/**
 * Puts back locks that an ability set for this same user during the call. Left alone, such a lock looks like an
 * open builder for 150 s (to bx_lock_check and to WordPress' "is editing" notice). A real builder keeps refreshing
 * its lock, so it is still caught.
 */
function bx_lock_restore( array $snap, $since ) {
	foreach ( $snap as $id => $old ) {
		wp_cache_delete( $id, 'post_meta' );
		$now = (string) get_post_meta( $id, '_edit_lock', true );
		if ( $now === $old ) { continue; }
		[ $t, $u ] = array_pad( explode( ':', $now ), 2, 0 );
		if ( (int) $u !== get_current_user_id() || (int) $t < $since - 1 ) { continue; }
		if ( $old === '' ) { delete_post_meta( $id, '_edit_lock' ); } else { update_post_meta( $id, '_edit_lock', $old ); }
	}
}
/** Stops when someone has the post open in the builder or editor: their next save would overwrite this change. */
function bx_lock_check( $post_id, $die = true ) {
	$lock = (string) get_post_meta( $post_id, '_edit_lock', true );
	if ( $lock === '' || bx_flag( 'force' ) ) { return true; }
	[ $time, $user ] = array_pad( explode( ':', $lock ), 2, 0 );
	$age = time() - (int) $time;
	if ( $age > 150 ) { return true; }
	$msg = "post $post_id is open in the builder or editor (user $user, active {$age}s ago). Its next save would overwrite this change. Ask the user to close that tab, wait two minutes and run again, or use force=1 once they confirm it is closed.";
	if ( $die ) { bx_die( $msg ); }
	bx_warn( $msg );
	return false;
}

/* ---------- reading ---------- */

/** The stored element list for a post and area (empty array when there is none). Remembered for compare-and-swap. */
function bx_get( $post_id, $area = 'content' ) {
	$raw = get_post_meta( $post_id, bx_key( $area ), true );
	bx_seen( "post:$post_id:" . bx_key( $area ), $raw );
	return is_array( $raw ) ? $raw : [];
}
/** Page settings, remembered for compare-and-swap. */
function bx_get_settings( $post_id ) { return bx_get( $post_id, 'settings' ); }
/** A Bricks option (bricks_global_classes, bricks_global_variables, ...), remembered for compare-and-swap. */
function bx_option( $name, $default = [] ) {
	$v = get_option( $name, null );
	bx_seen( "option:$name", $v );
	return $v ?? $default;
}
function bx_pos( array $els, $id ) {
	foreach ( $els as $i => $e ) { if ( ( $e['id'] ?? null ) === $id ) { return $i; } }
	return null;
}
function bx_el( array $els, $id ) {
	$i = bx_pos( $els, $id );
	return $i === null ? null : $els[ $i ];
}
/** Global class names by id (needs WordPress). */
function bx_class_names( $refresh = false ) {
	static $names = null;
	if ( $names === null || $refresh ) { $names = function_exists( 'get_option' ) ? array_column( (array) get_option( 'bricks_global_classes', [] ), 'name', 'id' ) : []; }
	return $names;
}
/**
 * Ids of the elements matching $q: an element id, '#css-id', '.class' (custom class or global class name),
 * 'type:<element name>', or any other text, matched case-insensitively against labels and text settings.
 */
function bx_find( array $els, $q ) {
	$out = [];
	$q = (string) $q;
	if ( $q === '' ) { return $out; }
	$names = bx_class_names();
	foreach ( $els as $e ) {
		$s = $e['settings'] ?? [];
		if ( $q === ( $e['id'] ?? '' ) ) { $hit = true; }
		elseif ( $q[0] === '#' ) { $hit = ( $s['_cssId'] ?? '' ) === substr( $q, 1 ); }
		elseif ( $q[0] === '.' ) {
			$c = substr( $q, 1 );
			$hit = in_array( $c, preg_split( '/\s+/', (string) ( $s['_cssClasses'] ?? '' ) ), true )
				|| in_array( $c, array_map( fn( $id ) => $names[ $id ] ?? '', (array) ( $s['_cssGlobalClasses'] ?? [] ) ), true );
		}
		elseif ( strpos( $q, 'type:' ) === 0 ) { $hit = ( $e['name'] ?? '' ) === substr( $q, 5 ); }
		else {
			$hay = ( $e['label'] ?? '' ) . ' ' . implode( ' ', array_filter( [ $s['text'] ?? null, $s['title'] ?? null, $s['content'] ?? null ], 'is_string' ) );
			$hit = stripos( $hay, $q ) !== false;
		}
		if ( $hit ) { $out[] = $e['id']; }
	}
	return $out;
}
/** The element and all its descendants (follows the children arrays, which decide render order). */
function bx_subtree( array $els, $id ) {
	$by = array_column( $els, null, 'id' );
	$out = []; $stack = [ $id ];
	while ( $stack ) {
		$x = array_shift( $stack );
		if ( ! isset( $by[ $x ] ) || in_array( $x, $out, true ) ) { continue; }
		$out[] = $x;
		$stack = array_merge( $stack, $by[ $x ]['children'] ?? [] );
	}
	return $out;
}
/** Ids from the element up to the top level, nearest parent first. */
function bx_ancestors( array $els, $id ) {
	$by = array_column( $els, null, 'id' );
	$out = [];
	while ( isset( $by[ $id ] ) && ! empty( $by[ $id ]['parent'] ) && ! in_array( $by[ $id ]['parent'], $out, true ) ) { $id = $by[ $id ]['parent']; $out[] = $id; }
	return $out;
}

/* ---------- changing the array (no database writes) ---------- */

/** Sets one setting ($value null removes it). Keys can carry a breakpoint and state: '_padding:mobile_landscape:hover'. Returns the old value. */
function bx_set( array &$els, $id, $key, $value ) {
	$i = bx_pos( $els, $id );
	if ( $i === null ) { bx_die( "bx_set: element $id not found" ); }
	$old = $els[ $i ]['settings'][ $key ] ?? null;
	if ( $value === null ) { unset( $els[ $i ]['settings'][ $key ] ); } else { $els[ $i ]['settings'][ $key ] = $value; }
	return $old;
}

/** A new 6-character element id that is not in $taken (a set: id => true). */
function bx_new_id( array &$taken ) {
	do { $id = substr( str_shuffle( str_repeat( 'abcdefghijklmnopqrstuvwxyz0123456789', 2 ) ), 0, 6 ); } while ( isset( $taken[ $id ] ) || ctype_digit( $id ) );
	$taken[ $id ] = true;
	return $id;
}

/** Turns a nested spec into flat elements with fresh ids, root first. Spec: [ 'name' =>, 'settings' =>, 'label' =>, 'children' => [ spec, ... ] ] */
function bx_build( array $spec, $parent, array &$taken ) {
	if ( empty( $spec['name'] ) ) { bx_die( 'bx_build: every spec needs a name (the Bricks element type, e.g. div, heading, text-basic)' ); }
	$e = [ 'id' => bx_new_id( $taken ), 'name' => $spec['name'], 'parent' => $parent, 'children' => [], 'settings' => $spec['settings'] ?? [] ];
	if ( isset( $spec['label'] ) ) { $e['label'] = $spec['label']; }
	$out = [ $e ];
	foreach ( $spec['children'] ?? [] as $c ) {
		$sub = bx_build( $c, $e['id'], $taken );
		$out[0]['children'][] = $sub[0]['id'];
		$out = array_merge( $out, $sub );
	}
	return $out;
}

/**
 * A spec for a nestable element (accordion-nested, slider-nested, tabs-nested, nav-nested, dropdown, offcanvas…)
 * with the default children the installed Bricks version builds, so its hidden structure is always right.
 * $items: how many items to build (when the element defines a repeatable item); $settings: the element's own settings.
 * Change texts afterwards with bx_find + bx_set, or edit the returned spec.
 */
function bx_nestable( $name, $items = null, array $settings = [] ) {
	if ( empty( \Bricks\Elements::$elements ) ) { \Bricks\Elements::load_elements(); }
	$cls = \Bricks\Elements::$elements[ $name ]['class'] ?? null;
	if ( ! $cls ) { bx_die( "bx_nestable: no element type $name" ); }
	$el = new $cls();
	$item = method_exists( $el, 'get_nestable_item' ) ? $el->get_nestable_item() : null;   /* the base class returns nothing */
	if ( $items !== null && is_array( $item ) && ! empty( $item['name'] ) ) {
		$children = [];
		for ( $i = 1; $i <= $items; $i++ ) { $children[] = json_decode( str_replace( '{item_index}', (string) $i, bx_json( $item ) ), true ); }
	} elseif ( method_exists( $el, 'get_nestable_children' ) ) {
		if ( $items !== null ) { bx_warn( "bx_nestable: $name has no repeatable item; built its default children instead of $items items" ); }
		$children = $el->get_nestable_children();
	} else {
		bx_die( "bx_nestable: $name is not a nestable element" );
	}
	return [ 'name' => $name, 'settings' => $settings, 'children' => $children ];
}

/** Pattern registry used by patterns/*.php: bx_pattern( 'hero', [ … ] ) registers, bx_pattern( 'hero' ) reads, bx_pattern( '*' ) lists. */
function bx_pattern( $name, $def = null ) {
	static $all = [];
	if ( $def !== null ) { $all[ $name ] = $def; }
	return $name === '*' ? $all : ( $all[ $name ] ?? null );
}

/** Index in $list for $at: null = end, an integer, 'first', 'before:<id>' or 'after:<id>'. */
function bx_at( array $list, $at ) {
	if ( $at === null ) { return count( $list ); }
	if ( $at === 'first' ) { return 0; }
	if ( is_int( $at ) ) { return max( 0, min( $at, count( $list ) ) ); }
	if ( preg_match( '/^(before|after):(.+)$/', (string) $at, $m ) ) {
		$i = array_search( $m[2], $list, true );
		if ( $i === false ) { bx_die( "bx_add: $m[2] is not a sibling here" ); }
		return $m[1] === 'before' ? $i : $i + 1;
	}
	bx_die( "bx_add: unknown position $at" );
}

/**
 * Adds a nested spec under $parent (an element id, or 0 for the top level) at $at (see bx_at).
 * Returns the new root id. Also keeps the flat array tidy: new elements go right after the parent's subtree.
 */
function bx_add( array &$els, $parent, array $spec, $at = null ) {
	$taken = array_fill_keys( array_column( $els, 'id' ), true );
	$new = bx_build( $spec, $parent ?: 0, $taken );
	return bx_insert( $els, $parent, $new, $at );
}

/** Inserts ready-made flat elements (root first, e.g. from bx_copy) under $parent at $at. Returns the root id. */
function bx_insert( array &$els, $parent, array $new, $at = null ) {
	$root = $new[0]['id'];
	$new[0]['parent'] = $parent ?: 0;
	if ( $parent ) {
		$p = bx_pos( $els, $parent );
		if ( $p === null ) { bx_die( "bx_insert: parent $parent not found" ); }
		$kids = $els[ $p ]['children'] ?? [];
		array_splice( $kids, bx_at( $kids, $at ), 0, [ $root ] );
		$last = max( array_filter( array_map( fn( $id ) => bx_pos( $els, $id ), bx_subtree( $els, $parent ) ), 'is_int' ) );
		$els[ $p ]['children'] = $kids;
		array_splice( $els, $last + 1, 0, $new );
	} else {
		/* top-level order is the order of the flat array */
		$roots = array_values( array_map( fn( $e ) => $e['id'], array_filter( $els, fn( $e ) => empty( $e['parent'] ) ) ) );
		$i = bx_at( $roots, $at );
		$where = $i < count( $roots ) ? bx_pos( $els, $roots[ $i ] ) : count( $els );
		array_splice( $els, $where, 0, $new );
	}
	$els = array_values( $els );
	return $root;
}

/**
 * A copy of an element and everything inside it with fresh ids, ready for bx_insert into this or another tree.
 * $taken: ids already used in the target tree. Settings that name copied ids (CSS selectors, interactions) are rewritten too.
 */
function bx_copy( array $els, $id, array $target_els = [], $keep_css_ids = false ) {
	$ids = bx_subtree( $els, $id );
	if ( ! $ids ) { bx_die( "bx_copy: element $id not found" ); }
	$taken = array_fill_keys( array_merge( array_column( $els, 'id' ), array_column( $target_els, 'id' ) ), true );
	$map = [];
	foreach ( $ids as $old ) { $map[ $old ] = bx_new_id( $taken ); }
	$by = array_column( $els, null, 'id' );
	$out = [];
	foreach ( $ids as $old ) {
		$e = $by[ $old ];
		$e['id'] = $map[ $old ];
		$e['parent'] = isset( $map[ $e['parent'] ?? '' ] ) ? $map[ $e['parent'] ] : ( $e['parent'] ?? 0 );
		$e['children'] = array_map( fn( $c ) => $map[ $c ] ?? $c, $e['children'] ?? [] );
		foreach ( [ 'settings', 'selectors' ] as $k ) {   /* custom selectors (2.0+) can name copied ids too */
			if ( ! isset( $e[ $k ] ) || ! is_array( $e[ $k ] ) ) { continue; }
			$json = bx_json( $e[ $k ] );
			foreach ( $map as $o => $n ) { $json = str_replace( [ "brxe-$o", "\"$o\"" ], [ "brxe-$n", "\"$n\"" ], $json ); }
			$e[ $k ] = json_decode( $json, true ) ?: [];
		}
		$e['settings'] = $e['settings'] ?? [];
		if ( isset( $e['settings']['_cssId'] ) && ! $keep_css_ids ) { $e['settings']['_cssId'] .= '-copy'; }
		$out[] = $e;
	}
	return $out;
}

/** Removes an element and everything inside it. Returns how many elements were removed. */
function bx_remove( array &$els, $id ) {
	$e = bx_el( $els, $id );
	if ( ! $e ) { bx_die( "bx_remove: element $id not found" ); }
	$gone = bx_subtree( $els, $id );
	foreach ( $els as &$x ) {
		if ( ! empty( $x['children'] ) && in_array( $id, $x['children'], true ) ) { $x['children'] = array_values( array_diff( $x['children'], [ $id ] ) ); }
	}
	unset( $x );
	$els = array_values( array_filter( $els, fn( $x ) => ! in_array( $x['id'], $gone, true ) ) );
	return count( $gone );
}

/** Problems that would break the builder or the page. Empty array = fine. */
function bx_check( array $els ) {
	$p = [];
	if ( array_values( $els ) !== $els ) { $p[] = 'the element list is not a plain list (call array_values)'; }
	$by = []; $listed = [];
	foreach ( $els as $e ) {
		if ( empty( $e['id'] ) || empty( $e['name'] ) ) { $p[] = 'an element without id or name: ' . json_encode( $e ); continue; }
		if ( isset( $by[ $e['id'] ] ) ) { $p[] = "duplicate id {$e['id']}"; }
		if ( isset( $e['settings'] ) && ! is_array( $e['settings'] ) ) { $p[] = "{$e['id']} settings is not an array"; }
		$by[ $e['id'] ] = $e;
	}
	/* ids are compared as text: older Bricks used all-digit ids, which PHP turns into integer array keys */
	foreach ( $by as $id => $e ) {
		$id = (string) $id;
		foreach ( $e['children'] ?? [] as $c ) {
			$c = (string) $c;
			if ( ! isset( $by[ $c ] ) ) { $p[] = "$id lists a missing child $c"; continue; }
			if ( (string) ( $by[ $c ]['parent'] ?? '' ) !== $id ) { $p[] = "$c is listed under $id but its parent is " . json_encode( $by[ $c ]['parent'] ?? null ); }
			if ( isset( $listed[ $c ] ) ) { $p[] = "$c is listed under both {$listed[ $c ]} and $id"; }
			$listed[ $c ] = $id;
		}
	}
	foreach ( $by as $id => $e ) {
		if ( empty( $e['parent'] ) ) { continue; }
		if ( ! isset( $by[ (string) $e['parent'] ] ) ) { $p[] = "$id has a missing parent {$e['parent']}"; }
		elseif ( ! isset( $listed[ (string) $id ] ) ) { $p[] = "$id is not in its parent's children list, so it never renders"; }
	}
	return $p;
}

/** Problems in $after that $before did not already have. */
function bx_check_new( array $before, array $after ) { return array_values( array_diff( bx_check( array_values( $after ) ), bx_check( array_values( $before ) ) ) ); }
/** True for problems that only mean "this element never renders" (orphans), as opposed to ones that break the builder. */
function bx_is_orphan_problem( $p ) { return (bool) preg_match( '/has a missing parent|never renders/', $p ); }

/* ---------- diff: what a change does, in words ---------- */

function bx_is_tree( $v ) { return is_array( $v ) && $v && array_values( $v ) === $v && is_array( $v[0] ) && isset( $v[0]['id'], $v[0]['name'] ) && array_key_exists( 'parent', $v[0] ); }
function bx_is_idlist( $v ) { return is_array( $v ) && $v && array_values( $v ) === $v && is_array( $v[0] ) && isset( $v[0]['id'] ); }
function bx_short( $v, $n = 70 ) {
	$s = is_string( $v ) ? '"' . $v . '"' : ( $v === null ? 'null' : ( is_bool( $v ) ? ( $v ? 'true' : 'false' ) : ( is_scalar( $v ) ? (string) $v : bx_json( $v ) ) ) );
	return mb_strimwidth( preg_replace( '/\s+/', ' ', $s ), 0, $n, '…' );
}
function bx_flat( $v, $p = '' ) {
	if ( ! is_array( $v ) ) { return [ $p => $v ]; }
	if ( ! $v ) { return $p === '' ? [] : [ $p => [] ]; }
	$o = [];
	foreach ( $v as $k => $x ) { $o += bx_flat( $x, $p === '' ? (string) $k : "$p.$k" ); }
	return $o;
}
function bx_diff_flat( $a, $b, $prefix = '' ) {
	$fa = bx_flat( $a ); $fb = bx_flat( $b ); $out = [];
	/* an empty array on one side that gained (or lost) keys on the other is reported through those keys only */
	$deeper = fn( $k, $f ) => (bool) array_filter( array_keys( $f ), fn( $x ) => strpos( (string) $x, $k . '.' ) === 0 );
	foreach ( $fa as $k => $x ) { if ( $x === [] && $deeper( $k, $fb ) ) { unset( $fa[ $k ] ); } }
	foreach ( $fb as $k => $x ) { if ( $x === [] && $deeper( $k, $fa ) ) { unset( $fb[ $k ] ); } }
	foreach ( $fa + $fb as $k => $x ) {
		$ha = array_key_exists( $k, $fa ); $hb = array_key_exists( $k, $fb );
		if ( $ha && $hb && $fa[ $k ] === $fb[ $k ] ) { continue; }
		$out[] = $prefix . ( $k === '' ? '(value)' : $k ) . ': ' . ( $ha ? bx_short( $fa[ $k ] ) : '(none)' ) . ' → ' . ( $hb ? bx_short( $fb[ $k ] ) : '(removed)' );
	}
	return $out;
}
/** An envelope value made readable for a diff: custom selectors are keyed by their selector text instead of list position. */
function bx_env_value( $key, $v ) {
	if ( $key !== 'selectors' || ! is_array( $v ) ) { return $v; }
	$o = [];
	foreach ( $v as $i => $s ) {
		$k = is_array( $s ) && isset( $s['selector'] ) && is_string( $s['selector'] ) && $s['selector'] !== '' ? $s['selector'] : ( is_array( $s ) && isset( $s['id'] ) ? '#' . $s['id'] : (string) $i );
		if ( isset( $o[ $k ] ) ) { $k .= ' (' . ( $s['id'] ?? $i ) . ')'; }
		$o[ $k ] = is_array( $s ) ? array_diff_key( $s, [ 'id' => 1, 'selector' => 1 ] ) : $s;
	}
	return $o;
}
/** Readable lines describing how $after differs from $before (element trees, id lists or any value). */
function bx_diff( $before, $after ) {
	if ( bx_is_tree( $before ) || bx_is_tree( $after ) ) {
		$A = array_values( (array) $before ); $B = array_values( (array) $after );
		$a = array_column( $A, null, 'id' ); $b = array_column( $B, null, 'id' );
		$name = fn( $e ) => $e['name'] . ' ' . $e['id'] . ( ! empty( $e['settings']['_cssId'] ) ? ' #' . $e['settings']['_cssId'] : '' ) . ( ! empty( $e['label'] ) ? ' [' . $e['label'] . ']' : '' );
		$out = [];
		foreach ( $b as $id => $e ) {
			if ( isset( $a[ $id ] ) || ( ! empty( $e['parent'] ) && isset( $b[ $e['parent'] ] ) && ! isset( $a[ $e['parent'] ] ) ) ) { continue; }
			$n = count( bx_subtree( $B, $id ) ) - 1;
			$out[] = '+ ' . $name( $e ) . ' under ' . ( $e['parent'] ?: 'the top level' ) . ( $n ? " (with $n inside)" : '' );
		}
		foreach ( $a as $id => $e ) {
			if ( isset( $b[ $id ] ) || ( ! empty( $e['parent'] ) && isset( $a[ $e['parent'] ] ) && ! isset( $b[ $e['parent'] ] ) ) ) { continue; }
			$n = count( bx_subtree( $A, $id ) ) - 1;
			$out[] = '- ' . $name( $e ) . ( $n ? " (with $n inside)" : '' );
		}
		foreach ( $b as $id => $e ) {
			if ( ! isset( $a[ $id ] ) ) { continue; }
			$o = $a[ $id ];
			if ( ( $o['parent'] ?? 0 ) != ( $e['parent'] ?? 0 ) ) { $out[] = '~ ' . $name( $e ) . ' moved from ' . ( $o['parent'] ?: 'the top level' ) . ' to ' . ( $e['parent'] ?: 'the top level' ); }
			foreach ( [ 'name', 'label', 'cid' ] as $k ) { if ( ( $o[ $k ] ?? null ) !== ( $e[ $k ] ?? null ) ) { $out[] = "~ $id $k: " . bx_short( $o[ $k ] ?? null ) . ' → ' . bx_short( $e[ $k ] ?? null ); } }
			foreach ( bx_diff_flat( $o['settings'] ?? [], $e['settings'] ?? [] ) as $l ) { $out[] = '~ ' . $name( $e ) . ' ' . $l; }
			/* the rest of the envelope: custom selectors (2.0+), themeStyles, component instance values (properties, variant, slot children) */
			foreach ( array_diff( array_unique( array_merge( array_keys( $o ), array_keys( $e ) ) ), [ 'id', 'name', 'parent', 'children', 'settings', 'label', 'cid' ] ) as $k ) {
				foreach ( bx_diff_flat( bx_env_value( $k, $o[ $k ] ?? null ), bx_env_value( $k, $e[ $k ] ?? null ), "$k." ) as $l ) { $out[] = '~ ' . $name( $e ) . ' ' . $l; }
			}
			$ca = array_values( array_intersect( $o['children'] ?? [], $e['children'] ?? [] ) ); $cb = array_values( array_intersect( $e['children'] ?? [], $o['children'] ?? [] ) );
			if ( $ca !== $cb ) { $out[] = '~ ' . $name( $e ) . ' children reordered'; }
		}
		$ra = array_column( array_filter( $A, fn( $e ) => empty( $e['parent'] ) ), 'id' ); $rb = array_column( array_filter( $B, fn( $e ) => empty( $e['parent'] ) ), 'id' );
		if ( array_values( array_intersect( $ra, $rb ) ) !== array_values( array_intersect( $rb, $ra ) ) ) { $out[] = '~ top-level order changed'; }
		return $out;
	}
	if ( bx_is_idlist( $before ) || bx_is_idlist( $after ) ) {
		$a = array_column( (array) $before, null, 'id' ); $b = array_column( (array) $after, null, 'id' );
		$label = fn( $x ) => ( isset( $x['name'] ) && is_string( $x['name'] ) ? $x['name'] . ' ' : '' ) . '(' . $x['id'] . ')';
		$out = [];
		foreach ( array_diff_key( $b, $a ) as $x ) { $out[] = '+ ' . $label( $x ); }
		foreach ( array_diff_key( $a, $b ) as $x ) { $out[] = '- ' . $label( $x ); }
		foreach ( array_intersect_key( $b, $a ) as $id => $x ) {
			$o = $a[ $id ]; unset( $o['modified'], $o['user_id'], $x['modified'], $x['user_id'] );
			foreach ( bx_diff_flat( $o, $x ) as $l ) { $out[] = '~ ' . $label( $b[ $id ] ) . ' ' . $l; }
		}
		return $out;
	}
	return bx_diff_flat( $before, $after );
}
function bx_print_diff( array $lines, $max = 60 ) {
	foreach ( array_slice( $lines, 0, $max ) as $l ) { bx_log( "  $l" ); }
	if ( count( $lines ) > $max ) { bx_log( '  … and ' . ( count( $lines ) - $max ) . ' more' ); }
}

/* ---------- backups: a file you can diff, restore, and build a push package from ---------- */

/**
 * Writes the current values of $targets to $file, only the first time (so the file keeps the state before your work).
 * Targets: [ 120, 'content' ], [ 45, 'header' ], [ 120, 'settings' ], or an option name such as 'bricks_global_classes'.
 */
function bx_backup( $file, array $targets ) {
	$old = file_exists( $file ) ? bx_backup_read( $file ) : [];
	$data = $old;
	foreach ( $targets as $t ) {
		$k = is_array( $t ) ? 'post:' . (int) $t[0] . ':' . bx_key( $t[1] ) : "option:$t";
		if ( array_key_exists( $k, $data ) ) { continue; }
		if ( is_array( $t ) ) { $m = get_post_meta( (int) $t[0], bx_key( $t[1] ) ); $data[ $k ] = $m ? $m[0] : null; }
		else { $data[ $k ] = get_option( $t, null ); }
	}
	if ( $data === $old ) { return false; }
	file_put_contents( $file, gzencode( bx_json( $data ), 9 ) );
	if ( bx_backup_read( $file ) !== json_decode( bx_json( $data ), true ) ) { bx_die( "backup $file did not read back correctly" ); }
	bx_log( 'backup: ' . implode( ', ', array_keys( array_diff_key( $data, $old ) ) ) . " -> $file" );
	return true;
}
function bx_backup_read( $file ) { return json_decode( gzdecode( file_get_contents( $file ) ), true ); }

/** Puts back what $file holds (all keys, or only those in $only). Goes through the same safe writes as bx_save. */
function bx_restore( $file, array $only = [] ) {
	foreach ( bx_backup_read( $file ) as $k => $v ) {
		if ( $only && ! in_array( $k, $only, true ) ) { continue; }
		if ( preg_match( '/^post:(\d+):(.+)$/', $k, $m ) ) {
			if ( $v === null ) { bx_log( "$k had no value before; left as is" ); continue; }
			$area = bx_area( $m[2] );
			$area === 'settings' ? bx_save_settings( (int) $m[1], $v ) : bx_save( (int) $m[1], $area, $v );
		} elseif ( strpos( $k, 'option:' ) === 0 ) {
			$name = substr( $k, 7 );
			if ( $v === null ) {   /* the option did not exist when the backup was taken: remove it again (writing null would store '') */
				wp_cache_delete( $name, 'options' ); wp_cache_delete( 'alloptions', 'options' );
				if ( get_option( $name, null ) === null ) { bx_log( "$name: unchanged (absent in the backup and now)" ); continue; }
				if ( bx_flag( 'dry' ) ) { bx_log( "$name: would be deleted (absent in the backup); DRY RUN" ); continue; }
				bx_guard_write( "option $name" );
				delete_option( $name ); wp_cache_delete( $name, 'options' ); wp_cache_delete( 'alloptions', 'options' );
				if ( get_option( $name, null ) !== null ) { bx_die( "$name: NOT DELETED" ); }
				bx_log( "$name: deleted (it did not exist when the backup was taken)" );
				bx_regen_all();
				continue;
			}
			$name === 'bricks_global_classes' ? bx_save_classes( $v ) : bx_save_option( $name, $v );
		}
	}
}

/* ---------- saving ---------- */

/** A WordPress revision holding all Bricks areas and page settings, like the builder makes. Returns its id or null. */
function bx_snapshot( $post_id, $area = 'content' ) {
	if ( method_exists( '\Bricks\Abilities\Save_Pipeline', 'take_revision_snapshot' ) ) {
		$m = new ReflectionMethod( '\Bricks\Abilities\Save_Pipeline', 'take_revision_snapshot' );
		$m->setAccessible( true );
		$r = $m->invoke( null, $post_id, $area );
		return is_wp_error( $r ) ? null : $r;
	}
	add_filter( 'wp_save_post_revision_check_for_changes', '__return_false' );
	$rev = wp_save_post_revision( $post_id );
	remove_filter( 'wp_save_post_revision_check_for_changes', '__return_false' );
	if ( ! $rev || is_wp_error( $rev ) ) { return null; }
	foreach ( [ 'content', 'header', 'footer', 'settings' ] as $a ) {
		$v = get_post_meta( $post_id, bx_key( $a ), true );
		if ( ! empty( $v ) ) { update_metadata( 'post', $rev, bx_key( $a ), wp_slash( $v ) ); }
	}
	return $rev;
}

/**
 * Saves an element list. Order of checks: tree, unchanged, compare-and-swap, diff (dry=1 stops here), live-site guard,
 * editor lock. Then revision, write, read-back, CSS file, rendered-page check (verify=0 skips it).
 */
function bx_save( $post_id, $area, array $els ) {
	bx_need_bricks();
	if ( ! \Bricks\Capabilities::current_user_can_use_builder( $post_id ) ) { bx_user( null, $post_id ); }
	$key = bx_key( $area ); $slot = "post:$post_id:$key"; $label = "post $post_id $area";
	$els = array_values( $els );
	$current = get_post_meta( $post_id, $key, true );
	/* refuse only problems this change introduces: many real pages carry harmless orphans from old edits */
	if ( $problems = bx_check_new( is_array( $current ) ? $current : [], $els ) ) { bx_die( "$label not saved, the change breaks the tree:\n- " . implode( "\n- ", $problems ) ); }
	if ( serialize( $current ) === serialize( $els ) ) { bx_log( "$label: unchanged" ); return null; }
	bx_cas( $slot, $current, $label );
	$diff = bx_diff( is_array( $current ) ? $current : [], $els );
	bx_log( "$label: " . count( $diff ) . ' change' . ( count( $diff ) === 1 ? '' : 's' ) );
	bx_print_diff( $diff );
	if ( bx_flag( 'dry' ) ) { bx_log( "$label: DRY RUN, nothing written" ); return null; }
	bx_guard_write( $label );
	bx_lock_check( $post_id );
	bx_draft_check( $post_id );
	$rev = bx_snapshot( $post_id, $area );
	update_post_meta( $post_id, $key, wp_slash( $els ) );
	wp_cache_delete( $post_id, 'post_meta' );
	if ( serialize( get_post_meta( $post_id, $key, true ) ) !== serialize( $els ) ) { bx_die( "$label: NOT SAVED (the value read back differs; is the user allowed to use the builder?)" ); }
	bx_seen( $slot, $els );
	bx_css_file( $post_id, $area, $els );
	bx_log( "$label: saved " . count( $els ) . ' elements, revision ' . ( $rev ?: 'none' ) );
	if ( bx_flag( 'verify', true ) ) {
		$a = is_array( $current ) ? array_column( $current, null, 'id' ) : [];
		$touched = array_column( array_filter( $els, fn( $e ) => ! isset( $a[ $e['id'] ] ) || serialize( $a[ $e['id'] ] ) !== serialize( $e ) ), 'id' );
		bx_verify( $post_id, $area, $touched );
	}
	return $rev;
}

/** Saves page settings (custom CSS, custom scripts, body classes...), with the same checks as bx_save. */
function bx_save_settings( $post_id, array $settings ) {
	bx_need_bricks();
	$key = '_bricks_page_settings'; $slot = "post:$post_id:$key"; $label = "post $post_id settings";
	$current = get_post_meta( $post_id, $key, true );
	if ( serialize( $current ) === serialize( $settings ) ) { bx_log( "$label: unchanged" ); return null; }
	bx_cas( $slot, $current, $label );
	$diff = bx_diff( is_array( $current ) ? $current : [], $settings );
	bx_log( "$label: " . count( $diff ) . ' changes' ); bx_print_diff( $diff );
	if ( bx_flag( 'dry' ) ) { bx_log( "$label: DRY RUN, nothing written" ); return null; }
	bx_guard_write( $label );
	bx_lock_check( $post_id );
	$rev = bx_snapshot( $post_id, 'content' );
	update_post_meta( $post_id, $key, wp_slash( $settings ) );
	wp_cache_delete( $post_id, 'post_meta' );
	if ( serialize( get_post_meta( $post_id, $key, true ) ) !== serialize( $settings ) ) { bx_die( "$label: NOT SAVED as given (compare backslashes in custom scripts)" ); }
	bx_seen( $slot, $settings );
	bx_log( "$label: saved, revision " . ( $rev ?: 'none' ) );
	return $rev;
}

/** Saves the global classes list after checking ids and names are unique. */
function bx_save_classes( array $classes ) {
	bx_need_bricks();
	$classes = array_values( $classes );
	foreach ( [ 'id', 'name' ] as $f ) {
		$v = array_column( $classes, $f );
		if ( count( $v ) !== count( $classes ) ) { bx_die( "every global class needs an $f" ); }
		if ( count( $v ) !== count( array_unique( $v ) ) ) { bx_die( 'duplicate global class ' . $f . ': ' . implode( ', ', array_keys( array_filter( array_count_values( $v ), fn( $n ) => $n > 1 ) ) ) ); }
	}
	$r = bx_save_option( 'bricks_global_classes', $classes, 'bricks_global_classes_timestamp' );
	bx_class_names( true );
	return $r;
}

/** Saves a Bricks option (bricks_global_variables, bricks_color_palette, bricks_theme_styles, bricks_components...). */
function bx_save_option( $name, $value, $timestamp_option = null ) {
	$current = get_option( $name, null );
	if ( serialize( $current ) === serialize( $value ) ) { bx_log( "$name: unchanged" ); return false; }
	bx_cas( "option:$name", $current, "option $name" );
	$diff = bx_diff( $current ?? [], $value );
	bx_log( "$name: " . count( $diff ) . ' changes' ); bx_print_diff( $diff );
	if ( bx_flag( 'dry' ) ) { bx_log( "$name: DRY RUN, nothing written" ); return false; }
	bx_guard_write( "option $name" );
	update_option( $name, $value );
	if ( $timestamp_option ) { update_option( $timestamp_option, time() ); }
	wp_cache_delete( $name, 'options' ); wp_cache_delete( 'alloptions', 'options' );
	if ( serialize( get_option( $name ) ) !== serialize( $value ) ) { bx_die( "$name: NOT SAVED" ); }
	bx_seen( "option:$name", $value );
	bx_log( "$name: saved" );
	bx_regen_all();
	return true;
}

/* ---------- CSS files (only when Bricks > Settings > Performance > CSS loading method = External files) ---------- */

function bx_css_mode() { return \Bricks\Database::get_setting( 'cssLoading' ) === 'file' ? 'file' : 'inline'; }
function bx_css_file( $post_id, $area, array $els ) {
	if ( bx_css_mode() !== 'file' ) { return; }
	$f = \Bricks\Assets_Files::generate_post_css_file( $post_id, $area, $els );
	bx_log( 'css file: ' . ( $f ?: 'none written' ) );
}
function bx_regen_all() {
	if ( bx_css_mode() !== 'file' ) { return; }
	$n = \Bricks\Assets_Files::regenerate_css_files();
	bx_log( 'css files regenerated: ' . count( (array) $n ) );
}

/* ---------- verify: does the saved change render? ---------- */

/** Problems in a block of CSS that make browsers drop the rules after it. */
function bx_css_problems( $css ) {
	$s = preg_replace( '#/\*.*?\*/#s', '', $css );
	$s = preg_replace( '/"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'/s', '""', $s );
	$p = [];
	if ( substr_count( $s, '{' ) !== substr_count( $s, '}' ) ) { $p[] = 'unbalanced { } (' . substr_count( $s, '{' ) . ' vs ' . substr_count( $s, '}' ) . ')'; }
	if ( substr_count( $s, '(' ) !== substr_count( $s, ')' ) ) { $p[] = 'unbalanced ( ) (' . substr_count( $s, '(' ) . ' vs ' . substr_count( $s, ')' ) . ')'; }
	if ( strpos( $s, '%root%' ) !== false ) { $p[] = '%root% printed literally'; }
	return $p;
}
/** The URL where a post's Bricks data can be seen, or null (drafts, section templates, popups). */
function bx_view_url( $post_id, $area ) {
	$p = get_post( $post_id );
	if ( ! $p ) { return null; }
	if ( $p->post_type === 'bricks_template' ) {
		/* a published header/footer shows on the front page when its conditions match there, or as the default
		   template when no other one matches (unless "Disable default templates" is on) */
		return $p->post_status === 'publish' && in_array( $area, [ 'header', 'footer' ], true ) ? home_url( '/' ) : null;
	}
	return $p->post_status === 'publish' && is_post_type_viewable( $p->post_type ) ? get_permalink( $p ) : null;
}
/**
 * Checks that a post's Bricks data renders: the page (or a server render when there is no public URL) answers,
 * shows the expected elements, has balanced CSS, no %root%, no code-signature errors and no PHP errors.
 * Prints PASS/FAIL lines and returns the list of problems.
 */
function bx_verify( $post_id, $area = 'content', array $expect = [] ) {
	$els = bx_get( $post_id, $area );
	$by = array_column( $els, null, 'id' );
	$problems = []; $notes = [];
	$url = bx_view_url( $post_id, $area );
	/* Bricks maintenance / coming-soon mode serves visitors a placeholder (503 or 200), so a logged-out fetch cannot see the page */
	$mm = (string) ( get_option( 'bricks_global_settings', [] )['maintenanceMode'] ?? '' );
	if ( $url && in_array( $mm, [ 'maintenance', 'comingSoon' ], true ) ) { $notes[] = "Bricks $mm mode is on, so visitors get its placeholder; checked a server render instead"; $url = null; }
	if ( $url ) {
		$r = wp_remote_get( add_query_arg( 'bxv', time(), $url ), [ 'sslverify' => false, 'timeout' => 45, 'headers' => [ 'Cache-Control' => 'no-cache' ] ] );
		if ( is_wp_error( $r ) ) { bx_warn( "verify: could not fetch $url (" . $r->get_error_message() . '); checking a server render instead' ); $url = null; }
		else {
			$code = wp_remote_retrieve_response_code( $r ); $html = wp_remote_retrieve_body( $r );
			if ( $code !== 200 ) { $problems[] = "HTTP $code from $url"; }
			preg_match_all( '#<style[^>]*>(.*?)</style>#s', $html, $m );
			$css = $m[1];
			if ( preg_match_all( '#<link[^>]+href=["\']([^"\']+/bricks/css/[^"\']+\.css[^"\']*)["\']#', $html, $lm ) ) {
				foreach ( $lm[1] as $href ) { $cr = wp_remote_get( html_entity_decode( $href ), [ 'sslverify' => false, 'timeout' => 30 ] ); if ( ! is_wp_error( $cr ) ) { $css[] = wp_remote_retrieve_body( $cr ); } }
			}
			foreach ( $css as $i => $block ) { foreach ( bx_css_problems( $block ) as $p ) { $problems[] = "CSS block $i: $p"; } }
			$notes[] = "fetched $url (" . strlen( $html ) . ' bytes, ' . count( $css ) . ' style blocks)';
		}
	}
	if ( ! $url ) {
		$level = ob_get_level(); ob_start();
		$html = (string) \Bricks\Frontend::render_data( $els, $area === 'settings' ? 'content' : $area, $post_id );
		$stray = ob_get_clean();
		while ( ob_get_level() > $level ) { ob_end_clean(); }
		$html .= $stray;
		$notes[] = 'server render (' . strlen( $html ) . ' bytes; no public URL for this post)';
	}
	if ( preg_match( '#<b>(Warning|Notice|Fatal error|Parse error|Deprecated)</b>:\s*([^<]{0,160})#', $html, $m ) || preg_match( '#(Fatal error|Parse error): ([^\n<]{0,160})#', $html, $m ) ) { $problems[] = "PHP error in the page: $m[1]: $m[2]"; }
	if ( strpos( $html, '%root%' ) !== false ) { $problems[] = '%root% appears in the page (written directly into custom CSS; use #brxe-<id>)'; }
	if ( preg_match( '/(Invalid signature|No signature|Code execution is disabled)/', $html, $m ) ) { $problems[] = "Code element shows \"$m[1]\""; }
	$missing = [];
	foreach ( $expect as $id ) {
		if ( ! isset( $by[ $id ] ) ) { continue; }
		$skip = false;
		foreach ( array_merge( [ $id ], bx_ancestors( $els, $id ) ) as $x ) { $s = $by[ $x ]['settings'] ?? []; if ( ! empty( $s['_conditions'] ) || ! empty( $s['hasLoop'] ) || ! empty( $by[ $x ]['cid'] ) ) { $skip = true; } }
		if ( $skip || ! empty( $by[ $id ]['settings']['_hidden'] ) ) { continue; }
		$cid = $by[ $id ]['settings']['_cssId'] ?? '';
		if ( strpos( $html, 'brxe-' . $id ) === false && ( $cid === '' || strpos( $html, 'id="' . $cid . '"' ) === false ) ) { $missing[] = $id; }
	}
	if ( $missing ) { $problems[] = 'not in the rendered HTML: ' . implode( ', ', array_slice( $missing, 0, 12 ) ) . ( count( $missing ) > 12 ? ' …' : '' ) . ' (page cache? conditions? wrong template?)'; }
	bx_log( 'verify post ' . $post_id . ' ' . $area . ': ' . ( $problems ? 'FAIL' : 'PASS' ) . ' (' . implode( '; ', $notes ) . ( $expect ? ', ' . count( $expect ) . ' changed elements checked' : '' ) . ')' );
	foreach ( $problems as $p ) { bx_log( "  - $p" ); }
	return $problems;
}
