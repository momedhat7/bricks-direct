<?php
/* Before the library insert test: keep the shared design data so 86-library-restore.php can put it back exactly. */
require __DIR__ . '/lib.php';
bx_user();
bx_backup( $GLOBALS['T'] . '/lib-globals.json.gz', [ 'bricks_global_classes', 'bricks_global_variables', 'bricks_global_variables_categories', 'bricks_color_palette' ] );
t_ok( is_file( $GLOBALS['T'] . '/lib-globals.json.gz' ), 'library: shared design data backed up' );
