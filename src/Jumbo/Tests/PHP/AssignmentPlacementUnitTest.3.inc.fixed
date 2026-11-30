<?php

// InStatement: after return, echo, print, throw and yield.
function a(): iterable
{
    echo $b = 2;
    print $c = 3;
    yield $d = 4;
    throw $e = new Exception();

    return $total = 5;
}

// Each check turned off.
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInCondition false
if ($f = foo()) {
}
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInCondition true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInWhileCondition false
while ($g = foo()) {
}
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInWhileCondition true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInStatement false
echo $h = 1;
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInStatement true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInExpression false
$i = $j = 1;
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInExpression true
