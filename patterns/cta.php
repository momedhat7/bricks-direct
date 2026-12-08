<?php
bx_pattern( 'cta', [
	'title' => 'Call to action band', 'type' => 'section',
	'description' => 'A contrasting band with one heading, one line and one action.',
	'classes' => [
		'bxp-cta' => [ '_background' => [ 'color' => [ 'raw' => 'color-mix(in srgb, currentColor 6%, transparent)' ] ] ],
		'bxp-cta__text' => [ '_direction' => 'column', '_rowGap' => '0.5rem', '_widthMax' => '40rem' ],
		'bxp-cta__inner' => [ '_direction' => 'row', '_direction:mobile_landscape' => 'column', '_justifyContent' => 'space-between', '_alignItems' => 'center', '_alignItems:mobile_landscape' => 'flex-start', '_columnGap' => '2rem', '_rowGap' => '1.25rem' ],
	],
	'build' => fn() => [ 'name' => 'section', 'label' => 'Call to action', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section', 'bxp-cta' ] ], 'children' => [ [ 'name' => 'container', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-cta__inner' ] ], 'children' => [
		[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-cta__text' ] ], 'children' => [ bxp_h( 'Ask for the one thing you want visitors to do' ), bxp_p( 'Remove the last doubt: response time, price, or what happens next.' ) ] ],
		bxp_btn( 'Do the thing', '#' ),
	] ] ] ],
] );
