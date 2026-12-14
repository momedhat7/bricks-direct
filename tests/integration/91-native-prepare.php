<?php
/* Native controls, setup: a throwaway page styled only by page CSS (one rule per case the converter handles) and two
   global classes. Every name starts with bx-selftest, so 99-cleanup removes it whatever happens. */
require __DIR__ . '/lib.php';
bx_user(); $GLOBALS['bx_conf']['verify'] = '0';
$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'bx selftest native', 'post_name' => 'bx-selftest-native' ] );
update_post_meta( $id, '_bricks_editor_mode', 'bricks' );
$classes = (array) get_option( 'bricks_global_classes', [] );
$taken = array_fill_keys( array_column( $classes, 'id' ), true );
$g = bx_new_id( $taken ); $b = bx_new_id( $taken );
$classes[] = [ 'id' => $g, 'name' => 'bx-selftest-n-g', 'settings' => [ '_padding' => [ 'top' => '5px' ] ] ];
$classes[] = [ 'id' => $b, 'name' => 'bx-selftest-n-btn', 'settings' => [
	'_cssCustom' => ".bx-selftest-n-btn {\n  padding: 10px 20px;\n  color: #333333;\n}\n.bx-selftest-n-btn:focus-visible {\n  outline: 2px solid #ff0000;\n}",
	'_cssCustom:mobile_landscape' => ".bx-selftest-n-btn {\n  padding: 6px;\n}",
] ];
bx_save_classes( $classes );
$els = [];
bx_add( $els, 0, [ 'name' => 'section', 'settings' => [ '_cssId' => 'bx-selftest-n-hero' ], 'children' => [
	[ 'name' => 'div', 'settings' => [ '_cssClasses' => 'bx-selftest-n-wrap' ], 'children' => [
		[ 'name' => 'heading', 'settings' => [ 'tag' => 'h2', 'text' => 'Title <span class="bx-selftest-n-mark">x</span>', '_cssClasses' => 'bx-selftest-n-title' ] ],
		[ 'name' => 'text-basic', 'settings' => [ 'text' => 'One', '_cssClasses' => 'bx-selftest-n-card' ] ],
		[ 'name' => 'text-basic', 'settings' => [ 'text' => 'Two', '_cssClasses' => 'bx-selftest-n-card' ] ],
		[ 'name' => 'div', 'settings' => [ '_cssClasses' => 'bx-selftest-n-steps' ], 'children' => [ [ 'name' => 'text-basic', 'settings' => [ 'text' => 'Step', '_cssClasses' => 'bx-selftest-n-step' ] ] ] ],
		[ 'name' => 'text-basic', 'settings' => [ 'text' => 'G', '_cssGlobalClasses' => [ $g ] ] ],
	] ],
] ] );
bx_save( $id, 'content', $els );
bx_save_settings( $id, [ 'customCss' => <<<'CSS'
#bx-selftest-n-hero { padding: 40px 20px; background-color: #123456; }
#brx-content .bx-selftest-n-wrap { display: grid; grid-template-columns: 1fr 1fr; column-gap: 24px; }
.bx-selftest-n-title { font-family: Anton, sans-serif; font-size: 40px; margin: 0; text-wrap: balance; }
.bx-selftest-n-title::after { content: ""; display: block; }
.bx-selftest-n-card { padding: 12px; color: #222222; }
.bx-selftest-n-mark { color: #ff0000; }
#bx-selftest-n-hero .bx-selftest-n-step { margin-top: 8px; }
.bx-selftest-n-g { padding-top: 9px; color: #333333; }
@media (max-width: 767px) { .bx-selftest-n-title { font-size: 28px; } }
@media (max-width: 374px) { .bx-selftest-n-title { font-size: 22px; } }
html { scroll-behavior: smooth; }
CSS
] );
file_put_contents( $GLOBALS['T'] . '/native-post', $id );
t_ok( (bool) $id, 'native: throwaway page styled by page CSS, plus a class with custom CSS' );
