<?php

// === VALID ===

$a = clone($b);
$a = clone($b, ['x' => 1]);
$a = $b->clone();
$a = clone(...);

// A space before the parentheses is left to Jumbo.Functions.FunctionCallLayout.
$a = clone ($b);

// === INVALID ===

$a = clone $b;
$a = clone $b->c;
$a = clone $b?->c()['d'] ?? $e;
$a = clone self::$b;
$a = clone \Vendor\Foo::instance();
$a = clone new Foo();
$a = clone ($b)->c;
$a = clone $$b;
$a = clone /* the original */ $b;

// Parentheses followed by a dereference hold only part of what is cloned.
$a = clone($b)->c;
$a = clone($b->up())->color;
$a = clone(new Foo())->bar->baz()[0];
$a = clone($b)[0];
$a = clone($b + $c)->magnitude;
$a = clone ($b ?: $c)::$shared;
$a = clone($b)->{$name}::{$other}()[0];
$a = clone $b->{$name};
$a = clone($b)->$$name;
$a = clone /* the copy */ ($b)->c;

// A variable variable.
$a = clone $$b->c;
$a = clone ${$b};
$a = clone($$b)->c;

// An anonymous class that's readonly, or has an attribute.
$a = clone new readonly class {
};
$a = clone new #[A] class (1) {
};
// A clone of a clone, and of a match.
$copy = clone clone $original;
$copy = clone clone($original);
$copy = clone clone clone $a->b;
$copy = clone match ($a) {
    1 => $b,
    default => $c,
};
