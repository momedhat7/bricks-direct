<?php
/* Push, dev side: back up, then edit the page, create a page and a template that points at it. */
require __DIR__ . '/lib.php';
bx_user();
$id = t_post(); [ 'h' => $h, 'con' => $con, 'sec' => $sec ] = t_ids();
$T = $GLOBALS['T']; @unlink( "$T/push-backup.json.gz" );
bx_backup( "$T/push-backup.json.gz", [ [ $id, 'content' ] ] );
file_put_contents( "$T/base.ser", serialize( get_post_meta( $id, '_bricks_page_content_2', true ) ) );
$GLOBALS['bx_conf']['verify'] = '0';
$els = bx_get( $id ); bx_set( $els, $h, 'text', 'Pushed heading' );
$x = bx_add( $els, $con, [ 'name' => 'button', 'settings' => [ 'text' => 'Pushed button' ] ], 'first' );
bx_save( $id, 'content', $els );
$n = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'bx selftest new page', 'post_name' => 'bx-selftest-new-page' ] );
update_post_meta( $n, '_bricks_editor_mode', 'bricks' );
$ne = []; bx_add( $ne, 0, [ 'name' => 'section', 'children' => [ [ 'name' => 'heading', 'settings' => [ 'text' => 'New page' ] ] ] ] ); bx_save( $n, 'content', $ne );
$s = wp_insert_post( [ 'post_type' => 'bricks_template', 'post_status' => 'publish', 'post_title' => 'bx selftest template', 'post_name' => 'bx-selftest-template' ] );
update_post_meta( $s, '_bricks_template_type', 'section' );
update_post_meta( $s, '_bricks_template_settings', [ 'templateConditions' => [ [ 'main' => 'ids', 'ids' => [ $n ] ] ] ] );
$se = []; bx_add( $se, 0, [ 'name' => 'section', 'children' => [ [ 'name' => 'text-link', 'settings' => [ 'text' => 'To the new page', 'link' => [ 'type' => 'internal', 'postId' => $n ] ] ] ] ] ); bx_save( $s, 'content', $se );
/* media uploaded on the dev copy and used on the page: travels in the package */
$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAEklEQVR4nGP4z8DA8J+BgQEAI/oB/9e7Cy8AAAAASUVORK5CYII=' );
$up = wp_upload_bits( 'bx-selftest-media.png', null, $png );
$m = wp_insert_attachment( [ 'post_mime_type' => 'image/png', 'post_title' => 'bx selftest media', 'post_status' => 'inherit' ], $up['file'] );
update_post_meta( $m, '_wp_attachment_image_alt', 'bx selftest alt' );
$mrel = get_post_meta( $m, '_wp_attached_file', true );
$els = bx_get( $id ); $im = bx_add( $els, $con, [ 'name' => 'image', 'settings' => [ 'image' => [ 'id' => $m, 'filename' => basename( $up['file'] ), 'size' => 'full', 'full' => $up['url'], 'url' => $up['url'] ] ] ] );
bx_save( $id, 'content', $els );
file_put_contents( "$T/push.json", json_encode( compact( 'x', 'n', 's', 'm', 'mrel', 'im' ) ) );
echo "ADD=$n,$s,$m\n";
t_ok( true, 'push: dev changes made (page edited, page, template and media created)' );
