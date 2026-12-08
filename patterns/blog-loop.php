<?php
bx_pattern( 'blog-loop', [
	'title' => 'Latest posts', 'type' => 'section',
	'description' => 'A query loop of the six latest posts as cards (image, title, excerpt), with dynamic data.',
	'classes' => [ 'bxp-posts__grid' => bxp_grid( 3, 2, 1 ), 'bxp-post__img' => [ '_aspectRatio' => '16/10', '_objectFit' => 'cover', '_width' => '100%', '_order' => '-1' ] ],
	'build' => fn() => [ 'name' => 'section', 'label' => 'Latest posts', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
		[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-intro' ] ], 'children' => [ bxp_h( 'Latest from the blog' ) ] ],
		[ 'name' => 'block', 'settings' => [ 'tag' => 'ul', '_cssGlobalClasses' => [ 'bxp-posts__grid', 'bxp-list-none' ] ], 'children' => [
			[ 'name' => 'block', 'label' => 'Post card (loop)', 'settings' => [ 'tag' => 'li', '_cssGlobalClasses' => [ 'bxp-card', 'bxp-card--link' ], 'hasLoop' => true, 'query' => [ 'objectType' => 'post', 'post_type' => [ 'post' ], 'posts_per_page' => '6', 'orderby' => 'date', 'order' => 'desc', 'ignore_sticky_posts' => true ] ], 'children' => [
				[ 'name' => 'heading', 'settings' => [ 'text' => '{post_title}', 'tag' => 'h3', 'link' => [ 'type' => 'meta', 'useDynamicData' => '{post_url}' ], '_cssGlobalClasses' => [ 'bxp-card-title', 'bxp-stretched-link' ] ] ],
				[ 'name' => 'image', 'settings' => [ 'image' => [ 'useDynamicData' => '{featured_image}', 'size' => 'medium_large' ], 'tag' => 'figure', 'caption' => 'none', '_cssGlobalClasses' => [ 'bxp-post__img' ] ] ],
				bxp_p( '{post_excerpt}', 'bxp-text' ),
			] ],
		] ],
	] ] ] ],
] );
