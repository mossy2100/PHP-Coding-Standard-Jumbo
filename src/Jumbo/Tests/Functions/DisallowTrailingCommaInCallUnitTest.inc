<?php

declare(strict_types=1);

namespace Vendor\Package;

// Valid: no comma on one line, or after a single argument split over lines, and one in a split list.
$a = max($b, $c);
$a = first([
    1,
    2,
]);
$a = first($b, function () {
    return 1;
});
$a = max(
    $b,
    $c,
);
$a = first(
    [
        1,
    ],
);

// A comma in a list on one line.
$a = max($b, $c,);
$a = new Collection($b,);

// A comma after a single argument split over lines, which doesn't split the list.
$a = first([
    1,
    2,
],);
$a = first($b, function () {
    return 1;
},);
$a = $c->d(fn($x) => [
    $x,
],);

// The closing parenthesis after the last argument of a split list is left to the layout sniff.
$a = max(
    $b,
    $c,);

// A comment after the comma is kept, in a call's arguments and an attribute's.
foo($a, /* keep */ $b, /* this too */);
$a = new Foo($b, /* keep */);
$a = isset($b, /* keep */);

#[Foo(1, /* keep */)]
function attributed(): void {}

// A parameter list's comma isn't a call's, so it's left to another sniff.
function declared($a, /* keep */): void {}

// An argument that starts on a later line than the one before it ends splits the list, so the comma is allowed. The
// closing parenthesis is left to the layout sniff.
foo($a,
    $b,);
foo(function () {
    return 1;
},
    $b,);

// The parameter list of a function that returns by reference, and of a set hook, aren't a call's arguments.
function &first(array $list,): int
{
    return $list[0];
}

class Hooked
{
    public string $a {
        set(string $value,) {
            $this->a = $value;
        }
    }
}
