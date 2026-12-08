<?php
require __DIR__ . '/lib.php';
require "{$GLOBALS['T']}/out2/bx-guardtest/bx-guardtest.php";
$pl = $GLOBALS['bx-guardtest']->plan();
t_ok( $pl['stop'] && ! $pl['todo'] && strpos( $pl['stop'][0], 'Nothing can run here' ) !== false, 'the package refuses to run on another site' );
