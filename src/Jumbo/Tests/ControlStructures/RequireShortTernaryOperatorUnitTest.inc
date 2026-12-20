<?php

$a = $b ?: 1;
$a = $b ? $b : 1;

// A set hook's nullable type isn't a ternary, and checking carries on after it.
class HookParameterType
{
    public ?int $nullable {
        set(?int $value) => $value;
    }
}

$a = $b ? $b : 2;

// A partial function application's placeholder isn't a ternary, and checking carries on after it.
$f = foo(1, ?);
$a = $b ? $b : 3;

// Not fixed: a call, which would be made once, not twice, and a comment in the ternary.
$a = foo() ? foo() : 4;
$a = $b->c(1) ? $b->c(1) : 5;
$a = !foo() ? 6 : foo();
$a = !$b ? 7 // Why.
    : $b;

// Fixed: isset() and a comment after the ternary.
$a = isset($b) ? isset($b) : 8; // Why.
