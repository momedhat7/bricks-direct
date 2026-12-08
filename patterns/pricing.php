<?php
bx_pattern( 'pricing', [
	'title' => 'Pricing', 'type' => 'section',
	'description' => 'Three plans in cards; the middle one is highlighted with a modifier class (bxp-card--featured).',
	'classes' => [
		'bxp-pricing__grid' => bxp_grid( 3, 1, 1 ) + [ '_alignItems' => 'stretch' ],
		'bxp-card--featured' => [ '_border' => [ 'width' => [ 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2' ], 'style' => 'solid', 'color' => [ 'raw' => 'currentColor' ], 'radius' => [ 'top' => '12px', 'right' => '12px', 'bottom' => '12px', 'left' => '12px' ] ] ],
		'bxp-price' => [ '_typography' => [ 'font-size' => 'clamp(2rem, 2vw + 1.25rem, 2.75rem)', 'font-weight' => '700', 'line-height' => '1.1' ] ],
	],
	'build' => function () {
		$plan = fn( $name, $price, $note, $points, $featured = false ) => [ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => $featured ? [ 'bxp-card', 'bxp-card--featured' ] : [ 'bxp-card' ] ], 'children' => [
			bxp_h( $name, 'h3', 'bxp-card-title' ),
			bxp_p( $price, 'bxp-price' ),
			bxp_p( $note, 'bxp-text' ),
			[ 'name' => 'text', 'settings' => [ 'text' => '<ul><li>' . implode( '</li><li>', $points ) . '</li></ul>', '_cssGlobalClasses' => [ 'bxp-text' ] ] ],
			bxp_btn( 'Choose ' . $name, '#' ),
		] ];
		return [ 'name' => 'section', 'label' => 'Pricing', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'Simple, published prices' ), bxp_p( 'Say what is included in every plan, and how to change plans later.' ) ] ],
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-pricing__grid' ] ], 'children' => [
				$plan( 'Starter', '$0', 'For trying it out', [ 'The essentials', 'Email support', 'One user' ] ),
				$plan( 'Standard', '$29', 'Per month, for most customers', [ 'Everything in Starter', 'Priority support', 'Five users' ], true ),
				$plan( 'Plus', '$79', 'Per month, for teams', [ 'Everything in Standard', 'Phone support', 'Unlimited users' ] ),
			] ],
		] ] ] ];
	},
	'extra_classes' => [ 'bxp-card-title' => [ '_typography' => [ 'font-size' => '1.25rem', 'line-height' => '1.3' ] ] ],
] );
