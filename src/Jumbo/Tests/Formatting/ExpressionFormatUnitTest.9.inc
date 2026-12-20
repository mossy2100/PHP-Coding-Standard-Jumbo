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

// Valid: a closure with its attribute blocks on lines of their own, which is never split or joined: an argument,
// in parentheses after an assignment and after a pair's `=>`, and a named argument's in a list split one per line.
usort(
    $items,
    #[Pure]
    static fn($a, $b) => $a <=> $b,
);
$f = (
    #[Pure]
    static fn($x) => $x
);
$handlers = [
    'save' => (
        #[Pure]
        static fn($x) => $x
    ),
];
$items->each(
    callback: (
        #[Pure]
        static function ($item) {
            return $item;
        }
    ),
);

// Left alone: a closure whose attribute isn't on a line of its own yet.
$g = #[Pure] static fn($x) => $x;
$items->each(callback: #[Pure] fn($x) => $x);

// Invalid: a named argument's closure that starts on the call's line, without an attribute and with one.
$items->each(callback: function ($x) {
    return $x;
});
$items->each(callback: (
    #[Pure]
    static function ($item) {
        return $item;
    }
));

// An arrow function whose body ends in a bracket is an argument like any other, so it isn't hugged.
$ids = array_map(static fn($row): int
    => $row['id'], $rows);
$ids = $rows->map(static fn($row): int
    => max($row));

// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
