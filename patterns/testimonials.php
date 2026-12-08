<?php
bx_pattern( 'testimonials', [
	'title' => 'Testimonials slider', 'type' => 'section',
	'description' => 'Quotes in a Bricks slider (Splide), built from the slider\'s own item structure. Real quotes only: never invent testimonials.',
	'classes' => [ 'bxp-quote' => [ '_direction' => 'column', '_rowGap' => '1rem', '_widthMax' => '46rem', '_padding' => bxp_box( '0', '3.5rem' ), '_padding:mobile_landscape' => bxp_box( '0', '0.5rem' ) ], 'bxp-quote__text' => [ '_typography' => [ 'font-size' => 'clamp(1.25rem, 1vw + 1rem, 1.625rem)', 'line-height' => '1.45' ] ] ],
	'build' => function () {
		$sl = bx_nestable( 'slider-nested', 3, [ 'type' => 'loop', 'perPage' => 1, 'arrows' => true, 'pagination' => true ] );
		$q = [ [ 'Paste a real customer quote here, with their permission. One short paragraph reads best.', '- Name, role or city' ], [ 'A second real quote that answers a different worry than the first.', '- Name' ], [ 'A third real quote. Delete slides you do not have quotes for.', '- Name' ] ];
		foreach ( $sl['children'] as $i => &$item ) {
			$item['children'] = [ [ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-quote' ] ], 'children' => [
				[ 'name' => 'text-basic', 'settings' => [ 'text' => $q[ $i ][0], 'tag' => 'blockquote', '_cssGlobalClasses' => [ 'bxp-quote__text' ] ] ],
				bxp_p( $q[ $i ][1], 'bxp-text' ),
			] ] ];
		}
		unset( $item );
		return [ 'name' => 'section', 'label' => 'Testimonials', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'What customers say' ) ] ],
			$sl,
		] ] ] ];
	},
] );
