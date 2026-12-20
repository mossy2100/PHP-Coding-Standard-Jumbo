<?php

// Allowed: one assignment per statement, a for loop's first part, and a default value. A while condition is
// InWhileCondition.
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
// comment between the targets, and two statements on a line. In an if, it's InCondition, moved out, then split.
$a = $this->b = foo();
$a[0] = $b = foo();
foo($a = 1);
$a = /* note */ $b = 1;
$a = $b = 1; $c = 2;
if ($a = $b = 1) {}

// Not fixed: and binds more loosely than =, so it isn't in the value.
$a = $b = foo() and bar($a);

// Fixed: a chain after a case label. Allowed: a compound assignment. Not fixed: a chain in a for loop's first part.
switch ($x) {
    case 1:
        $a = $b = foo();
        break;
    default:
        $a = $b = bar();
}
$a = $b += 1;
for ($i = $j = 0; $i < 10; $i++) {}

// Not fixed: a variable assigned to twice, probably a typo for another.
$total = $total = 1;
$a = $b = $a = 2;
