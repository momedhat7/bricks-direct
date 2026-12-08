<?php
/* Bricks 2.5: the class written in 89-drafts.php is in global data revisions, tagged as a WP-CLI change. */
require __DIR__ . '/lib.php';
$f = $GLOBALS['T'] . '/history_class';
if ( ! is_file( $f ) || ! class_exists( '\Bricks\Global_History' ) ) { echo "  skip global history check\n"; return; }
$id = trim( file_get_contents( $f ) );
$rows = \Bricks\Global_History::entries( 'globalClasses', $id );
t_ok( (bool) $rows, "history: route-B class write is recorded in global data revisions ($id)" );
t_ok( ( $rows[0]['source'] ?? '' ) === 'cli', 'history: the revision is tagged as a WP-CLI change (source ' . ( $rows[0]['source'] ?? 'none' ) . ')' );
