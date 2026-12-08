<?php
require __DIR__ . '/lib.php';
$id = t_post(); [ 'h' => $h ] = t_ids();
t_ok( bx_el( t_meta( $id, '_bricks_page_content_2' ), $h )['settings']['text'] === 'Saved meanwhile in the builder', 'the other save survived; ours was refused' );
