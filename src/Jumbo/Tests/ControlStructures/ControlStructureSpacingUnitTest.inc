<?php // phpcs:disable Jumbo.ControlStructures.ControlStructureSpacing.CloseParenthesisLine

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
