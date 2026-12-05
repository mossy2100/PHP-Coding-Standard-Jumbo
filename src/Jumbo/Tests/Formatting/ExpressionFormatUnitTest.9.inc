<?php
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// phpcs:set Jumbo.Formatting.ExpressionFormat strict true

// Valid: a split arrow function signature, its `=> body` after it, or on the next line when it doesn't fit there.
$product = fn(
    int $alphabetical,
    int $beta,
): int => $alphabetical * $beta;
$product = fn(
    int $alphabetical,
    int $beta,
): int
    => $alphabetical * $beta + $gamma;

// Valid: a closure or arrow function whose one-line signature is too long is left for its signature to be split.
$handler = function ($alpha, $beta, $c) {
    return $alpha;
};
$product = fn(int $alphabetical, int $beta): int => $alphabetical * $beta;

// Invalid: `=> body` on the next line when it fits after the signature, on one line when it doesn't, and too long for
// its own line.
$product = fn(
    int $alphabetical,
    int $beta,
): int
    => $alphabetical * $beta;
$product = fn(
    int $alphabetical,
    int $beta,
): int => $alphabetical * $beta + $gamma;
$product = fn(
    int $alphabetical,
    int $beta,
): int => $alphabetical * $beta + $alphabetical * $beta;

// Invalid: nested arrow functions after a split signature.
$adder = fn(
    int $alphabetical,
): Closure => fn(int $b): int => $alphabetical + $b;

// Invalid: a closure with a split signature, or none, in a call or assignment.
$x = foo($a, function (
    $alpha,
    $beta,
    $c,
) {
    return 1;
}, $b);
$handlerWithAVeryLongName = function () {
    return 1;
};

// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
