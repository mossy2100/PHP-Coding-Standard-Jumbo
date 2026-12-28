<?php

// phpcs:set Jumbo.Operators.OperatorPlacement requireExactConditionIndent true

// === VALID ===

// An operator in the value of an = or => that starts a line is indented once past that line.
$total
    = $price + $tax
        + $shipping;
$message
    .= 'Some text, '
        . 'and more.';
$items = [
    'total'
        => $price
            + $tax,
];
$add = fn(int $x)
    => $x
        + $tax;
if (
    $total
    = $price
        + $tax
) {
    run();
}

// In a group in the value, once past the line with the group's opening parenthesis.
$isValid
    = $a && (
        $b
        || $c
    );

// In a closure in the value, once past its own statement's line.
$callback
    = function () {
        return $price
            + $tax;
    };

// `and` binds more loosely than =, so it isn't in the value.
$file
    = open()
    and read();

// An = that doesn't start a line changes nothing.
$total = $price
    + $tax;

// === INVALID ===

// Level with the = or =>.
$total
    = $price + $tax
    + $shipping;
$message
    .= 'Some text, '
    . 'and more.';
$items = [
    'total'
        => $price
        + $tax,
];
$size = match ($code) {
    1
        => $price
        + $tax,
};
$add = fn(int $x)
    => $x
    + $tax;
function totals(): Generator
{
    yield 'total'
        => $price
        + $tax;
}
if (
    $total
    = $price
    + $tax
) {
    run();
}

// Indented twice past it.
$total
    = $price
            + $tax;
