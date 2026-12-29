<?php
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// phpcs:set Jumbo.Formatting.ExpressionFormat strict true

// Valid: a named argument's arrow function, on its own line, and with its `=>` on the next.
$total = myFunc(
    callback: fn($x) => $x * $rate,
);
$total = myFunc(
    size: 1,
    callback: static fn($x)
        => $x * $rate + $fee,
);

// Invalid: a named argument's arrow function that starts on the call's line.
$total = myFunc(callback: fn($x) => $x * $rate);
$total = myFunc(callback: fn($x) => $x * $rate + $fee);
$total = myFunc(a: 1, b: fn($x) => $x * $rate + $fee);
$total = myFunc(callback: fn($x)
    => $x * $rate + $fee);

// Invalid: a body too long for a line of its own is split after the break before its `=>`.
$total = myFunc(callback: fn($value) => $value * $rate + $fee + $tax + $tip);
$total = myFunc(fn($value) => $value * $rate + $fee + $tax + $tip);
$total = fn($value) => $value * $rate + $fee + $tax + $tip;
$total = fn($value) => $value
    * $rate + $fee + $tax + $tip;
return fn($value) => $value * $rate + $fee + $tax + $tip;
$map = [
    'save' => fn($value) => $value * $rate + $fee + $tax + $tip,
];
$total = fn(
    int $valueOne,
    int $valueTwo,
): int => $valueOne * $rate + $fee + $tax + $tip;

// Invalid: a ternary, a chain, and a group, split the same way.
$total = fn($value) => $value ? $longNameNumberOne : $longNameNumberTwo;
$total = fn($value) => $this->converter->convert($value)->rounded($rate, $fee);
$total = fn($value) => ($value + $rate + $fee) * ($tax + $tip);

// Invalid: a call, an array, and a `match` are split at their brackets, after the `=>`.
$total = fn($value) => convert($value, $rate, $fee, $tax, $tip);
$total = fn($value) => ['first' => $value, 'second' => $rate, 'third' => $fee];
$total = fn($value)
    => match ($value) {
        1 => 'one',
        default => 'another value',
    };

// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
