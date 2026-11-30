<?php

// Allowed: comparisons.
if ($a === 1) {
}
if (isset($items[0]) && $items[0] !== null) {
}

// Fixed: the whole condition, the leftmost operand, nested parentheses, a compound assignment, a switch, and a match
// alone, after return and after an assignment to a variable.
if ($user = find($id)) {
}
if (($user = $repository->find($id)) !== null && $user->isActive()) {
}
function a()
{
    if ((($row = next($rows)) !== false)) {
        return $row;
    }

    switch ($kind = kind()) {
        case 1:
            break;
    }

    $label = match ($size = size()) {
        default => $size,
    };

    return match (($n = count()) > 1) {
        default => $n,
    };
}
if ($total += $step) {
}

// Not fixed: while, elseif, for, case, else if, after && or ??, not first, a property or array element, a comment in
// the value, and a match after other code.
while ($line = fgets($handle)) {
}
if ($a) {
} elseif ($b = foo()) {
}
for ($i = 0; $j = next($items); $i++) {
}
switch (true) {
    case $c = foo():
        break;
}
if ($a) {
} else if ($b = foo()) {
}
if ($a && ($b = foo())) {
}
if (check() || ($b = foo())) {
}
if ($items[0] = foo()) {
}
if ($b = foo(/* note */)) {
}
$x = bar() + match ($m = foo()) {
    default => 1,
};
