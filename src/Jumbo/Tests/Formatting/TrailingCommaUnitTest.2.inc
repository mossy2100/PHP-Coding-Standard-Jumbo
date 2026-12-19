<?php

// A match arm's conditions split over lines.

// === VALID ===

$a = match ($x) {
    1,
    2, => 3,
    4,
    5,
        => 6,
    // One condition is never a split list, however many lines it takes.
    [
        7,
        8,
    ] => 9,
    // A condition that spans lines splits a list of several.
    10,
    [
        11,
    ], => 12,
    // A break before the => doesn't.
    13, 14
        => 15,
    default => 16,
};

// === INVALID ===

$b = match ($x) {
    1,
    2 => 3,
    4,
    5
        => 6,
    7,
    8 // Why.
        => 9,
    9, foo(
        10,
    ) => 11,
    9,
    [
        12,
    ]
        => 13,
    foo(
        10,
    ), => 11,
    $x
        && $y, => 12,
    $x
        || $y, // Why.
        => 13,
    13, 14,
        => 15,
    default => 16,
};
