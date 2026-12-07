<?php

// === VALID ===

// Beside an operator: precedence isn't judged.
$p = ($a * $b) + $c;
$q = $a + ($b * $c);
$r = ($a && $b) || $c;
$t = ($a > $b) ? ($a) : ($b);
$n = (int) ($a / $b);
$o = !($a instanceof Foo);
$u = -($a);

// Part of a value: followed by ->, ::, ( or [.
$v = (new Foo())->bar();
$w = (clone $a)->b;
$c = ($class)::create();
$i = (function () {
    return 1;
})();
$j = ($list)[0];

// Not grouping parentheses, or needed by the keyword.
exit(1);
die('x');
$k = clone($a);
$l = new ($class)();
$m = isset($a);
foo($a);
if ($a) {
    $a = array($b);
}

// A closure with attributes, which go on lines of their own.
$pure = (
    #[Pure]
    fn(int $x): int => $x * 2
);

function pure(): Closure
{
    return (
        #[Pure]
        static fn(int $x): int => $x
    );
}

// and, or and xor bind more loosely than an assignment, print and yield.
$x = ($a and $b);
$x = ($a or $b);
$x = ($a xor $b);
print ($a and $b);

// A yield with a key.
function keyed()
{
    $sent = (yield $a => $b);
}

// A case condition split over lines.
switch ($a) {
    case (
        $a > $b
        && $b > $c
    ):
        break;
}

// A statement.
($item);

// A yield or an arrow function in a key or a match arm's condition, which would take the => after it.
function keys()
{
    $y = [(yield $a) => 1];
    $y = [($b ?? yield $a) => 1];
    $z = match ($f) {
        (fn() => 1) => 1,
        default => 0,
    };
}

// Empty.
$e = foo();

// === INVALID ===

// After an assignment operator.
$x = ($a + $b);
$x .= ($a . $b);
$x ??= ($a);
$x = ($a = $b);
$x = ($a ? $b : $c);
const LIMIT = (1 + 2);

// After =>, in an array, a match arm, an arrow function, and a yield.
$y = ['k' => ($b - 1)];
$z = match ($a) {
    1 => ($b + 1),
    default => ($b)
};
$f = fn(int $n): int => ($n * 2);

function gen()
{
    yield 'k' => ($a + 1);
}

// After a keyword, with and without a space.
function keywords()
{
    echo ($a);
    echo('x');
    echo ($a), ($b);
    print('x');
    yield ($a);
    yield from ($a);
    include('a.php');
    require_once(__DIR__ . '/b.php');
    throw (new Exception());
    return ($a + $b);
}

while (true) {
    break (1);
    continue (1);
}

// A list item, a named argument, an index, and nested parentheses.
foo(($a + 1), ($b));
foo(name: ($a + 1));
$y = [($a + 1), ($b)];
$k = $list[($a + 1)];
$z = (($a + $b)) * $c;

// A control structure's condition, and a for header's parts.
if (($a > $b)) {
    $a = 1;
}
for ($i = ($a + 1); ($i < $b); ($i++)) {
    $a = 1;
}
switch ($a) {
    case ($b + 1):
        break;
}

// Split over lines: the white space just inside goes too.
$s = (
    $a
    && $b
);
$g = (
    function () {
        return 1;
    }
);

// An array key, a match arm's conditions, a yield's key, and a foreach subject.
$y = [($a) => 1, ($b + 1) => 2];
$y = array(($a) => 1);
$z = match (true) {
    ($a > 1) => 1,
    ($a < 0), ($a === 0) => 2,
    default => 0,
};
foreach (($list) as $item) {
    $a = 1;
}

function yieldKey()
{
    yield ($a) => $b;
}

// A comment just inside stays where it is, with the white space beside it.
$h = ( // First.
    $a + $b
);
$h = (
    $a + $b // Last.
);
$h = (/* Inline. */ $a);
?>
<p><?= ($a) ?></p>
