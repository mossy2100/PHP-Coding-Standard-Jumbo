<?php

// Allowed: one kind of operator, parentheses already, or a ternary between them.
$x = $a && $b && $c;
$x = ($a && $b) || $c;
$x = $a && ($b || $c);
$x = foo($a && $b) || $c;
$x = $a ? $b && $c : $d || $e;
$x = [$a && $b, $c || $d];

// Fixed: each && group wrapped.
$x = $a && $b || $c;
$x = $a || $b && $c;
$x = $a || $b && $c || $d;
$x = $a && $b || $c && $d;
if (!$a && $b->isReady() || isset($c['key']) && $c['key'] > 1) {
}
return $a instanceof Foo && $b === null || (int) $c;
$x = $p ?? $a && $b || $c;
$x = foo(name: $a && $b || $c);
$x = $a /* first */ && $b || $c;
$x = $a
    && $b
    || $c;

// Reported, not fixed: and, or or xor, an assignment after the operators, a token that may bind more loosely, and a
// ?? between them.
$x = $a and $b or $c;
$x = $a && $b xor $c;
$x = $a || $b && $c = 1;
$x = $a && $b || fn () => $c;
$x = $a && $b ?? $c || $d;
