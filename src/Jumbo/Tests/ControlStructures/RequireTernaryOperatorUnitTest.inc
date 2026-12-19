<?php

function assignments($a, $c, $d, $e, $f)
{
    if ($a > 1) {
        $b = 1;
    } else {
        $b = 2;
    }

    if (($a = foo()) > 1) {
        $b = 1;
    } else {
        $b = 2;
    }

    if ($a /* Large. */ > 1) {
        $b = 1;
    } else {
        $b = 2;
    }

    if ($a ?: $c) {
        $b = 2;
    } else {
        $b = 1;
    }

    if ($a) {
        $b = $c and $d;
    } else {
        $b = $e and $f;
    }

    if ($a > 1) {
        $b = 1;
    } // Otherwise, use two.
    else {
        $b = 2;
    }

    if ($a > 1) {
        $b = 1;
    } else /* Small. */ {
        $b = 2;
    }

    if ($a > 1) /* Large. */ {
        $b = 1;
    } else {
        $b = 2;
    }

    return $b;
}

function returns($a, $c)
{
    if ($a > 1) {
        return 1;
    } else {
        return 2;
    }
}

function assignmentInCondition()
{
    if (!$a = foo()) {
        return 1;
    } else {
        return $a;
    }
}

function assignmentAfterAnd($c)
{
    if ($c > 1 && $a = foo()) {
        return 1;
    } else {
        return $a;
    }
}

function noValueInElse($a)
{
    if ($a > 1) {
        return $a;
    } else {
        return;
    }
}

function noValueInIf($a)
{
    if ($a > 1) {
        return;
    } else {
        return $a;
    }
}

function &byReference(array &$items)
{
    if ($items) {
        return $items[0];
    } else {
        return $items[1];
    }
}

$closure = function &() use (&$items) {
    if ($items) {
        return $items[0];
    } else {
        return $items[1];
    }
};

function yieldInBranch($a)
{
    if ($a) {
        $b = yield 1;
    } else {
        $b = yield 2;
    }
}
