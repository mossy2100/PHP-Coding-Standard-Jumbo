<?php // phpcs:disable Jumbo.ControlStructures.HeaderLayout.CloseParenthesisLine, Jumbo.ControlStructures.HeaderLayout.ShouldBeSingleLine

// === VALID: the parent's layout ===

foreach ($items as $x) {
    foo();
}

if (
    $a
    && $b
) {
    foo();
}

// === INVALID: the parent's checks still run ===

foreach ( $items as $x ) {
    foo();
}

if ($a
    && $b
) {
    foo();
}

while ($a
    && $b
) {
    foo();
}

// === INVALID: a split header's ) on the last expression's line, or after a blank line ===

if (
    $a
    && $b) {
    foo();
}

if (
    $a
    && $b

) {
    foo();
}

while (
    $a

) {
    foo();
}

for (
    $i = 0;
    $i < 10;
    $i++

) {
    foo();
}

switch (
    $a

) {
    default:
        break;
}

do {
    foo();
} while (
    $a

);

// Valid: a comment on the line of a split header's ( isn't its first expression.
if ( // Both must be ready.
    $alphaReady // The first.
    && $betaReady // The second.
) {
    run();
}

while ( /* Why. */ // And why.
    $a
) {
    run();
}

// Invalid: the first expression on the ( line after a comment, and a blank line after one.
if ( /* Why. */ $alphaReady
    && $betaReady
) {
    run();
}

for ( // Why.

    $i = 0;
    $i < 10;
    $i++
) {
    run();
}

// A split catch is laid out like the other headers.
try {
    run();
} catch (
    RuntimeException
    | LogicException $e
) {
    report($e);
}

try {
    run();
} catch (RuntimeException
    | LogicException $e) {
    report($e);
}
