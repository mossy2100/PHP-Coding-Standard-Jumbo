<?php // phpcs:disable Jumbo.ControlStructures.HeaderLayout.CloseParenthesisLine, Jumbo.ControlStructures.HeaderLayout.ShouldBeSingleLine

// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 40

// === VALID: an array too long for a line of its own is hugged ===

foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
] as $value) {
    run();
}

foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
] as $key => [$first, $second]) {
    run();
}

$result = match ([
    $alphaValue,
    $betaValue,
    $gammaValue,
]) {
    default => 'other',
};

// The array starts a longer expression.
foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
] + $more as $value) {
    run();
}

// An array with a comment in it can't be on one line, however short.
foreach ([
    $alpha, // The first.
    $beta,
] as $value) {
    run();
}

// === INVALID: a hugged array's [ on the line after ( ===

foreach (
    [
        $alphaValue,
        $betaValue,
        $gammaValue,
    ]
    as $value
) {
    run();
}

$result = match (
    [
        $alphaValue,
        $betaValue,
        $gammaValue,
    ]
) {
    default => 'other',
};

// === INVALID: a hugged header not ended on the array's last line ===

foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
]
    as $value
) {
    run();
}

foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
] as $value
) {
    run();
}

$result = match ([
    $alphaValue,
    $betaValue,
    $gammaValue,
]
) {
    default => 'other',
};

// A comment before the break (not fixable).
foreach ([
    $alphaValue,
    $betaValue,
    $gammaValue,
] // The values.
    as $value) {
    run();
}

// === INVALID: a space inside a hugged header's parentheses ===

foreach ( [
    $alphaValue,
    $betaValue,
    $gammaValue,
] as $value ) {
    run();
}

$result = match ( [
    $alphaValue,
    $betaValue,
    $gammaValue,
] ) {
    default => 'other',
};
// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 120
