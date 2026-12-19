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

// Not fixed: and binds more loosely than =, a match that may be skipped, a comment in the parentheses, and a variable
// that's written to later in the condition.
if ($user = find($id) and $user->isActive()) {
}
if (($user = find($id) xor $b) !== null) {
}
$ready && $this->label = match ($size = size()) {
    default => $size,
};
if ((/* The current user. */ $user = find($id)) !== null) {
}
if (($a = getc($handle)) === ($a = getc($handle))) {
}
if (($a = next($items)) !== $a++) {
}
if (($a = find($id)) !== null && preg_match('/a/', 'a', $a)) {
}

// Fixed: and inside brackets, and a variable that's only read later.
if ($user = find($id and $b)) {
}
if (($a = find($id)) !== null && isset($a->name) && foo($a)) {
}
