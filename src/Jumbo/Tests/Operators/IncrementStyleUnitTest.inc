<?php

// Left alone by PreIncrement. Three are NotStandalone, not fixed at file scope.
$i++;
$x = ++$i;
foo(++$i);
for ($j = 0; $j < 10; $j++) {}
for ($j = 0; ++$j < 10;) {}

// Invalid.
++$i;
--$i;
++$this->count;
--$items['total'];
++self::$instances;
for ($j = 0; $j < 10; ++$j) {}
for ($j = 0, $k = 0; $j < 10; ++$j, --$k) {}

// Adding or subtracting 1, fixed: a typed parameter, a decrement after a first assignment, and a for loop's step.
// $i = $i + 1 is left to Jumbo.Operators.RequireCombinedAssignmentOperator.
function a(int $count, float $total): void
{
    $count += 1;
    $total -= 1;
    $i = 0;
    while ($i < 10) {
        $i = $i + 1;
        $i = $i * 2;
    }

    $j = 5;
    $j -= 1;
    for ($k = 0; $k < 10; $k += 1) {}
}

// Not fixed: a value used, a variable that may not be a number, passed to a call, untyped, by reference, a decrement
// of a variable that may be undefined, at file scope, and with a comment.
function b(?int $n, $m, int &$r): void
{
    $x = ($n += 1);
    $n += 1;
    $m += 1;
    $r += 1;
    $s = '1';
    $s += 1;
    $t = 1;
    foo($t);
    $t += 1;
    if ($m) {
        $u = 1;
    }

    $u -= 1;
    $v = 1;
    $v += /* one */ 1;
}
$w = 0;
$w += 1;

// Not standalone, fixed: a postfix one moves after, and a prefix one before.
function c(array $items, mixed $value): void
{
    $i = 0;
    $items[$i++] = $value;
    $total = 2 * ++$i;
    if ($total > 0) {
        echo $i--;
    }
}

// Not standalone, not fixed: a return, a control structure's header, the variable used twice, an && before it, a
// property, at file scope, and a reference.
function d(array $items, int &$r): int
{
    $i = 0;
    if ($i++ > 0) {
        $items[] = 1;
    }

    $items[$i++] = $i;
    $ok = $items !== [] && $i++ > 0;
    $this->count = $this->index++;
    $r2 = $r++;

    return $i++;
}
$n = 0;
$x = $n++;

switch ($n) {
    case 1:
        ++$n;
        break;
    default:
        --$n;
}

// Not fixed: a parameter that can be null by its default, and a variable a short list writes to.
function e(int $n = null, int $m = 0): void
{
    $n -= 1;
    [$year, $m] = explode('-', $n);
    $m += 1;
}

// Not fixed: a comment between an operator and its variable.
function f(int $i): void
{
    ++/* The header. */$i;
    $total = 2 * ++/* The header. */$i;
    $total = $i/* The header. */++ * 2;
}

// Not fixed: the body of a loop and a condition without braces.
function g(array $values, bool $keep): void
{
    $i = 0;
    foreach ($values as $value)
        if ($keep) $items[$i++] = $value;
}

// Not fixed: a static property, and a 1 with a sign. Not a step: another variable, a negated one, and 1 minus one.
function h(int $count, int $name): void
{
    self::$count += 1;
    $count -= -1;
    $count += -1;
    self::$count = $count + 1;
    $$name += 1;
    $count = -$count + 1;
    $count = 1 - $count;
}
