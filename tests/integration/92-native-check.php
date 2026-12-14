<?php
/* Native controls, results of native.php <page> apply and native.php class:bx-selftest-n-btn apply. */
require __DIR__ . '/lib.php';
$id = (int) file_get_contents( $GLOBALS['T'] . '/native-post' );
$els = (array) t_meta( $id, '_bricks_page_content_2' ); $ps = (array) t_meta( $id, '_bricks_page_settings' );
$one = function ( $test ) use ( $els ) { foreach ( $els as $e ) { if ( $test( $e ) ) { return $e; } } return [ 'id' => '', 'settings' => [] ]; };
$hero = $one( fn( $e ) => ( $e['settings']['_cssId'] ?? '' ) === 'bx-selftest-n-hero' );
$wrap = $one( fn( $e ) => ( $e['parent'] ?? '' ) === $hero['id'] );
$title = $one( fn( $e ) => $e['name'] === 'heading' );
$step = $one( fn( $e ) => ( $e['settings']['text'] ?? '' ) === 'Step' );
$g = $one( fn( $e ) => ( $e['settings']['text'] ?? '' ) === 'G' );
$cards = array_values( array_filter( $els, fn( $e ) => in_array( $e['settings']['text'] ?? '', [ 'One', 'Two' ], true ) ) );
$cls = array_column( (array) get_option( 'bricks_global_classes', [] ), null, 'name' );
$s = $title['settings']; $sel = '#brxe-' . $title['id'];
t_ok( strpos( $ps['customCss'] ?? '', 'scroll-behavior' ) !== false && strpos( $ps['customCss'] ?? '', 'bx-selftest' ) === false, 'native: only the rule with no element (html) stays in the page CSS' );
t_ok( ( $hero['settings']['_padding']['top'] ?? '' ) === '40px' && ( $hero['settings']['_background']['color']['hex'] ?? '' ) === '#123456', 'native: #id rule -> that element (padding, background)' );
t_ok( ( $wrap['settings']['_display'] ?? '' ) === 'grid' && ( $wrap['settings']['_gridTemplateColumns'] ?? '' ) === '1fr 1fr' && ( $wrap['settings']['_columnGap'] ?? '' ) === '24px', 'native: a rule scoped by #brx-content reaches its element (grid)' );
t_ok( ( $s['_typography']['font-family'] ?? '' ) === 'Anton' && ( $s['_typography']['fallback'] ?? '' ) === 'sans-serif', 'native: a font stack becomes font-family + fallback' );
t_ok( ( $s['_typography']['font-size'] ?? '' ) === '40px' && ( $s['_typography:mobile_landscape']['font-size'] ?? '' ) === '28px', 'native: base and breakpoint sizes, the 374px rule is not merged into the base' );
t_ok( ( $s['_typography']['text-wrap'] ?? '' ) === 'balance' && ( $s['_margin']['top'] ?? '' ) === '0', 'native: text-wrap and margin: 0 are mapped' );
$css = (string) ( $s['_cssCustom'] ?? '' );
t_ok( strpos( $css, "$sel::after" ) !== false && strpos( $css, "body $sel" ) !== false && strpos( $css, '(max-width: 374px)' ) !== false && strpos( $css, '%root%' ) === false, 'native: the rest is custom CSS with the real selector (pseudo-element; unknown media raised with body)' );
t_ok( strpos( $css, "$sel .bx-selftest-n-mark" ) !== false, 'native: a span inside the text is styled from its element' );
$cid = $cls['bx-selftest-n-card']['id'] ?? '';
t_ok( $cid && ( $cls['bx-selftest-n-card']['settings']['_padding']['top'] ?? '' ) === '12px' && count( array_filter( $cards, fn( $e ) => in_array( $cid, $e['settings']['_cssGlobalClasses'] ?? [], true ) && strpos( (string) ( $e['settings']['_cssClasses'] ?? '' ), 'bx-selftest-n-card' ) === false ) ) === 2, 'native: a class on two elements becomes a native global class, linked to both' );
t_ok( ( $step['settings']['_margin']['top'] ?? '' ) === '8px', 'native: "#section .item" lands on the element inside' );
t_ok( ( $g['settings']['_typography']['color']['hex'] ?? '' ) === '#333333' && ! isset( $g['settings']['_padding'] ), 'native: a page rule on a global class -> its element, minus what the class sets natively' );
$b = $cls['bx-selftest-n-btn']['settings'] ?? [];
t_ok( ( $b['_padding']['top'] ?? '' ) === '10px' && ( $b['_padding:mobile_landscape']['top'] ?? '' ) === '6px' && strpos( (string) ( $b['_cssCustom'] ?? '' ), 'focus-visible' ) !== false && strpos( (string) ( $b['_cssCustom'] ?? '' ), 'padding' ) === false && ! isset( $b['_cssCustom:mobile_landscape'] ), 'native: class mode moves class custom CSS (incl. per breakpoint) into native settings' );
