<?php
/* Expected to stop: someone saves the page between our read and our write. */
require __DIR__ . '/lib.php';
$id = t_post(); [ 'h' => $h ] = t_ids();
bx_user();
$els = bx_get( $id );
$other = $els; bx_set( $other, $h, 'text', 'Saved meanwhile in the builder' );
update_post_meta( $id, '_bricks_page_content_2', wp_slash( $other ) );
bx_set( $els, $h, 'text', 'Our change' );
bx_save( $id, 'content', $els );
echo "FAIL compare-and-swap did not stop the save\n";
