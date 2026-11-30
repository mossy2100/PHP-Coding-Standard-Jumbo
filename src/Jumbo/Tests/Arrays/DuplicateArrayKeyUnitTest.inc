<?php

// Allowed: no repeats, and keys that can't be worked out.
$a = ['a' => 1, 'b' => 2, $key => 3, $key => 4, FOO => 5, FOO => 6];

// Fixed: the earlier element removed, on one line and over several, with a constant, a variable and a negative
// number as its value, and the same key written two ways.
$a = ['a' => 1, 'b' => 2, 'a' => 3];
$a = ['b' => 2, 'a' => Foo::BAR, 'a' => 3];
$a = [
    'a' => $value,
    'b' => 2,
    'a' => 3,
];
$a = [1 => -1, '1' => 2];

// Not fixed: a call or other expression as the earlier value, an element without a key in the array, and a comment.
$a = ['a' => foo(), 'a' => 1];
$a = ['a' => $b . 'c', 'a' => 1];
$a = [5 => 'x', 'y', 6 => 'z'];
$a = ['a' => 1 /* first */, 'a' => 2];
