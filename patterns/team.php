<?php
bx_pattern( 'team', [
	'title' => 'Team grid', 'type' => 'section',
	'description' => 'Four people with name, role and one line. Add photos with an image element and real alt text (the person\'s name).',
	'classes' => [ 'bxp-team__grid' => bxp_grid( 4, 2, 1 ) ],
	'build' => function () {
		$p = fn( $n, $r, $t ) => [ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-card' ] ], 'children' => [ bxp_h( $n, 'h3', 'bxp-card-title' ), bxp_p( $r, 'bxp-eyebrow' ), bxp_p( $t, 'bxp-text' ) ] ];
		return [ 'name' => 'section', 'label' => 'Team', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'The people you will work with' ) ] ],
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-team__grid' ] ], 'children' => [ $p( 'Full name', 'Role', 'What they look after for clients.' ), $p( 'Full name', 'Role', 'One specific thing they are known for.' ), $p( 'Full name', 'Role', 'Their background in a sentence.' ), $p( 'Full name', 'Role', 'How clients reach them.' ) ] ],
		] ] ] ];
	},
	'extra_classes' => [ 'bxp-card-title' => [ '_typography' => [ 'font-size' => '1.25rem', 'line-height' => '1.3' ] ] ],
] );
