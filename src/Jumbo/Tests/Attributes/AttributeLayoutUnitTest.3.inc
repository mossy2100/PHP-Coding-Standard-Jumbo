<?php

// === CLOSURES AND ARROW FUNCTIONS ===

// Each attribute block on a line of its own, straight before the closure and indented the same: as an argument, and
// as an element of a list array.
usort(
    $items,
    #[Pure]
    static function (int $a, int $b): int {
        return $a <=> $b;
    },
);
$doubled = array_map(
    #[Pure]
    #[Label('double')]
    static fn(int $x): int => $x * 2,
    $items,
);
$callbacks = [
    #[Pure]
    static fn(int $x): int => $x,
];

// After other code, in parentheses: a named argument, an assignment, an operator, a pair's value, and `return`.
$items->each(callback: (
    #[Pure]
    static function ($item) {
        return $item;
    }
));
$assigned = (
    #[Pure]
    static fn(int $x): int => $x
);
$chosen = $flag
    ? $default
    : (
        #[Pure]
        static fn(int $x): int => $x
    );
$handlers = [
    'save' => (
        #[Pure]
        static fn(int $x): int => $x
    ),
];

function returned(): Closure
{
    return (
        #[Pure]
        static fn(int $x): int => $x
    );
}

// A parameter's default value, a constant and a property.
function reduce(
    array $items,
    Closure $callback = (
        #[Pure]
        static function ($carry, $item) {
            return $carry + $item;
        }
    ),
): mixed {
    return array_reduce($items, $callback, 0);
}

final class Defaults
{
    public const Closure DOUBLE = (
        #[Pure]
        static function (int $x): int {
            return $x * 2;
        }
    );

    public Closure $triple = (
        #[Pure]
        static function (int $x): int {
            return $x * 3;
        }
    );
}

// A line break after a pair's `=>`, and a closure called where it's written, in its own parentheses.
$broken = [
    'save' =>
        #[Pure]
        static fn(int $x): int => $x,
];
$called = (
    #[Pure]
    static fn(int $x): int => $x * $x
)(5) + 100;

// A comment at the end of an attribute's line.
$commented = (
    #[Pure] // Why.
    static fn(int $x): int => $x
);

// === AFTER A LIST'S OPENER OR COMMA: THE LIST IS SPLIT ===

$doubled = array_map(#[Pure] static fn(int $x): int => $x * 2, $items);
usort($items, #[Pure] static function (int $a, int $b): int {
    return $a <=> $b;
});
usort($items, #[A] #[B] fn($x) => $x);
$callbacks = [#[Pure] static fn(int $x): int => $x];
$nested = wrap(first(#[Pure] static fn(int $x): int => $x));

// === AFTER OTHER CODE: PARENTHESES ===

// A named argument.
foo(callback: #[Pure] fn() => 1);
foo(
    callback: #[Pure] function () {
        return 2;
    },
    other: #[Pure] fn() => 3,
);

// An assignment: one block, two, and blocks already on lines of their own.
$inline = #[Pure] fn(int $x): int => $x;
$twoBlocks = #[A] #[B] static function ($x) {
    return $x;
};
$continued = #[A]
    #[B]
    static function ($x) {
        return $x;
    };

// A pair's value, an operator, an arrow function's body, and `return`.
$handlers = [
    'save' => #[Pure] static fn(int $x): int => $x,
];
$chosen = $flag ? $default : #[Pure] static fn(int $x): int => $x;
$wrapped = static fn(): Closure => #[Pure] static fn(int $x): int => $x;

function returnedInline(): Closure
{
    return #[A] #[B] static fn($x)
        => $x;
}

// A parameter's default value, a constant and a property.
function reduceInline(array $items, Closure $callback = #[Pure] static function ($carry, $item) {
    return $carry + $item;
}): mixed {
    return array_reduce($items, $callback, 0);
}

final class DefaultsInline
{
    public const Closure DOUBLE = #[Pure] static function (int $x): int {
        return $x * 2;
    };

    public Closure $triple = #[Pure] static function (int $x): int {
        return $x * 3;
    };
}

// The closure's own parentheses: only the line break is added.
$called = (#[A]
    #[B]
    static fn(int $value): int => $value * $value
)(5) + 100;
$grouped = (#[Pure] static fn(int $x): int => $x);

// A comment between the attribute and the closure (not fixable), which is reported too.
$kept = #[Pure] /* Why. */ static fn(int $x): int => $x;

// === BLOCKS AND THE CLOSURE ON LINES OF THEIR OWN ===

// Two blocks on one line, and the closure on the last block's line.
$sameLine = array_map(
    #[A] #[B]
    static fn(int $x): int => $x,
    $items,
);
$sameLine = array_map(
    #[Pure] static fn(int $x): int => $x,
    $items,
);
$all = [
    #[A] #[B] static function ($x) {
        return $x;
    },
];

// A block or the closure not indented the same as the first block, whose body moves with it.
$misIndented = array_map(
    #[A]
#[B]
        static function (int $x): int {
            return $x;
        },
    $items,
);

// The closure's own parentheses: indented once, with the closing parenthesis level with the opening one's line.
$deep = (
        #[Pure]
        static function (int $x): int {
            return $x;
        }
    );
$shallow = (
#[A]
#[B]
static fn($x) => $x
);
