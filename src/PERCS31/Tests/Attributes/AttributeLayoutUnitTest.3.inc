<?php
// phpcs:set PERCS31.Attributes.AttributeLayout parenthesiseClosure true
// Two or more blocks after code, before a closure that doesn't fit on one line, go in parentheses.

// === VALID ===

// An arrow function that fits on one line, one block, and a closure as an argument in a split list.
$oneLine = #[A] #[B] static fn($x) => $x;
$oneBlock = #[A] static function ($x) {
    return $x;
};
$argument = array_map(
    #[A]
    #[B]
    static fn($x) => $x,
    $items,
);

$parenthesised = (
    #[A]
    #[B]
    static function ($x) {
        return $x;
    }
);
$ownParentheses = (
    #[A]
    #[B]
    static fn(int $value): int => $value * $value
)(5) + 100;

// === INVALID ===

// A `function` closure, inline and as a continuation, and in an array.
$inline = #[A] #[B] static function ($x) {
    return $x;
};
$continued = #[A]
    #[B]
    static function ($x) {
        return $x;
    };
$handlers = [
    'save' => #[A] #[B] static function ($x) {
        return $x;
    },
];

// An arrow function too long for its line, and one in parentheses of its own.
$pureCallbackForTheThing = #[Attribute1] #[Attribute2] static fn(int $value): int => $value * $value + $value * 3 + $value ** 2;
$p = (#[Attribute1] #[Attribute2] static fn(int $value): int => $value * $value + $value * 3 + $value * 4 + $value ** 2)(5) + 100;

// A comment between the blocks (not fixable).
$commented = #[A] /* Why. */ #[B] static function ($x) {
    return $x;
};

// phpcs:set PERCS31.Attributes.AttributeLayout parenthesiseClosure false
