<?php
bx_pattern( 'footer', [
	'title' => 'Footer', 'type' => 'footer',
	'description' => 'Footer template: about line, three link columns and a copyright row. Created as a draft with no conditions.',
	'classes' => [ 'bxp-footer' => [ '_padding' => bxp_box( 'clamp(3rem, 6vw, 5rem)', bxp_v( 'gutter', 'clamp(1rem, 4vw, 2rem)' ) ), '_border' => [ 'width' => [ 'top' => '1' ], 'style' => 'solid', 'color' => bxp_line() ] ], 'bxp-footer__grid' => bxp_grid( 4, 2, 1 ), 'bxp-footer__links' => [ '_display' => 'flex', '_direction' => 'column', '_rowGap' => '0.5rem' ], 'bxp-footer__col' => [ '_direction' => 'column', '_rowGap' => '0.5rem' ], 'bxp-footer__base' => [ '_margin' => [ 'top' => 'clamp(2rem, 5vw, 3rem)' ], '_typography' => [ 'font-size' => '0.875rem', 'color' => bxp_muted( 70 ) ] ] ],
	'build' => function () {
		$col = fn( $h, $links ) => [ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-footer__col' ] ], 'children' => [ bxp_h( $h, 'h2', 'bxp-eyebrow' ),
			[ 'name' => 'div', 'settings' => [ 'tag' => 'ul', '_cssGlobalClasses' => [ 'bxp-footer__links', 'bxp-list-none' ] ], 'children' => array_map( fn( $l ) => [ 'name' => 'div', 'settings' => [ 'tag' => 'li' ], 'children' => [ [ 'name' => 'text-link', 'settings' => [ 'text' => $l, 'link' => [ 'type' => 'external', 'url' => '#' ] ] ] ] ], $links ) ],
		] ];
		return [ 'name' => 'section', 'label' => 'Footer', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-footer' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-footer__grid' ] ], 'children' => [
				[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-footer__col' ] ], 'children' => [ [ 'name' => 'text-basic', 'settings' => [ 'text' => '{site_title}', 'tag' => 'p', '_cssGlobalClasses' => [ 'bxp-brand' ] ] ], bxp_p( 'One line on what you do and where.', 'bxp-text' ) ] ],
				$col( 'Company', [ 'About', 'Team', 'Careers' ] ), $col( 'Help', [ 'Contact', 'FAQ', 'Shipping' ] ), $col( 'Legal', [ 'Privacy', 'Terms', 'Cookies' ] ),
			] ],
			bxp_p( '© {current_date:Y} {site_title}', 'bxp-footer__base' ),
		] ] ] ];
	},
	'extra_classes' => [ 'bxp-brand' => [ '_typography' => [ 'font-weight' => '700', 'font-size' => '1.125rem' ] ] ],
] );
