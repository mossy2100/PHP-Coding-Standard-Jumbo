<?php

// === VALID ===

$a = fn($x) => $x;
$b = array_map(fn($x) => $x * 2, $list);
$c = fn($x)
    => $x;

// === INVALID ===

// A line break after fn, without and with a comment in the way.
$g = fn
($x) => $x;
$h = static fn
    &($x) => $x;
$i = fn // Why.
($x) => $x;

// A blank line before a wrapped =>.
$j = fn(int $x): int

    => $x;

// Valid: a wrapped => after a comment.
$k = fn(int $x): int // Doubles.
    => $x * 2;
$l = fn(int $x): int
    // Doubles.
    => $x * 2;

// Not one space before a =>, without and with a comment before it.
$m = fn($x)=> $x;
$n = fn($x)   => $x;
$o = fn($x) /* Why. */=> $x;
