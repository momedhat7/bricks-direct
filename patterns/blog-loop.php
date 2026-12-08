<?php
bx_pattern( 'blog-loop', [
	'title' => 'Latest posts', 'type' => 'section',
	'description' => 'A query loop of the six latest posts as cards (image, title, excerpt), with dynamic data.',
	'classes' => [ 'bxp-posts__grid' => bxp_grid( 3, 2, 1 ), 'bxp-post__img' => [ '_aspectRatio' => '16/10', '_objectFit' => 'cover', '_width' => '100%' ] ],
	'build' => fn() => [ 'name' => 'section', 'label' => 'Latest posts', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
		[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'Latest from the blog' ) ] ],
		[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-posts__grid' ] ], 'children' => [
			[ 'name' => 'block', 'label' => 'Post card (loop)', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-card' ], 'hasLoop' => true, 'query' => [ 'objectType' => 'post', 'post_type' => [ 'post' ], 'posts_per_page' => '6', 'orderby' => 'date', 'order' => 'desc', 'ignore_sticky_posts' => true ] ], 'children' => [
				[ 'name' => 'image', 'settings' => [ 'image' => [ 'useDynamicData' => '{featured_image}', 'size' => 'medium_large' ], '_cssGlobalClasses' => [ 'bxp-post__img' ] ] ],
				[ 'name' => 'heading', 'settings' => [ 'text' => '{post_title}', 'tag' => 'h3', 'link' => [ 'type' => 'dynamic', 'dynamicData' => '{post_url}' ], '_cssGlobalClasses' => [ 'bxp-card-title' ] ] ],
				bxp_p( '{post_excerpt}', 'bxp-text' ),
			] ],
		] ],
	] ] ] ],
	'extra_classes' => [ 'bxp-card-title' => [ '_typography' => [ 'font-size' => '1.25rem', 'line-height' => '1.3' ] ] ],
] );
