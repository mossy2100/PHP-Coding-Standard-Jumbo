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
