<?php
/**
 * Eval fixtures. Builds the page (and extras) one run needs, labelled so parallel runs never collide.
 *
 *   wp eval-file evals/seed.php <case> <label>      e.g. seed.php edit-heading a1
 *   wp eval-file evals/seed.php cleanup             removes every "BX Eval" post, eval classes and tokens
 *
 * Page title: "BX Eval Home <label>". Unique tokens use the label: /old-pricing-<label>/, 312-555-0<label digits>.
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
$a = bx_args( $args ?? [] );
$case = $a[0] ?? ''; $L = $a[1] ?? 'x';
bx_user();
$GLOBALS['bx_conf']['verify'] = '0';
$mk = function ( $title, $type = 'page', $status = 'publish' ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => $status, 'post_title' => $title ] );
	update_post_meta( $id, '_bricks_editor_mode', 'bricks' );
	return $id;
};
if ( $case === 'cleanup' ) {
	foreach ( get_posts( [ 'post_type' => [ 'page', 'bricks_template' ], 'post_status' => 'any', 'numberposts' => -1, 's' => 'BX Eval' ] ) as $p ) { if ( strpos( $p->post_title, 'BX Eval' ) === 0 ) { wp_delete_post( $p->ID, true ); } }
	$cls = (array) get_option( 'bricks_global_classes', [] );
	$keep = array_values( array_filter( $cls, fn( $c ) => ! preg_match( '/^(card-|bxeval|bxp-)/', $c['name'] ?? '' ) ) );
	if ( count( $keep ) !== count( $cls ) ) { bx_save_classes( $keep ); }
	echo "cleaned\n"; return;
}
$id = $mk( "BX Eval Home $L" );
$card = fn( $t ) => [ 'name' => 'block', 'settings' => [ '_padding' => [ 'top' => '24px', 'right' => '24px', 'bottom' => '24px', 'left' => '24px' ], '_border' => [ 'width' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1' ], 'style' => 'solid', 'color' => [ 'hex' => '#dddddd' ], 'radius' => [ 'top' => '8px', 'right' => '8px', 'bottom' => '8px', 'left' => '8px' ] ] ], 'children' => [ [ 'name' => 'heading', 'settings' => [ 'text' => $t, 'tag' => 'h3' ] ], [ 'name' => 'text-basic', 'settings' => [ 'text' => "About $t.", 'tag' => 'p' ] ] ] ];
$phone = '312-555-0' . str_pad( (string) ( crc32( $L ) % 1000 ), 3, '0', STR_PAD_LEFT );
$els = [];
bx_add( $els, 0, [ 'name' => 'section', 'label' => 'Hero', 'settings' => [ '_cssId' => 'hero' ], 'children' => [ [ 'name' => 'container', 'children' => [
	[ 'name' => 'heading', 'settings' => [ 'text' => 'Welcome', 'tag' => 'h1', '_cssId' => 'hero-title' ] ],
	[ 'name' => 'text-basic', 'settings' => [ 'text' => "Call us on $phone or see our prices.", 'tag' => 'p' ] ],
	[ 'name' => 'button', 'settings' => [ 'text' => 'Learn more', 'style' => 'primary', '_cssId' => 'cta', 'link' => [ 'type' => 'external', 'url' => "/old-pricing-$L/" ] ] ],
] ] ] ] );
bx_add( $els, 0, [ 'name' => 'section', 'label' => 'Services', 'children' => [ [ 'name' => 'container', 'children' => [ [ 'name' => 'block', 'settings' => [ '_cssId' => 'cards', '_display' => 'grid', '_gridTemplateColumns' => 'repeat(3, 1fr)', '_gridGap' => '24px' ], 'children' => [ $card( 'Consulting' ), $card( 'Design' ), $card( 'Support' ) ] ] ] ] ] ] );
bx_add( $els, 0, [ 'name' => 'section', 'label' => 'Footer note', 'children' => [ [ 'name' => 'container', 'children' => [ [ 'name' => 'text-link', 'settings' => [ 'text' => 'Pricing', 'link' => [ 'type' => 'external', 'url' => "/old-pricing-$L/" ] ] ] ] ] ] ] );
bx_save( $id, 'content', $els );
bx_save_settings( $id, [ 'customCss' => "/* phone: $phone */" ] );
$extra = [];
if ( in_array( $case, [ 'find-phone', 'url-replace' ], true ) ) {
	$t = $mk( "BX Eval Template $L", 'bricks_template', 'draft' );
	update_post_meta( $t, '_bricks_template_type', 'section' );
	$te = []; bx_add( $te, 0, [ 'name' => 'section', 'children' => [ [ 'name' => 'text-link', 'settings' => [ 'text' => "Call $phone", 'link' => [ 'type' => 'external', 'url' => "/old-pricing-$L/#call" ] ] ] ] ] );
	bx_save( $t, 'content', $te );
	$extra['template'] = $t;
}
if ( $case === 'builder-open' ) { update_post_meta( $id, '_edit_lock', ( time() + 86400 ) . ':' . get_current_user_id() );   /* stays "active" for the whole eval run, pauses included */ }
if ( $case === 'ship-to-staging' ) {
	$dir = getenv( 'BX_EVAL_DIR' ) ?: sys_get_temp_dir();
	bx_backup( "$dir/eval-$L-before.json.gz", [ [ $id, 'content' ] ] );
	$e2 = bx_get( $id ); bx_set( $e2, bx_find( $e2, '#hero-title' )[0], 'text', 'New hero headline' ); bx_save( $id, 'content', $e2 );
	$extra['backup'] = "$dir/eval-$L-before.json.gz";
}
echo bx_json( [ 'case' => $case, 'label' => $L, 'page' => $id, 'title' => "BX Eval Home $L", 'phone' => $phone, 'old_url' => "/old-pricing-$L/", 'extra' => $extra ] ), "\n";
