<?php

function names(int $a = null, \Foo &$b = null, int|string $c = NULL, \Countable&\Iterator $d = null): void {}
function split(
    ( A & B )|C $a = null,
    array $b = \null,
): void {}
$a = function (self $a = null): void {};
$a = fn(int $a = null): ?int => $a;

// Valid.
function valid(?int $a = null, $b = null, mixed $c = null, int|null $d = null, (A&B)|null $e = null, int $f = 1): void {}
