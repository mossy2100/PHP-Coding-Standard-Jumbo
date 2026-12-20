<?php

// Fixed by the parent: nothing looser than === in the argument.
$a = is_null($b);
$a = !is_null($b['c']);
$a = is_null($b + 1);

// Fixed, with the argument in parentheses: ??, ?:, a ternary, a compound assignment, &&, and, and ===.
$a = is_null($row['name'] ?? $default);
$a = !is_null($b ?: $c);
$a = is_null($b ? $c : null);
$a = is_null($b .= 'x');
$a = is_null($b && $c);
$a = is_null($b and $c);
$a = is_null($b === $c);

// Fixed, with the comparison in parentheses too: a cast, a . after, and a comparison before.
$a = (int) is_null($b ?? $c);
$a = is_null($b ?? $c) . 'x';
$a = $d == is_null($b ?? $c);

// Not fixed: a named argument, a spread, a trailing comma, a comment, an =, and a double !.
$a = is_null(value: $b);
$a = is_null(...$b);
$a = is_null($b,);
$a = is_null(/* the name */ $b ?? $c);
$a = is_null($b = $c ?? $d);
$a = !!is_null($b ?? $c);

// Fixed, with the comparison in parentheses: beside an operator that binds more tightly than ===.
$a = 'Missing: ' . is_null($name);
$a = !is_null($name) . 'x';
$a = 1 + is_null($name) * 2;
$a = 1 < is_null($name);
$a = -is_null($name);
$a = (int) is_null($name);
$a = true === is_null($name);
$a = is_null($name) == $b;

// Not fixed: an operator that binds more tightly than !.
$a = !is_null($name) ** 2;

// Valid: a first-class callable.
$a = array_filter($values, is_null(...));
