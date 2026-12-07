<?php

// Valid when not strict: a split that fits, and one before an operator that isn't the loosest.
$a = $b
    + $c;
$total = $someLongVariableName * $anotherLongVariableName
    + $yetAnotherLongVariableName * $finalLongVariableName + $oneMore;

// Reported: an expression written on one line that's too long.
$total = $someLongVariableName * $anotherLongVariableName + $yetAnotherLongVariableName * $finalLongVariableName + $more;

// Left alone: a condition that shares its line with `if (`.
if ($someLongVariableName > $anotherLongVariableName && $yetAnotherLongVariableName > $finalLongVariableName || $other) {
}

// Left alone: a closure whose attribute blocks aren't on lines of their own yet, which Jumbo.Attributes.AttributeLayout
// lays out first.
$pureCallbackForTheThing = #[Attribute1] #[Attribute2] static fn(int $value): int => $value * $value + $value * 3 + $value ** 2 + $value;
$pureCallbackForTheThings = #[Attribute1] static fn(int $value): int => $value * $value + $value * 3 + $value ** 2 + $value;

// Not strict: a line break after a pair's `=>` is allowed, as PER allows it.
$labels = [
    'description' =>
        'A long description that fits on a line of its own, so the line breaks before its => to put it there.',
];

// Left alone: an attribute's arguments, whose layout is Jumbo.Attributes.AttributeLayout's, on a class that ends the
// file.
#[Attribute1(
    FIRST_LONG_CONSTANT_NAME * SECOND_LONG_CONSTANT_NAME + THIRD_LONG_CONSTANT_NAME * FOURTH_LONG_CONSTANT_NAME + FIFTH_NAME,
    5,
)]
class Attributed {}
