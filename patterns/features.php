<?php
bx_pattern( 'features', [
	'title' => 'Feature grid', 'type' => 'section',
	'description' => 'Section intro and three feature cards (two columns on tablets, one on phones).',
	'classes' => [ 'bxp-features__grid' => bxp_grid( 3, 2, 1 ) ],
	'build' => function () {
		$card = fn( $t, $p ) => [ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-card' ] ], 'children' => [ bxp_h( $t, 'h3', 'bxp-card-title' ), bxp_p( $p, 'bxp-text' ) ] ];
		return [ 'name' => 'section', 'label' => 'Features', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_p( 'What you get', 'bxp-eyebrow' ), bxp_h( 'Three reasons people choose you, each one specific' ), bxp_p( 'A sentence that frames the three points below.' ) ] ],
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-features__grid' ] ], 'children' => [
				$card( 'First benefit, named plainly', 'Explain how it works and what changes for the customer. Two sentences is plenty.' ),
				$card( 'Second benefit', 'Use a number or a detail only you can claim, so it reads as yours.' ),
				$card( 'Third benefit', 'Close with the reassurance people look for before they get in touch.' ),
			] ],
		] ] ] ];
	},
	'extra_classes' => [ 'bxp-card-title' => [ '_typography' => [ 'font-size' => '1.25rem', 'line-height' => '1.3' ] ] ],
] );
