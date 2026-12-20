<?php

// === VALID ===

$a = [1, 2];
[$b, $c] = [1, [2, 3]];
$d = [
    [1, 2],
    f([1]),
];

// === INVALID ===

$a = [ 1, 2 ];
[ $b, $c ] = array( 1 );

// Nested in an array on one line, and in one over several lines.
$d = [1, [ 2 ]];
$e = [
    'values' => [ 1, 2 ],
    'check' => static fn(int $v): bool => in_array($v, [ 1, 2 ], true),
    'empty' => [],
    'deep' => [
        [ 1],
    ],
];
