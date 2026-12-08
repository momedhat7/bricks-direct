<?php
/*
 * Checks added from the Bricks Academy review (Dec 2026):
 * lint fixtures that need this site's salts, custom selectors through bx_save, and the draft check.
 */
require __DIR__ . '/lib.php';
bx_user();
$GLOBALS['bx_conf']['verify'] = '0';
$T = $GLOBALS['T'];
$el = fn( $id, $name, $settings = [], $parent = 0, $children = [] ) => [ 'id' => $id, 'name' => $name, 'parent' => $parent, 'children' => $children, 'settings' => $settings ];
$put = fn( $f, $els ) => file_put_contents( "$T/$f", wp_json_encode( [ 'content' => $els, 'source' => 'bricksCopiedElements' ] ) );

/* signatures are wp_hash() of the code, so a valid one can only be made on this site */
$php = '<?php echo "bx"; ?>';
$put( 'lint-signed-ok.json', [ $el( 'sig001', 'code', [ 'executeCode' => true, 'code' => $php, 'signature' => wp_hash( $php ) ] ) ] );
$put( 'lint-signed-bad.json', [ $el( 'sig002', 'code', [ 'executeCode' => true, 'code' => $php, 'signature' => wp_hash( $php . ' edited' ) ] ) ] );
$put( 'lint-svg-unsigned.json', [ $el( 'svg001', 'svg', [ 'source' => 'code', 'code' => '<svg viewBox="0 0 1 1"></svg>' ] ) ] );
$put( 'lint-query-bad.json', [ $el( 'qry001', 'block', [ 'hasLoop' => true, 'query' => [ 'useQueryEditor' => true, 'queryEditor' => 'return [ "post_type" => "post" ];', 'signature' => 'not-from-this-site' ] ] ) ] );
$put( 'lint-tag.json', [ $el( 'tag001', 'block', [ 'tag' => 'custom', 'customTag' => 'form' ] ) ] );
$put( 'lint-link.json', [ $el( 'lnk001', 'heading', [ 'text' => 'x', 'link' => [ 'type' => 'dynamic', 'dynamicData' => '{post_url}' ] ] ) ] );
$put( 'lint-echo.json', [ $el( 'ech001', 'text-basic', [ 'text' => 'Hi {echo:bx_selftest_not_allowed}' ] ) ] );
$put( 'lint-selectors.json', [ [ 'id' => 'sel001', 'name' => 'heading', 'parent' => 0, 'children' => [], 'settings' => [ 'text' => 'x' ], 'selectors' => [ [ 'id' => 'a1b2c3', 'selector' => '& span', 'settings' => [ '_cssCustom' => '%root% span { color: red; }' ] ], [ 'selector' => '' ] ] ] ] );
$put( 'lint-pitfalls.json', [
	$el( 'lst001', 'block', [ 'tag' => 'ul' ] ),
	$el( 'tgl001', 'toggle' ),
	$el( 'off001', 'offcanvas' ),
	$el( 'off002', 'offcanvas' ),
	$el( 'lpa001', 'block', [ 'hasLoop' => true, 'query' => [ 'is_archive_main_query' => true ] ] ),
	$el( 'lpb001', 'block', [ 'hasLoop' => true, 'query' => [ 'is_archive_main_query' => true ] ] ),
] );
$clip = [ 'content' => [ $el( 'clp001', 'block', [ 'tag' => 'ul', '_cssGlobalClasses' => [ 'bxclp1' ] ] ) ], 'source' => 'bricksCopiedElements', 'globalClasses' => [ [ 'id' => 'bxclp1', 'name' => 'bx-selftest-clip', 'settings' => [] ] ] ];
file_put_contents( "$T/lint-clipboard.json", wp_json_encode( $clip ) );
unset( $clip['globalClasses'] ); file_put_contents( "$T/lint-clipboard-missing.json", wp_json_encode( $clip ) );
t_ok( true, 'academy: lint fixtures written' );

/* custom selectors (2.0+) round-trip through bx_save and show up in the diff */
$post = t_post();
$els = bx_get( $post );
$h = bx_find( $els, 'type:heading' )[0] ?? null;
if ( t_ok( (bool) $h, 'academy: the test page has a heading' ) ) {
	$before = $els;
	$i = bx_pos( $els, $h );
	$els[ $i ]['selectors'] = [ [ 'id' => 'bxsel1', 'selector' => '& span', 'settings' => [ '_typography' => [ 'color' => [ 'hex' => '#123456' ] ] ] ] ];
	$d = bx_diff( $before, $els );
	t_ok( (bool) array_filter( $d, fn( $l ) => strpos( $l, 'selectors.& span' ) !== false ), 'academy: the diff shows a custom-selector change' );
	bx_save( $post, 'content', $els );
	$back = t_meta( $post, '_bricks_page_content_2' );
	t_ok( ( $back[ $i ]['selectors'][0]['selector'] ?? '' ) === '& span', 'academy: custom selectors are stored by bx_save' );
}

/* restore puts back an option that did not exist at backup time by deleting it (writing null stored '' and broke 2.4.6 renders) */
delete_option( 'bx-selftest-absent' );
bx_backup( "$T/absent.json.gz", [ 'bx-selftest-absent' ] );
update_option( 'bx-selftest-absent', [ 'added' => 'after the backup' ] );
bx_restore( "$T/absent.json.gz" );
wp_cache_delete( 'bx-selftest-absent', 'options' ); wp_cache_delete( 'alloptions', 'options' );
t_ok( get_option( 'bx-selftest-absent', null ) === null, 'academy: restore deletes an option that did not exist when the backup was taken' );

/* no Bricks draft on the test page: the draft check stays quiet */
t_ok( bx_draft_check( $post ) === null, 'academy: no active draft, no draft warning' );
