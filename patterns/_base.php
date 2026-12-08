<?php
/**
 * Shared helpers for the patterns. Patterns style through global classes (prefix bxp-) using native controls,
 * so owners edit them in the builder. Typography and colours come from the site's theme styles; spacing reads
 * --bxp-* variables with sensible fallbacks, so a site can tune every pattern from Bricks > Variables.
 */
function bxp_v( $name, $fallback ) { return "var(--bxp-$name, $fallback)"; }
function bxp_box( $tb, $lr = '0' ) { return [ 'top' => $tb, 'right' => $lr, 'bottom' => $tb, 'left' => $lr ]; }
function bxp_section() { return [ '_padding' => bxp_box( bxp_v( 'section-space', 'clamp(3.5rem, 8vw, 7rem)' ), bxp_v( 'gutter', 'clamp(1rem, 4vw, 2rem)' ) ) ]; }
function bxp_muted( $pct = 72 ) { return [ 'raw' => "color-mix(in srgb, currentColor $pct%, transparent)" ]; }
function bxp_line( $pct = 14 ) { return [ 'raw' => "color-mix(in srgb, currentColor $pct%, transparent)" ]; }
function bxp_card( $radius = '12px' ) {
	return [
		'_padding' => bxp_box( bxp_v( 'card-pad', 'clamp(1.25rem, 3vw, 2rem)' ), bxp_v( 'card-pad', 'clamp(1.25rem, 3vw, 2rem)' ) ),
		'_border'  => [ 'width' => [ 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1' ], 'style' => 'solid', 'color' => bxp_line(), 'radius' => [ 'top' => $radius, 'right' => $radius, 'bottom' => $radius, 'left' => $radius ] ],
		'_direction' => 'column', '_rowGap' => '0.75rem',
	];
}
/** grid columns per breakpoint: desktop, tablet (≤991), phone (≤767) */
function bxp_grid( $d, $t = 2, $p = 1, $gap = 'clamp(1rem, 3vw, 2rem)' ) {
	$c = fn( $n ) => $n === 1 ? '1fr' : "repeat($n, minmax(0, 1fr))";
	return [ '_display' => 'grid', '_gridTemplateColumns' => $c( $d ), '_gridTemplateColumns:tablet_portrait' => $c( $t ), '_gridTemplateColumns:mobile_landscape' => $c( $p ), '_gridGap' => bxp_v( 'grid-gap', $gap ) ];
}
function bxp_intro() { return [ '_direction' => 'column', '_rowGap' => '0.75rem', '_widthMax' => '44rem', '_margin' => [ 'bottom' => bxp_v( 'intro-space', 'clamp(2rem, 5vw, 3.5rem)' ) ] ]; }
function bxp_h( $text, $tag = 'h2', $cls = 'bxp-title' ) { return [ 'name' => 'heading', 'settings' => [ 'text' => $text, 'tag' => $tag, '_cssGlobalClasses' => [ $cls ] ] ]; }
function bxp_p( $text, $cls = 'bxp-lead' ) { return [ 'name' => 'text-basic', 'settings' => [ 'text' => $text, 'tag' => 'p', '_cssGlobalClasses' => [ $cls ] ] ]; }
function bxp_btn( $text, $url = '#', $style = 'primary', $outline = false ) {
	$s = [ 'text' => $text, 'style' => $style, 'size' => 'lg', 'link' => [ 'type' => 'external', 'url' => $url ] ];
	if ( $outline ) { $s['outline'] = true; }
	return [ 'name' => 'button', 'settings' => $s ];
}
/** a secondary action as an underlined text link: it inherits the text colour, so its contrast never depends on the brand colour (outline buttons do) */
function bxp_link( $text, $url = '#' ) { return [ 'name' => 'text-link', 'settings' => [ 'text' => $text, 'link' => [ 'type' => 'external', 'url' => $url ], '_cssGlobalClasses' => [ 'bxp-link' ] ] ]; }
/** an eyebrow that sits AFTER the heading in the DOM (headings open the section) and is lifted above it visually, as Bricks' wireframes do (brxw-tagline) */
function bxp_tagline( $text ) { return [ 'name' => 'text-basic', 'settings' => [ 'text' => $text, 'tag' => 'p', '_cssGlobalClasses' => [ 'bxp-eyebrow', 'bxp-tagline' ] ] ]; }
/** the shared classes every pattern may use */
function bxp_common_classes() {
	return [
		'bxp-section' => bxp_section(),
		'bxp-intro'   => bxp_intro(),
		'bxp-eyebrow' => [ '_typography' => [ 'font-size' => '0.8125rem', 'letter-spacing' => '0.08em', 'text-transform' => 'uppercase', 'font-weight' => '600', 'color' => bxp_muted( 80 ) ] ],
		'bxp-tagline' => [ '_order' => '-1' ],
		'bxp-title'   => [ '_typography' => [ 'font-size' => 'clamp(1.75rem, 2.5vw + 1rem, 2.75rem)', 'line-height' => '1.15' ] ],
		'bxp-lead'    => [ '_typography' => [ 'font-size' => 'clamp(1.0625rem, 0.5vw + 0.95rem, 1.25rem)', 'line-height' => '1.6', 'color' => bxp_muted() ] ],
		'bxp-text'    => [ '_typography' => [ 'line-height' => '1.6', 'color' => bxp_muted() ] ],
		'bxp-actions' => [ '_direction' => 'row', '_columnGap' => '1.25rem', '_rowGap' => '0.75rem', '_flexWrap' => 'wrap', '_alignItems' => 'center' ],
		'bxp-card'    => bxp_card(),
		'bxp-link'    => [ '_typography' => [ 'font-weight' => '600', 'text-decoration' => 'underline' ], '_padding' => bxp_box( '0.75rem', '0.25rem' ) ],
	];
}
/** sets the text of the n-th element of a type inside a spec (depth-first), for filling nestable defaults */
function bxp_fill( array &$spec, $name, array $texts, $key = 'text' ) {
	$i = 0;
	$walk = function ( array &$node ) use ( &$walk, $name, $texts, $key, &$i ) {
		if ( ( $node['name'] ?? '' ) === $name && array_key_exists( $i, $texts ) ) { $node['settings'][ $key ] = $texts[ $i ]; $i++; }
		foreach ( $node['children'] ?? [] as $k => $c ) { $walk( $node['children'][ $k ] ); }
	};
	$walk( $spec );
}
