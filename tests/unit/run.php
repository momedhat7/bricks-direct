<?php
/* Unit tests for the parts that need no WordPress: tree helpers, diff, and the three-way merge.
   Run: php tests/unit/run.php   (exit code 1 on any failure) */
require_once dirname( __DIR__, 2 ) . '/scripts/bx.php';
require dirname( __DIR__, 2 ) . '/scripts/merge.php';
$pass = 0; $fail = 0;
function ok( $cond, $msg ) { global $pass, $fail; if ( $cond ) { $pass++; } else { $fail++; echo "FAIL $msg\n"; } }
function el( $id, $name, $parent = 0, $children = [], $settings = [] ) { return [ 'id' => $id, 'name' => $name, 'parent' => $parent, 'children' => $children, 'settings' => $settings ]; }
$tree = [ el( 'sec001', 'section', 0, [ 'con001' ] ), el( 'con001', 'container', 'sec001', [ 'h00001', 'p00001' ] ), el( 'h00001', 'heading', 'con001', [], [ 'text' => 'Hello', 'tag' => 'h2', '_cssId' => 'hero-title' ] ), el( 'p00001', 'text-basic', 'con001', [], [ 'text' => 'Body' ] ) ];

/* ---- tree helpers ---- */
ok( bx_check( $tree ) === [], 'valid tree has no problems' );
ok( bx_find( $tree, '#hero-title' ) === [ 'h00001' ], 'find by css id' );
ok( bx_find( $tree, 'type:text-basic' ) === [ 'p00001' ], 'find by type' );
ok( bx_find( $tree, 'hello' ) === [ 'h00001' ], 'find by text, case-insensitive' );
ok( bx_find( $tree, '' ) === [], 'empty query finds nothing' );
ok( bx_subtree( $tree, 'con001' ) === [ 'con001', 'h00001', 'p00001' ], 'subtree in render order' );
ok( bx_ancestors( $tree, 'h00001' ) === [ 'con001', 'sec001' ], 'ancestors nearest first' );
$t = $tree; $new = bx_add( $t, 'con001', [ 'name' => 'button', 'settings' => [ 'text' => 'Go' ], 'children' => [ [ 'name' => 'icon' ] ] ], 'after:h00001' );
ok( bx_el( $t, 'con001' )['children'] === [ 'h00001', $new, 'p00001' ], 'bx_add after a sibling' );
ok( bx_check( $t ) === [] && count( $t ) === 6, 'bx_add keeps the tree valid' );
ok( bx_pos( $t, $new ) === 4, 'new elements go right after the parent subtree in the flat array' );
$t2 = $tree; $top = bx_add( $t2, 0, [ 'name' => 'section' ], 'first' );
ok( $t2[0]['id'] === $top, 'top-level insert first goes first in the flat array' );
$t3 = $tree; ok( bx_remove( $t3, 'con001' ) === 3 && bx_el( $t3, 'sec001' )['children'] === [] && bx_check( $t3 ) === [], 'bx_remove removes a subtree and unlinks it' );
$t4 = $tree; $cp = bx_copy( $t4, 'con001', $t4 ); $r = bx_insert( $t4, 'sec001', $cp );
ok( bx_check( $t4 ) === [] && count( $t4 ) === 7 && $r !== 'con001', 'bx_copy + bx_insert make a valid duplicate with fresh ids' );
ok( bx_el( $t4, bx_el( $t4, $r )['children'][0] )['settings']['_cssId'] === 'hero-title-copy', 'copied css ids get -copy so ids stay unique' );
$broken = $tree; $broken[1]['children'][] = 'zzzzzz';
ok( bx_check( $broken ) === [ 'con001 lists a missing child zzzzzz' ], 'missing child detected' );
$orph = array_merge( $tree, [ el( 'orphan', 'div', 'gone01' ) ] );
ok( bx_check_new( $orph, $orph ) === [] && count( bx_check( $orph ) ) === 1 && bx_is_orphan_problem( bx_check( $orph )[0] ), 'existing orphans are tolerated, and recognised as orphans' );
ok( count( bx_check_new( $tree, $broken ) ) === 1, 'a new problem is reported' );
$num = [ el( '484552', 'section', 0, [ '7e2494' ] ), el( '7e2494', 'div', '484552' ) ];
ok( bx_check( $num ) === [], 'all-digit ids (older Bricks) are compared as text' );

