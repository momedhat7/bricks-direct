<?php
/**
 * Run Bricks abilities (the operations behind the official Bricks MCP) straight from WP-CLI. No MCP server or connector needed.
 *
 *   ability.php status                         can abilities run here? what is switched off, and why
 *   ability.php list [filter]                  every ability: name, enabled, read-only / destructive, summary
 *   ability.php describe <name>                full description, input schema, output schema, annotations
 *   ability.php run <name> [json|@file|-]      execute (json inline, from a file, or from stdin) and print the result as JSON
 *       out=<file>     write the result to a file and print only its size and top-level keys (for big reads)
 *       user=<id>      act as this user (default: the first admin who can use the builder)
 *
 * <name> can be written as bricks/get-page-elements, bricks-get-page-elements (the MCP tool name) or get-page-elements.
 * Needs WordPress with the Abilities API (core since 6.9) and Bricks 2.4+ with abilities switched on (Bricks > Settings > AI).
 */
require_once __DIR__ . '/bx.php';
$pos = bx_args( $args ?? [] );
$opts = [ 'out' => bx_conf( 'out' ), 'user' => bx_conf( 'user' ) ];
$cmd = $pos[0] ?? 'status';
$J = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
$norm = function ( $n ) {
	if ( strpos( $n, '/' ) !== false ) { return $n; }
	if ( strpos( $n, 'bricks-' ) === 0 ) { return 'bricks/' . substr( $n, 7 ); }
	return "bricks/$n";
};
$ann = function ( $a ) {
	$x = $a->get_meta()['annotations'] ?? [];
	return implode( ',', array_keys( array_filter( [ 'read-only' => ! empty( $x['readonly'] ), 'destructive' => ! empty( $x['destructive'] ), 'idempotent' => ! empty( $x['idempotent'] ) ] ) ) );
};

if ( $cmd === 'status' ) {
	global $wp_version;
	$gs = get_option( 'bricks_global_settings', [] );
	$mcp = get_option( 'bricks_mcp_settings', [] );
	bx_log( 'WordPress ' . $wp_version . ' | Abilities API: ' . ( function_exists( 'wp_get_abilities' ) ? 'yes' : 'NO (needs WordPress 6.9+ or the Abilities API plugin)' ) );
	bx_log( 'Bricks ' . ( defined( 'BRICKS_VERSION' ) ? BRICKS_VERSION : 'not active' ) . ' | abilities setting (Bricks > Settings > AI): ' . ( ! empty( $gs['abilitiesApi'] ) ? 'on' : 'OFF' )
		. ' | AI/MCP switch: ' . ( ( $mcp['enabled'] ?? true ) ? 'on' : 'OFF' ) . ( defined( 'BRICKS_DISABLE_MCP' ) && BRICKS_DISABLE_MCP ? ' | BRICKS_DISABLE_MCP constant set' : '' ) );
	if ( function_exists( 'wp_get_abilities' ) ) {
		$b = array_filter( array_keys( wp_get_abilities() ), fn( $n ) => strpos( $n, 'bricks/' ) === 0 );
		bx_log( count( $b ) . ' bricks/* abilities registered' . ( $b ? '. Use them (route A).' : '. Route A is unavailable: switch abilities on (ask the user first) or use the direct route (bx.php).' ) );
	}
	bx_log( 'The mcp-adapter plugin is not needed to run abilities from WP-CLI.' );
	return;
}

if ( ! function_exists( 'wp_get_abilities' ) ) { bx_die( 'this WordPress has no Abilities API (WordPress 6.9+ or the Abilities API plugin). Use the direct route (bx.php).' ); }

if ( $cmd === 'list' ) {
	$f = $pos[1] ?? '';
	$enabled = null;
	if ( $st = wp_get_ability( 'bricks/list-ability-status' ) ) {
		bx_user( $opts['user'] ?? null );
		$r = $st->execute( [ 'includeDisabled' => true ] );
		if ( ! is_wp_error( $r ) ) { $enabled = array_column( $r['abilities'] ?? [], 'enabled', 'name' ); }
	}
	foreach ( wp_get_abilities() as $n => $a ) {
		$line = sprintf( '%-48s %-28s %s', $n, $ann( $a ) . ( $enabled !== null && isset( $enabled[ $n ] ) && ! $enabled[ $n ] ? ' DISABLED' : '' ), mb_strimwidth( preg_replace( '/\s+/', ' ', $a->get_description() ), 0, 110, '…' ) );
		if ( $f && stripos( $line, $f ) === false ) { continue; }
		bx_log( $line );
	}
	return;
}

