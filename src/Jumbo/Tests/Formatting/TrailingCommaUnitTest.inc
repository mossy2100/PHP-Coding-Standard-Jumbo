<?php

// === VALID ===

use Vendor\Package\{
    ClassA,
    ClassB,
};
use Other\{Single, Pair};

$a = match ($x) {
    1 => 'one',
    default => 'other',
};
$b = match ($x) { 1 => 'one', default => 'other' };

// === INVALID ===

use Third\{
    ClassC,
    ClassD
};
use Fourth\{Single, Pair,};

$c = match ($x) {
    1 => 'one',
    default => 'other'
};
$d = match ($x) { 1 => 'one', default => 'other', };
$e = match ($x) {
    1 => 'one',
    default => 'other' // A comment after the last arm.
};

// === ANONYMOUS CLASS ARGUMENTS, VALID ===

$f = new class (1, 2) {};
$g = new class {};
$h = new class () {};
$i = new class (
    1,
    2,
) {};
// A closing parenthesis straight after a multi-line last argument isn't a split list, as in a call.
$j = new class (function () {
    return 1;
}) {};

// === MATCH CONDITIONS, VALID ===

$k = match ($x) {
    1, 2 => 'a',
    default => 'b',
};
$l = match ($x) {
    [1, 2,] => 'a',
    default => foo(1, 2),
};
// A split list of conditions needs a comma after the last.
$m = match ($x) {
    1,
    2 => 'a',
    3,
    4, => 'b',
    default => 'c',
};
// A comma inside a nested match belongs to that match.
$n = match ($x) {
    1 => match ($y) {
        2 => 'a',
        default => 'b',
    },
    default => 'c',
};

// === ANONYMOUS CLASS ARGUMENTS, INVALID ===

$o = new class (1, 2,) {};
$p = new class (
    1,
    2
) {};
$q = new class (
    1,
    2 // A comment after the last argument.
) {};

// === MATCH CONDITIONS, INVALID ===

$r = match ($x) {
    1, 2, => 'a',
    default => 'b',
};
$s = match ($x) { 1, 2, => 'a', default => 'b' };
$t = match ($x) {
    1 => 'a',
    2, 3, /* A comment. */ => 'b',
    default, => 'c',
};

// === LIST ===

list($a, $b) = $c;
list(
    $a,
    $b,
) = $c;
list($a, , $d) = $c;
foreach ($rows as list($a, $b)) {
}

list($a, $b,) = $c;
list(
    $a,
    $b
) = $c;
list($a, list($b, $d,)) = $c;

// === CLONE, EXIT AND DIE ===

$b = clone($a);
$b = clone(
    $a,
    ['c' => 1],
);
$b = clone $a;
$b = clone ($a)->c;
exit(1);
die(
    1,
);
exit;
die(function () {
    return 1;
});

$b = clone($a,);
$b = clone(
    $a,
    ['c' => 1]
);
exit(1,);
exit(
    1
);
die(
    1
);

// === ONE ARGUMENT SPLIT OVER LINES ===

// It doesn't split the argument list, so no trailing comma is allowed.
$b = clone($a, [
    'c' => 1,
]);
$d = new class ([
    1,
]) {};

$b = clone($a, [
    'c' => 1,
],);
$d = new class ([
    1,
],) {};

// A call through an expression: an array element, an array callable, a member named by an expression, and a string.
$a = $handlers[$name]($first, $second);
$a = $handlers[$name](
    $first,
    $second,
);
$a = [$object, 'method']($first);
$a = $object->{$method}($first);
$a = Foo::{$method}($first);
$a = 'strlen'($first);
$a = $handlers[$name]([
    1,
]);
$a = $handlers[$name](function () {
    return 1;
});
$a = $handlers[$name](...);

// A block's closing brace before a statement in parentheses isn't a call.
if ($a) {
    run();
}
($a ?: $b)->run(
    $first
);

$a = $handlers[$name]($first, $second,);
$a = $handlers[$name](
    $first,
    $second
);
$a = [$object, 'method']($first,);
$a = $object->{$method}(
    $first
);
$a = Foo::{$method}($first,);
$a = 'strlen'(
    $first
);
$a = $handlers[$name]([
    1,
],);

// A comma with a comment after it, in a list on one line that another sniff checks. The comment hides the comma from
// that sniff. The fix keeps the comment.
function hiddenComma($a, /* keep */): void {}

$hiddenClosure = function ($a, /* keep */) use ($c, /* keep */) {
    return $c;
};

$hiddenArrow = fn($a, /* keep */) => 1;

$hiddenArray = [1, 2, /* keep */];

$hiddenLongArray = array(1, 2, /* keep */);

[$e, $f, /* keep */] = $g;

// Valid: a comment between two items, a split list, and a list with no trailing comma.
$notHidden = [1, 2, /* keep */ 3];
$notHiddenSplit = [
    1, // One.
];
$notHiddenImport = function () use ($c) {
    return $c;
};

// A short list after a foreach's `as`, which Squiz.Arrays.ArrayDeclaration skips: a comma on one line, with keys,
// after a key, and in a nested list. Without one, or split over lines, it's right.
foreach ($rows as [$a, $b,]) {
}
foreach ($rows as ['a' => $a, 'b' => $b,]) {
}
foreach ($rows as $k => [$a, $b,]) {
}
foreach ($rows as [[$a, $b,], $c]) {
}
foreach ($rows as [$a, $b]) {
}
foreach ($rows as [
    $a,
    $b,
]) {
}

// An argument that starts on a later line than the one before it ends splits the list, as in a call, so the comma is
// allowed. The closing parenthesis is left to the layout sniff.
$u = new class (1,
    2,) {};

// A set hook's parameter list, split and on one line, without and with a comma.
class Hooked
{
    public string $a {
        set(
            string $value
        ) {
            $this->a = $value;
        }
    }

    public string $b {
        set(string $value,) {
            $this->b = $value;
        }
    }

    public string $c {
        set(string $value) {
            $this->c = $value;
        }
    }
}
