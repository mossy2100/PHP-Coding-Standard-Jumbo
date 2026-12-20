<?php

// Fixed: a variable, a property, and an array element.
$a = $a ?? 1;
$b->c = $b->c ?? [];
$d['e'] = $d['e'] ?? 'none';

// Skipped: a ternary after the ??, a short ternary, a variable variable, and a call in the variable.
$a = $a ?? $b ? 'yes' : 'no';
$a = $a ?? $b ?: $c;
$$a = $a ?? 1;
$a[next($b)] = $a[next($b)] ?? 1;

// Fixed: a ternary in brackets after the ??.
$a = $a ?? ($b ? 'yes' : 'no');

// Not fixed: a comment before the ??.
$a = $a // Keep.
    ?? 1;
$a = /* Keep. */ $a ?? 1;

// Fixed: a comment after it.
$a = $a ?? 1; // Keep.