/* ---- diff ---- */
$b = $tree; bx_set( $b, 'h00001', 'text', 'Hi' ); bx_remove( $b, 'p00001' ); $add = bx_add( $b, 'con001', [ 'name' => 'button' ] );
$d = bx_diff( $tree, $b );
ok( in_array( '~ heading h00001 #hero-title text: "Hello" → "Hi"', $d, true ), 'diff: changed setting' );
ok( in_array( '- text-basic p00001', $d, true ), 'diff: removed element' );
ok( in_array( "+ button $add under con001", $d, true ), 'diff: added element' );
ok( bx_diff( [ 'customCss' => 'a' ], [ 'customCss' => 'b' ] ) === [ 'customCss: "a" → "b"' ], 'diff: settings arrays' );
ok( bx_diff( [ [ 'id' => 'c1', 'name' => 'card', 'settings' => [] ] ], [ [ 'id' => 'c1', 'name' => 'card', 'settings' => [ '_gap' => '8px' ] ] ] ) === [ '~ card (c1) settings._gap: (none) → "8px"' ], 'diff: id lists (classes)' );
$mv = $tree; $mv[1]['children'] = [ 'p00001', 'h00001' ];
ok( in_array( '~ container con001 children reordered', bx_diff( $tree, $mv ), true ), 'diff: reorder' );

$sel = $tree; $sel[2]['selectors'] = [ [ 'id' => 's1', 'selector' => '& > span', 'settings' => [ '_typography' => [ 'color' => [ 'hex' => '#111' ] ] ] ] ];
$sel2 = $sel; $sel2[2]['selectors'][0]['settings']['_typography']['color']['hex'] = '#222';
ok( in_array( '~ heading h00001 #hero-title selectors.& > span.settings._typography.color.hex: "#111" → "#222"', bx_diff( $sel, $sel2 ), true ), 'diff: custom selectors (2.0+) are shown, keyed by selector' );
ok( (bool) array_filter( bx_diff( $tree, $sel ), fn( $l ) => strpos( $l, 'selectors.& > span' ) !== false ), 'diff: an added custom selector is shown' );
ok( (bool) array_filter( BX_Merge_v1::diff( $sel, $sel2 ), fn( $l ) => strpos( $l, 'selectors' ) !== false && strpos( $l, '#222' ) !== false ), 'merge review diff: custom selectors are shown' );

$sc = [ el( 'c00001', 'code', 0, [], [ 'executeCode' => true, 'code' => '<?php echo 1; ?>', 'signature' => 'abc' ] ), el( 'v00001', 'svg', 0, [], [ 'source' => 'code', 'code' => '<svg/>' ] ), el( 'q00001', 'block', 0, [], [ 'hasLoop' => true, 'query' => [ 'useQueryEditor' => true, 'queryEditor' => 'return [];', 'signature' => 'x' ] ] ), el( 't00001', 'code', 0, [], [ 'code' => '<b>shown, not run</b>' ] ) ];
$sg = BX_Merge_v1::signed( $sc );
ok( count( $sg ) === 3 && array_column( $sg, 'what' ) === [ 'code', 'SVG code', 'query editor' ], 'signed code: Code, SVG code and query editor are found; display-only code is not' );

