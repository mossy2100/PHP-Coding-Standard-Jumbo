<?php

// === VALID ===

$a = match ($x) {
    1 => 2,
    3, 4 => 5,
    // The conditions are split, level with the first, and the => starts the next line, indented once.
    100000000000,
    200000000000,
    300000000000,
        => 8,
    400000000000000000000000000000000000 =>
        900,
    500000000000000000000000000000000000
        => 12,
    // The rest of the value is left alone.
    16 => foo(
        17,
    ),
    18 => [
        19,
    ],
    20 => $y
        + 21,
    // A comment among them is left to a person.
    30,
    31, // Why.
        => 32,
    default => 22,
};

// === INVALID ===

$b = match ($x) {
    1,
    2 => 3,
    4,
        5
        => 6,
    7 =>
        8,
    9
        => 10,
    11 =>
    foo(
        12,
    ),
    100000000000,
        200000000000,
            300000000000, => 13,
    400000000000000000000000000000000000 =>
    900,
    500000000000000000000000000000000000
    => 14,
    default => 15,
};
