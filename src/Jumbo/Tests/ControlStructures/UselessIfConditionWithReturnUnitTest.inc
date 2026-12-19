<?php

function a($a)
{
    if ($a > 1) {
        return true;
    }

    return false;
}

function b($a)
{
    if ($a > 1) {
        return false;
    } else {
        return true;
    }
}

function c($a, $b)
{
    if (!$a === $b) {
        return false;
    }

    return true;
}

function d($a, $b)
{
    if ($a ?? $b > 1) {
        return true;
    }

    return false;
}

function e($a)
{
    if ($a > 1) {
        return true;
    }

    return true;
}

function f($a, $b)
{
    if ($a > 1) {
        return false;
    } else
    if ($b > 1) {
        return true;
    }

    return false;
}

function g($a)
{
    if ($a > 1) {
        return true;
        run();
    }

    return false;
}

function h($a)
{
    if ($a > 1) {
        return true;
    } else {
        return false;
        run();
    }
}

function i($a)
{
    if (!$a instanceof Foo) {
        return false;
    }

    return true;
}