$name = $norm( $pos[1] ?? '' );
$a = wp_get_ability( $name );
if ( ! $a ) { bx_die( "no ability $name here. It may be disabled under Bricks > Settings > AI, or not exist in this Bricks version (ability.php list)." ); }

if ( $cmd === 'describe' ) {
	bx_log( "$name: " . $a->get_label() . ' [' . $ann( $a ) . ']' );
	bx_log( $a->get_description() );
	bx_log( "\ninput schema:\n" . wp_json_encode( $a->get_input_schema(), $J ) );
	bx_log( "\noutput schema:\n" . wp_json_encode( $a->get_output_schema(), $J ) );
	return;
}

if ( $cmd !== 'run' ) { bx_die( "unknown command $cmd (status, list, describe, run)" ); }
$raw = $pos[2] ?? '';
if ( $raw === '-' ) { $raw = file_get_contents( 'php://stdin' ); }
elseif ( strpos( $raw, '@' ) === 0 ) { $raw = file_get_contents( substr( $raw, 1 ) ); }
$input = null;
if ( trim( $raw ) !== '' ) {
	$input = json_decode( $raw, true );
	if ( json_last_error() !== JSON_ERROR_NONE ) { bx_die( 'input is not valid JSON: ' . json_last_error_msg() ); }
	if ( $input === [] ) { $input = null; }
}
bx_user( $opts['user'] ?? null );
$readonly = ! empty( $a->get_meta()['annotations']['readonly'] );
if ( ! $readonly ) {
	/* the same guards as direct writes: live sites need confirm=production; an open builder would overwrite the change */
	if ( bx_flag( 'dry' ) ) {
		$props = $a->get_input_schema()['properties'] ?? [];
		if ( ! isset( $props['dryRun'] ) ) { bx_die( "$name has no dryRun input, so dry=1 cannot preview it. Look for a preview-* ability (ability.php list preview) instead." ); }
		$input = (array) $input + [ 'dryRun' => true ];
	} elseif ( empty( $input['dryRun'] ) ) {
		bx_guard_write( "ability $name" );
		/* every post the input names, at any depth (commit-exact-site-edits nests them inside operations) */
		$pids = [];
		$walk = function ( $v ) use ( &$walk, &$pids ) { if ( ! is_array( $v ) ) { return; } foreach ( $v as $k => $x ) { if ( in_array( $k, [ 'postId', 'post_id', 'targetPostId', 'templateId' ], true ) && is_numeric( $x ) ) { $pids[ (int) $x ] = true; } elseif ( is_array( $x ) ) { $walk( $x ); } } };
		$walk( $input );
		foreach ( array_keys( $pids ) as $pid ) { bx_lock_check( $pid ); }
	}
}
$lock_snap = ! empty( $pids ) ? bx_lock_snapshot( array_keys( $pids ) ) : []; $lock_since = time();
$r = $a->execute( $input );
if ( $lock_snap ) { bx_lock_restore( $lock_snap, $lock_since ); }   /* abilities lock what they write; don't leave it looking like an open builder */
if ( is_wp_error( $r ) ) {
	$out = [ 'error' => $r->get_error_code(), 'message' => $r->get_error_message(), 'data' => $r->get_error_data() ];
	fwrite( STDOUT, wp_json_encode( $out, $J ) . "\n" );
	if ( class_exists( 'WP_CLI' ) ) { WP_CLI::halt( 1 ); }
	exit( 1 );
}
$json = wp_json_encode( $r, $J );
if ( ! empty( $opts['out'] ) ) {
	file_put_contents( $opts['out'], $json );
	bx_log( "wrote {$opts['out']} (" . strlen( $json ) . ' bytes); top-level keys: ' . ( is_array( $r ) ? implode( ', ', array_keys( $r ) ) : gettype( $r ) ) );
} else {
	bx_log( $json );
}
