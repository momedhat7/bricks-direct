<?php
bx_pattern( 'faq', [
	'title' => 'FAQ accordion', 'type' => 'section',
	'description' => 'Section intro and a Bricks accordion with FAQ schema (structured data) switched on. Built from the accordion\'s own default items.',
	'classes' => [ 'bxp-faq__list' => [ '_widthMax' => '52rem' ] ],
	'build' => function () {
		$acc = bx_nestable( 'accordion-nested', 4, [ 'faqSchema' => true, '_cssGlobalClasses' => [ 'bxp-faq__list' ] ] );
		bxp_fill( $acc, 'heading', [ 'The question people ask first?', 'What does it cost?', 'How long does it take?', 'What if it is not right for me?' ] );
		foreach ( $acc['children'] as &$item ) { foreach ( $item['children'] as &$part ) { foreach ( $part['children'] ?? [] as &$c ) { if ( ( $c['name'] ?? '' ) === 'heading' ) { $c['settings']['tag'] = 'h3'; } } unset( $c ); } unset( $part ); }
		unset( $item );
		$dec = function ( array &$n ) use ( &$dec ) { if ( ( $n['name'] ?? '' ) === 'icon' ) { $n = bxp_decorative( $n ); } foreach ( $n['children'] ?? [] as $k => $c ) { $dec( $n['children'][ $k ] ); } };
		$dec( $acc );   /* the toggle arrows are decorative: the accordion title already says what opens */
		bxp_fill( $acc, 'text', [ '<p>Answer in two or three sentences. Lead with the direct answer, then the detail.</p>', '<p>Give a price, a range, or what the price depends on.</p>', '<p>Give the usual time and what can change it.</p>', '<p>Say what happens: refund, change, or a call to sort it out.</p>' ] );
		return [ 'name' => 'section', 'label' => 'FAQ', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'Questions, answered' ), bxp_p( 'The answers people need before they decide.' ) ] ],
			$acc,
		] ] ] ];
	},
] );
