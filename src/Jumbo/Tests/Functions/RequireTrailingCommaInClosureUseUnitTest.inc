<?php

// === VALID ===

$a = function () use ($b, $c) {};
$a = function () {};
$a = function () use (
    $b,
    $c,
) {};

// A comment after the last comma.
$a = static function () use (
    $b,
    $c, // The other one.
): int {
    return $b + $c;
};
$a = function () use (
    $b,
    &$c, /* The other one. */
    // Nothing more.
) {};

// === INVALID ===

$a = function () use (
    $b,
    $c
) {};
$a = function () use ($b,
    &$c) {};

// A comment after the last variable, with no comma.
$a = function () use (
    $b,
    $c // The other one.
) {};
$a = function () use (
    $b
    // Nothing more.
) {};
