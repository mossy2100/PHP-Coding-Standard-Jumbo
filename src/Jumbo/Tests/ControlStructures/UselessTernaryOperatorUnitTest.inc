<?php

function cases($a, $c, $d)
{
    $b = $a > 1 ? true : false;
    $b = $a > 1 ? false : true;
    $b = $a > 1 ?: false;
    $b = foo($a) > 1 ? false : true;
    $b = [$a > 1 ? true : false, 2];

    $b = $c > 1;
    echo $a > 1 ? false : true;

    $b = $c > 1;
    $d ??= $a > 1 ? false : true;

    $b = $c > 1;
    $d .= $a > 1 ? false : true;

    $b = !$a === $c ? false : true;
    $b = $a ?? $c > 1 ? true : false;
    $b = $a > 1 ?: true;
    $b = $a > 1 ? true : true;
    $b = $a > 1 ? false : false;

    $b = match (true) {
        $a > 1 ? true : false => 1,
        default => 2,
    };

    $b = $a > 1 ? true : false and $d;
    $b = !$a instanceof Foo ? false : true;
    $b = $a ? true : false;
}

function generator($a, $c)
{
    $b = $c > 1;
    yield $a > 1 ? false : true;
}

function comments($a)
{
    $b = $a > 1 // Big.
        ? true
        : false;
    $b = $a > 1 ? true /* Big. */ : false;
    $b = $a > 1 ? true : false; // Big.
}
