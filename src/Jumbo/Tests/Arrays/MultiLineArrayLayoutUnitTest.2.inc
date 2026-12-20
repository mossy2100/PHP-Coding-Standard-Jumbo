<?php

// === VALID ===

$single = [1, 2, 3];

$list = [
    1,
    2,
];

$attributes = [
    #[Pure] static fn() => 1,
    #[Pure] static function () {
        return 2;
    },
];

$nested = [
    [1, 2],
    fn() => [3, 4],
    foo(5, 6),
];

// Each keyed value on a line of its own.
$keyed = [
    'a' => 1,
    'b' => 2,
];

// A single value on a line of its own.
$one = [
    1,
];

foreach ($rows as [
    $a,
    $b,
]) {
}

// === INVALID ===

$first = [1,
    2,
];

$second = [
    1, 2,
    3,
];

$long = array(
    1, 2,
);

[
    $c, $d,
] = $pair;

$commented = [ /* A comment. */ 1,
    2,
];

// A value after an arrow function, whose scope ends at the comma.
$arrow = [
    fn($x) => $x, 2,
    3,
];

$arrowFirst = [fn($x) => $x,
    2,
];

// A mix of keyed and unkeyed values, which no Squiz check covers.
$mixed = [
    'a' => 1, 2,
    3, 'b' => fn($x) => $x, ...$rest,
];

$mixedFirst = ['a' => 1,
    2,
];

$mixedValid = [
    'a' => 1,
    2,
    ...$rest,
];

// A single value on the bracket's line.
$oneFirst = [1,
];

$oneClosure = [function () {
    return 1;
},
];

// Keyed values: a comment before a key is fine, but two values on a line aren't, nor is the first on the bracket's line.
$keyed = [
    'a' => 1,
    /* Why. */ 'b' => 2,
    'c' => 3, 'd' => 4,
    'e' => 5, /* Why. */ 'f' => 6,
];
$keyed = ['a' => 1,
    'b' => 2,
];

// Valid: Universal.WhiteSpace.CommaSpacing moves the comma, which leaves the value on a line of its own.
$comma = [
    1 // Why.
    , 2,
    'a'
    , 'b',
];

// A destructuring list in a foreach: two variables on a line, and one on each.
foreach ($rows as [
    $a, $b,
]) {
    echo $a;
}
foreach ($rows as $key => [
    'a' => $a,
    'b' => $b,
]) {
    echo $a;
}
