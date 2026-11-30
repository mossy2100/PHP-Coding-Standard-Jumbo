<?php

// Nullsafe $this: allowed, then reported.
$a = $that?->b;
$a = $this->b?->c;
$a = $this?->b;
$a = $this?->b();

// Binary strings: allowed, then reported.
$a = 'b';
$a = B'abc';
$a = b"abc";
$a = b<<<EOT
    abc
    EOT;
$a = b<<<'EOT'
    abc
    EOT;

// Braces: allowed.
if ($a) {
}
$a = function () {
};
$a->{'b'} = 1;
switch ($a) {
    case 1: {
        foo();
        break;
    }
}
{
    function bar()
    {
    }
}

// Braces: reported.
{
    foo();
}
switch ($a) {
    case 1: {
        foo();
    }
        break;
}
{ foo(); }

// Return: allowed.
function one()
{
    if ($a) {
        return;
    }

    foo();
}
function two()
{
    return 1;
}

// Return: reported.
function three()
{
    foo();

    return;
}
$a = function () {
    foo();
    return; // Done.
};
function four()
{
    return /* nothing */;
}

// Dead catch: after a catch of Throwable, imported or not, or in a multi-catch, and before finally.
use Throwable as AnyError;

try {
    run();
} catch (\Exception $e) {
    log1($e);
} catch (\Throwable $e) {
    log2($e);
} catch (\Error $e) {
    log3($e);
} catch (\TypeError $e) {
    log4($e);
} finally {
    done();
}

try {
    run();
} catch (\RuntimeException | AnyError $e) {
    log1($e);
} catch (\Exception $e) {
    log2($e);
}

// Dead catch with a comment in it: reported, not fixed.
try {
    run();
} catch (\Throwable $e) {
    log1($e);
} catch (\Exception $e) {
    // Never runs.
}
