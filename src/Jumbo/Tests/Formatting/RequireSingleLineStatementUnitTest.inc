<?php

// Valid: on one line, too long to collapse, a chain of two or more, a comment, or a body.
$a = $b ? 1 : 2;
$abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz
    = $abcdefghijklmnopqrstuvwxyz;
$a
    ->b()
    ->c();
$d = $a
    ?->b()
    ?->c();
$a = $b // Why.
    + $c;
$a = $b ?? function () {
    return 1;
};
$a = <<<'X'
    b
    X
    . 'c';
// Left to their own sniffs, a split compound type and `++` too.
$count
    ++;
class G
{
    public A
        |B $j;
}
$a = foo(
    1,
);
$a = [
    1,
];
for (
    $i = 0;
    $i < 1;
    $i++
) {
    foo();
}
// Attributes and a case label aren't part of the statement.
class A
{
    #[B]
    public int $c = 1;
}
switch ($a) {
    case 1:
        $b = 2;
        break;
    default:
        $c = 3;
        break;
}
#[D]
const E = 1;
// Left to Jumbo.Formatting.ExpressionFormat: a line break at an assignment's operator, a property's default too,
// before a call's opening bracket, in an `echo` list, at an operator beside a body, inside grouping parentheses, or at
// a ternary's `?` or `:`.
$a = (
    $b
);
$a = $b ? (
    $c
) : 2;
$a = $b
    ? 1
    : 2;
$a = $b
    ?? function () {
        return 1;
    };
$a = $b
    ?? new class {
        public int $c;
    };
$a = $b
    ?? match ($c) {
        1 => 2,
        default => 3,
    };
$a = function () {
    return 1;
}
    ?? null;
echo $a,
    $b;
$a = new
    Foo();
$a
    = $b ? 1 : 2;
$a =
    $b;
class J
{
    public int $h
        = 1;
}
$a =
    foo(function () {
        return 1;
    });
$a =
    [
        'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz',
        'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz',
        'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz',
    ];
// Left to Jumbo.Formatting.ExpressionFormat: a line break at a binary operator.
$a = $b
    + $c;
$a = $b
    ?? $c;
$a = $b
    && $c;
$a = $b ? $c
    . $d : 2;
function f()
{
    return $a
        + $b;
}
class H
{
    public const I = 1
        + 2;
}

// Invalid: all of these fit, a break after a keyword and a `global` list too.
function g()
{
    global $config,
        $logger;

    return
        $config;
}
$a = $b
    ->c;
switch ($a) {
    case (
        $b
    ):
        break;
}
$a = foo(
    1,
)
    ->bar();

// Invalid: the lines around a body, or a call or array too long to collapse, are joined, a break before its keyword
// too, but not a break before a ternary's `?` or `:`.
function returnsClosure()
{
    return
        function () {
            return 1;
        };
}
function returnsMatch($x)
{
    return
        match ($x) {
            1 => 2,
            default => 3,
        };
}
function returnsTernary($b)
{
    return
        $b
        ? function () {
            return 1;
        }
        : null;
}
function returnsTernaryOnClosure()
{
    return
        foo(function () {
            return 1;
        })
        ? 1
        : 2;
}
$a = $b
    ?? ['abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz', 'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz'];

// Valid: a comment in the part to join, a chain of two or more with a body, a body whose head is split, which its own
// sniff joins first, or a ternary's `?` and `:` around a body.
function returnsSplitClosure()
{
    return
        function (
            $a,
        ) {
            return $a;
        };
}
$a = $b // Why.
    ?? function () {
        return 1;
    };
$a = $b
    ? function () {
        return 1;
    }
    : null;
$a
    ->b(function () {
        return 1;
    })
    ->c();

// Valid: a closure's attributes in parentheses of their own, laid out by Jumbo.Attributes.AttributeLayout.
$d = (
    #[A]
    #[B]
    static function ($x) {
        return $x;
    }
);
$g = (
    #[A]
    #[B]
    static fn(int $value): int => $value * $value + $value * 3 + $value ** 2 + $value * 4 + $value ** 5 + $value * 6
)(5) + 100;

// Valid: an anonymous class's attributes, on the lines after `new`, laid out by Jumbo.Attributes.AttributeLayout.
$e = new
    #[A]
    class {
        public int $a = 1;
    };
$f = foo(new
    #[A]
    class {});

// Valid: a closure's attributes are on lines of their own, so the statement can't go on one line.
$b = (
    #[A]
    #[B]
    static fn($x) => $x
);
$b = #[A]
    static fn($x) => $x;

// Invalid: the line before a closure in parentheses with its attributes is joined, and the closure moves with it.
return
    (
        #[A]
        static fn($x) => $x
    );

// Invalid: the line before an anonymous class's attributes is joined as far as `new`.
return
    new
        #[A]
        class {
            public int $a = 1;
        };

// Valid: a goto label on a line of its own.
function withLabel(): int
{
    last:
    return 1;
}

// Valid: a case condition that can't go on one line, as it holds a closure, a match, or a comment. The statement after
// a label whose condition holds a match isn't part of the label.
switch (true) {
    case (
        array_any($users, static function (User $user): bool {
            return $user->isActive();
        })
    ):
        run();
        break;
    case match ($size) {
        1 => 'a',
        default => 'b',
    }:
        run();
        break;
    case in_array($a, [
        'a', // First.
        'b',
    ]):
        run();
        break;
}

// In a closure that's an argument, but not a for header, even there.
$counts = array_map(static function (array $row): int {
    static $calls = 0,
        $misses = 0;

    switch (count($row)) {
        case $offset
            + 1:
            return 1;
        default:
            for (
                $i = 0; $i < 3;
                $i++
            ) {
                run($i);
            }
    }

    return count($row);
}, $rows);

// A break before an arrow function's =>. Jumbo.Formatting.ExpressionFormat reads the first three, from the assignment, an
// operator, and a call, but not the rest.
$double = fn(int $x): int
    => $x;

function arrowFunctions()
{
    yield fn(int $x): int
        => $x + 1;
    yield fn(int $x): int
        => foo($x);
    yield fn(int $x): int
        => $x;
    yield fn(int $x): int
        => throw new Exception();
    $a = $b ?: fn(int $x): int
        => $x;
}

// Left to Jumbo.ControlStructures.SwitchDeclaration: a line break after `case`, or before its colon.
switch ($size) {
    case
        0:
        break;
    case 1
        :
        break;
}
