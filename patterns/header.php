<?php
bx_pattern( 'header', [
	'title' => 'Header', 'type' => 'header',
	'description' => 'Header template: site name, the first WordPress menu (Nav menu element, so links are edited in Appearance > Menus; it collapses to a toggle at tablet width) and one action. Created as a draft with no conditions.',
	'classes' => [ 'bxp-header' => [ '_padding' => bxp_box( '1rem', bxp_v( 'gutter', 'clamp(1rem, 4vw, 2rem)' ) ) ], 'bxp-header__bar' => [ '_direction' => 'row', '_justifyContent' => 'space-between', '_alignItems' => 'center', '_columnGap' => '1.5rem' ], 'bxp-brand' => [ '_typography' => [ 'font-weight' => '700', 'font-size' => '1.125rem' ] ] ],
	'build' => function () {
		$menus = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : [];
		$nav = $menus ? [ 'name' => 'nav-menu', 'settings' => [ 'menu' => (string) $menus[0]->term_id, 'ariaLabel' => 'Main menu', 'mobileMenu' => 'tablet_portrait', 'mobileMenuAriaLabel' => 'Open menu' ] ] : bx_nestable( 'nav-nested', null, [ 'ariaLabel' => 'Main menu', 'mobileMenu' => 'tablet_portrait' ] );
		return [ 'name' => 'section', 'label' => 'Header', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-header' ] ], 'children' => [ [ 'name' => 'container', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-header__bar' ] ], 'children' => [
			[ 'name' => 'text-link', 'settings' => [ 'text' => '{site_title}', 'link' => [ 'type' => 'external', 'url' => '/' ], '_cssGlobalClasses' => [ 'bxp-brand' ] ] ],
			$nav,
			bxp_btn( 'Contact', '/contact/', 'primary' ),
		] ] ] ];
	},
] );
