<?php

// Allowed: one assignment per statement, a for loop's first part, a while condition, and a default value.
$a = 1;
for ($i = 0, $j = 0; $i < 10; $i++) {}
while ($line = fgets($handle)) {}
function a($b = 1) {}

// Fixed: a chain of two and of three, to a property first, and a value over two lines.
$a = $b = foo();
$a = $b = $c = 0;
$this->total = $sum = count($items);
$a = $b = [
    1,
];

// Not fixed: a property or array element after the first target, an array element first, an assignment in a call, a
// comment between the targets, two statements on a line, and in a control structure.
$a = $this->b = foo();
$a[0] = $b = foo();
foo($a = 1);
$a = /* note */ $b = 1;
$a = $b = 1; $c = 2;
if ($a = $b = 1) {}