/* ---- merge ---- */
$m = new BX_Merge_v1();
$r = $m->settings( [ 'a' => 1, 'b' => 1 ], [ 'a' => 2, 'b' => 1 ], [ 'a' => 1, 'b' => 3 ], 'x' );
ok( $r === [ 'a' => 2, 'b' => 3 ] && ! $m->stop && $m->todo === 1, 'settings: ours applied, theirs kept' );
$m = new BX_Merge_v1(); $m->settings( [ 'a' => 1 ], [ 'a' => 2 ], [ 'a' => 3 ], 'x' );
ok( count( $m->stop ) === 1, 'settings: both changed the same leaf -> conflict' );
$m = new BX_Merge_v1(); $m->settings( [ 'a' => '0' ], [ 'a' => '1' ], [ 'a' => 0 ], 'x' );
ok( ! $m->stop && $m->todo === 1, 'settings: "0" and 0 count as the same' );
$m = new BX_Merge_v1(); $r = $m->settings( [ 'a' => 1, 'b' => 2 ], [ 'a' => 1 ], [ 'a' => 1, 'b' => 2 ], 'x' );
ok( $r === [ 'a' => 1 ], 'settings: our removal applies' );
/* children: both inserted under the same parent */
$m = new BX_Merge_v1(); $r = $m->children( [ 'a', 'b' ], [ 'a', 'X', 'b' ], [ 'a', 'b', 'Y' ], 'p' );
ok( $r === [ 'a', 'X', 'b', 'Y' ] && ! $m->stop, 'children: both sides insert -> both kept, ours after its sibling' );
$m = new BX_Merge_v1(); $r = $m->children( [ 'a', 'b', 'c' ], [ 'c', 'b', 'a' ], [ 'a', 'b', 'c', 'Y' ], 'p' );
ok( $r === [ 'c', 'b', 'a', 'Y' ] && ! $m->stop, 'children: we reorder, they insert -> our order, their insertion kept' );
$m = new BX_Merge_v1(); $m->children( [ 'a', 'b', 'c' ], [ 'c', 'b', 'a' ], [ 'b', 'a', 'c' ], 'p' );
ok( count( $m->stop ) === 1, 'children: both reorder differently -> conflict' );
$m = new BX_Merge_v1(); $r = $m->children( [ 'a', 'b' ], [ 'a' ], [ 'a', 'b', 'Y' ], 'p' );
ok( $r === [ 'a', 'Y' ], 'children: our removal applies next to their insertion' );
/* items */
$base = [ el( 's', 'section', 0, [ 'h' ] ), el( 'h', 'heading', 's', [], [ 'text' => 'A' ] ) ];
$new = [ el( 's', 'section', 0, [ 'h', 'x' ] ), el( 'h', 'heading', 's', [], [ 'text' => 'B' ] ), el( 'x', 'button', 's' ) ];
$cur = [ el( 's', 'section', 0, [ 'h', 'y' ], [ '_cssId' => 'theirs' ] ), el( 'h', 'heading', 's', [], [ 'text' => 'A' ] ), el( 'y', 'divider', 's' ) ];
$m = new BX_Merge_v1(); $r = $m->items( $base, $new, $cur, 'page' );
$rb = array_column( $r, null, 'id' );
ok( ! $m->stop && $rb['h']['settings']['text'] === 'B' && $rb['s']['settings']['_cssId'] === 'theirs' && $rb['s']['children'] === [ 'h', 'x', 'y' ] && isset( $rb['x'], $rb['y'] ), 'items: our edit + addition, their edit + addition, merged children' );
ok( BX_Merge_v1::new_tree_problems( $cur, $r ) === [], 'items: merged tree is valid' );
$cur2 = $cur; $cur2[1]['settings']['text'] = 'C';
$m = new BX_Merge_v1(); $m->items( $base, $new, $cur2, 'page' );
ok( count( $m->stop ) === 1 && strpos( $m->stop[0], 'text' ) !== false, 'items: conflicting text is reported' );
$m = new BX_Merge_v1(); $m->items( $base, [ el( 's', 'section', 0, [] ) ], [ el( 's', 'section', 0, [ 'h' ] ), el( 'h', 'heading', 's', [], [ 'text' => 'edited' ] ) ], 'page' );
ok( (bool) preg_grep( '/being removed but was edited/', $m->stop ), 'items: removing what the target edited is a conflict' );
/* items: top-level order. A section the target added keeps its place; ours lands after its preceding sibling */
$base = [ el( 'A', 'section', 0, [] ), el( 'B', 'section', 0, [] ) ];
$new = [ el( 'A', 'section', 0, [] ), el( 'N', 'section', 0, [] ), el( 'B', 'section', 0, [] ) ];
$cur = [ el( 'T', 'section', 0, [ 'tc' ] ), el( 'tc', 'heading', 'T' ), el( 'A', 'section', 0, [] ), el( 'B', 'section', 0, [] ) ];
$m = new BX_Merge_v1(); $r = $m->items( $base, $new, $cur, 'page' );
$top = array_values( array_map( fn( $e ) => $e['id'], array_filter( $r, fn( $e ) => empty( $e['parent'] ) ) ) );
ok( ! $m->stop && $top === [ 'T', 'A', 'N', 'B' ], 'items: top-level order merges (theirs stays first, ours after A), got ' . implode( ',', $top ) );
ok( BX_Merge_v1::new_tree_problems( $cur, $r ) === [] && array_search( 'tc', array_column( $r, 'id' ) ) > array_search( 'T', array_column( $r, 'id' ) ), 'items: a moved top-level element keeps its subtree after it' );
$m = new BX_Merge_v1(); $m->items( $base, [ el( 'B', 'section', 0, [] ), el( 'A', 'section', 0, [] ) ], [ el( 'B', 'section', 0, [] ), el( 'A', 'section', 0, [] ) ], 'page' );
ok( ! $m->stop, 'items: the same top-level reorder on both sides is not a conflict' );
$m = new BX_Merge_v1(); $r = $m->value( null, [ el( 'n', 'section' ) ], null, 'new page' );
ok( count( $r ) === 1 && $m->todo === 1, 'value: a brand-new tree is written' );
$m = new BX_Merge_v1(); ok( $m->value( 'a', 'b', 'a', 's' ) === 'b' && $m->value( 'a', 'b', 'c', 's' ) === 'c' && count( $m->stop ) === 1, 'value: scalars' );
$cls_b = [ [ 'id' => 'c1', 'name' => 'card', 'settings' => [ '_gap' => '4px' ], 'modified' => 1 ] ];
$cls_n = [ [ 'id' => 'c1', 'name' => 'card', 'settings' => [ '_gap' => '8px' ], 'modified' => 2 ] ];
$cls_c = [ [ 'id' => 'c1', 'name' => 'card', 'settings' => [ '_gap' => '4px', '_padding' => [ 'top' => '1px' ] ], 'modified' => 3 ] ];
$m = new BX_Merge_v1(); $r = $m->value( $cls_b, $cls_n, $cls_c, 'classes' );
ok( ! $m->stop && $r[0]['settings']['_gap'] === '8px' && isset( $r[0]['settings']['_padding'] ), 'classes: a changed modified time is not a conflict' );
ok( BX_Merge_v1::new_tree_problems( [], [ el( 'a', 'div', 0, [ 'b' ] ) ] ) === [ 'element a lists a missing child b' ], 'merge: new tree problems are found' );

echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
