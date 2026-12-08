<?php
bx_pattern( 'hero', [
	'title' => 'Hero', 'type' => 'section',
	'description' => 'Opening section: eyebrow, the page h1, one supporting line and two actions. Uses h1; if the page already has one, the installer switches it to h2.',
	'classes' => [
		'bxp-hero' => [ '_padding' => bxp_box( bxp_v( 'hero-space', 'clamp(4.5rem, 12vw, 9rem)' ), bxp_v( 'gutter', 'clamp(1rem, 4vw, 2rem)' ) ) ],
		'bxp-hero__inner' => [ '_direction' => 'column', '_rowGap' => '1.25rem', '_widthMax' => '48rem' ],
		'bxp-hero__actions' => [ '_margin' => [ 'top' => '0.5rem' ] ],
		'bxp-hero__title' => [ '_typography' => [ 'font-size' => bxp_t( 'brxw-text-4xl', 'clamp(2.5rem, 4.5vw + 1rem, 4.75rem)' ), 'line-height' => '1.04', 'letter-spacing' => '-0.02em' ] ],
	],
	'build' => fn() => [ 'name' => 'section', 'label' => 'Hero', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-hero' ] ], 'children' => [
		[ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-hero__inner' ] ], 'children' => [
				bxp_h( 'Say what you do and the result people get, in one line', 'h1', 'bxp-hero__title' ),
				bxp_tagline( 'Who it is for, in a few words' ),
				bxp_p( 'One or two sentences that make the promise concrete: what happens, how soon, and what it costs the reader to start.' ),
				[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-actions', 'bxp-hero__actions' ] ], 'children' => [ bxp_btn( 'Main action', '#' ), bxp_link( 'Second action', '#' ) ] ],
			] ],
		] ],
	] ],
] );
