<?php

function a($a, $c)
{
    // Fixed: return, throw, and exit start the branch's last statement.
    if ($a > 1) {
        return 1;
    } else {
        $b = 2;
    }

    if ($a > 2) {
        throw new RuntimeException();
    } elseif ($a > 3) {
        exit(1);
    } else {
        $b = 3;
    }

    // Not reported: the exit is part of a statement that only exits sometimes.
    if ($a > 4) {
        $b = $c ?: exit(1);
    } else {
        $b = 2;
    }

    if ($a > 5) {
        $b = $c ?? throw new RuntimeException();
    } else {
        $b = 2;
    }

    if ($a > 6) {
        $b = array_map(static fn(int $x): int => $x > 0 ? $x : throw new RuntimeException(), $c);
    } else {
        $b = 2;
    }

    // Not reported: an elseif branch that only exits sometimes.
    if ($a > 7) {
        return 1;
    } elseif ($a > 8) {
        $b = $c ?: die();
    } else {
        $b = 3;
    }

    return $b;
}

function comments(int $a): int
{
    // Not fixed: a comment between the else and its brace.
    if ($a > 1) {
        return 1;
    } else /* Small. */ {
        return 2;
    }
}

function commentInBody(int $a): int
{
    if ($a > 1) {
        return 1;
    } else { // Small.
        return 2;
    }
}
