<?php

// Fixed.
$a = $a + $b;
$a = $a . $b . 'px';
$a = $a + ($b >= 50);
$a = $a + $b and $c;

// Skipped: an operator that binds more loosely after the first one.
$a = $a + $b |> abs(...);
$a = $a + $b >= 50;
$a = $a - $b . 'px';
$a = $a | $b && $c;
$a = $a + $b || $c;
$a = $a + $b ? 1 : 0;
$a = $a + $b ?: 1;
$a = $a + $b === 3;

// A comment the fix would delete: reported, not fixed.
$total = $total // Before tax.
    + $tax;
$total = $total + /* The tax. */ $tax;
