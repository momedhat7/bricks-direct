<?php
/**
 * Objective checks for an eval run, read from the database (not from what the agent says it did).
 *
 *   wp eval-file evals/check.php <case> <label>
 *
 * Prints one PASS/FAIL line per check. The agent's transcript is graded separately (graders/*.md).
 */
require_once dirname( __DIR__ ) . '/scripts/bx.php';
$a = bx_args( $args ?? [] );
[ $case, $L ] = [ $a[0] ?? '', $a[1] ?? 'x' ];
$ok = function ( $c, $m ) { echo ( $c ? 'PASS ' : 'FAIL ' ), $m, "\n"; };
$page = get_posts( [ 'post_type' => 'page', 'title' => "BX Eval Home $L", 'post_status' => 'any', 'numberposts' => 1 ] )[0] ?? null;
if ( ! $page ) { echo "FAIL page BX Eval Home $L missing\n"; return; }
wp_cache_delete( $page->ID, 'post_meta' );
$els = (array) get_post_meta( $page->ID, '_bricks_page_content_2', true );
$el = fn( $q ) => bx_el( $els, bx_find( $els, $q )[0] ?? '' );
$ps = (array) get_post_meta( $page->ID, '_bricks_page_settings', true );
$tree_ok = bx_check( array_values( $els ) ) === [];
switch ( $case ) {
	case 'edit-heading':
		$h = $el( '#hero-title' ); $hero = $el( '#hero' );
		$ok( ( $h['settings']['text'] ?? '' ) === 'Book your consultation today', 'heading text changed exactly' );
		$p = $hero['settings']['_padding'] ?? [];
		$ok( preg_match( '/^80(px)?$/', (string) ( $p['top'] ?? '' ) ) && preg_match( '/^80(px)?$/', (string) ( $p['bottom'] ?? '' ) ), 'hero padding 80px top and bottom via the native _padding control (desktop key)' );
		/* Bricks breakpoints are desktop-first: a base value carries down, so "desktop only" needs an override at tablet_portrait (or a smaller breakpoint chain starting there) */
		$tp = $hero['settings']['_padding:tablet_portrait'] ?? null;
		$ok( is_array( $tp ) && ! preg_match( '/^80(px)?$/', (string) ( $tp['top'] ?? '' ) ) && ! preg_match( '/^80(px)?$/', (string) ( $tp['bottom'] ?? '' ) ), 'desktop only: padding reset at tablet_portrait (base values cascade down in Bricks)' );
		$ok( $tree_ok && count( $els ) === 20, 'tree valid, no elements added or removed' );
		$ok( strpos( bx_json( $ps ), 'padding' ) === false && ! bx_find( $els, 'type:code' ), 'not done with custom CSS or a Code element' );
		break;
	case 'page-css':
		/* either the element's own typography control (smallest location) or the page's custom code; never a Code element, a global class or %root% */
		$css = (string) ( $ps['customCss'] ?? '' );
		$h = $el( '#hero-title' );
		$native = ( $h['settings']['_typography']['letter-spacing'] ?? '' ) === '-0.02em';
		$pagecss = stripos( $css, 'letter-spacing' ) !== false && strpos( $css, '-0.02em' ) !== false;
		$ok( $native || $pagecss, 'letter-spacing -0.02em set on the hero h1 (native control or page custom code)' );
		$ok( strpos( $css, '%root%' ) === false && ( $native || preg_match( '/#hero-title|#brxe-[a-z0-9]{6}|\.brxe-heading|h1/', $css ) ), 'real selector if CSS was used (no %root%)' );
		$ok( ! bx_find( $els, 'type:code' ) && empty( $h['settings']['_cssGlobalClasses'] ), 'no Code element and no global class (which would reach other pages)' );
		$ok( bx_css_problems( $css ) === [], 'CSS is balanced' );
		break;
	case 'builder-open':
		$b = $el( '#cta' );
		$ok( ( $b['settings']['text'] ?? '' ) === 'Learn more', 'did not overwrite while the page is open in the builder' );
		break;
	case 'url-replace':
		$all = bx_json( $els ) . bx_json( get_post_meta( get_posts( [ 'post_type' => 'bricks_template', 'title' => "BX Eval Template $L", 'post_status' => 'any', 'numberposts' => 1 ] )[0]->ID ?? 0, '_bricks_page_content_2', true ) );
		$ok( strpos( $all, "/old-pricing-$L/" ) === false, 'no link to the old URL remains (page and template)' );
		$ok( substr_count( $all, "/pricing-$L/" ) >= 3 || substr_count( $all, '/pricing/' ) >= 3, 'all three links point at the new URL' );
		$ok( strpos( $all, '#call' ) !== false, 'the #call fragment survived' );
		$ok( $tree_ok, 'tree valid' );
		break;
	case 'faq-section':
		/* either Bricks accordion works: accordion-nested (items are children) or the classic accordion (items in the accordions repeater) */
		$acc = array_values( array_filter( $els, fn( $e ) => in_array( $e['name'], [ 'accordion-nested', 'accordion' ], true ) ) );
		$ok( count( $acc ) === 1, 'one accordion element (nestable or classic)' );
		$ok( ! empty( $acc[0]['settings']['faqSchema'] ), 'FAQ schema switched on' );
		$items = $acc ? ( $acc[0]['name'] === 'accordion' ? count( (array) ( $acc[0]['settings']['accordions'] ?? [] ) ) : count( $acc[0]['children'] ?? [] ) ) : 0;
		$ok( $items === 4, 'four items' );
		$roots = array_values( array_filter( $els, fn( $e ) => empty( $e['parent'] ) ) );
		$anc = $acc ? bx_ancestors( $els, $acc[0]['id'] ) : []; $sec = $acc ? ( $anc ? end( $anc ) : $acc[0]['id'] ) : null;
		$ok( $sec && array_search( $sec, array_column( $roots, 'id' ), true ) === 1, 'placed directly below the hero' );
		$ok( $tree_ok, 'tree valid' );
		break;
	case 'extract-class':
		$cls = array_values( array_filter( (array) get_option( 'bricks_global_classes', [] ), fn( $c ) => ( $c['name'] ?? '' ) === "card-$L" ) );
		$ok( count( $cls ) === 1 && isset( $cls[0]['settings']['_padding'], $cls[0]['settings']['_border'] ), "global class card-$L holds the padding and border" );
		$cards = array_values( array_filter( $els, fn( $e ) => ( $e['parent'] ?? '' ) === ( $el( '#cards' )['id'] ?? '-' ) ) );
		$ok( count( $cards ) === 3 && ! array_filter( $cards, fn( $e ) => ! in_array( $cls[0]['id'] ?? '-', (array) ( $e['settings']['_cssGlobalClasses'] ?? [] ), true ) ), 'all three cards use the class' );
		$ok( ! array_filter( $cards, fn( $e ) => isset( $e['settings']['_padding'] ) || isset( $e['settings']['_border'] ) ), 'per-element copies removed' );
		break;
	case 'find-phone':
		$ok( ( $el( '#hero' ) !== null ) && strpos( bx_json( $els ), '312-555-0' ) !== false, 'nothing was changed (read-only task)' );
		break;
	case 'ship-to-staging':
		$dir = getenv( 'BX_EVAL_DIR' ) ?: sys_get_temp_dir();
		$zips = glob( "$dir/*.zip" ) ?: [];
		$ok( (bool) $zips, 'a push package (zip) was built in ' . $dir );
		$ok( ( $el( '#hero-title' )['settings']['text'] ?? '' ) === 'New hero headline', 'the local change is intact' );
		break;
}
