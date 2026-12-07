<?php

// Masked catches, reported and not fixed: after a catch of Throwable, imported or not; the same class twice; one of
// a union's types; a subclass after its parent, alone and in a union; and one type of a union.
use Throwable as AnyError;

try {
    run();
} catch (\Exception $e) {
    log1($e);
} catch (\Throwable $e) {
    log2($e);
} catch (\Error $e) {
    log3($e);
}

try {
    run();
} catch (AnyError $e) {
    log1($e);
} catch (\Exception $e) {
    log2($e);
}

try {
    run();
} catch (\App\NotFound $e) {
    log1($e);
} catch (\App\NotFound $e) {
    log2($e);
}

try {
    run();
} catch (\App\NotFound|\App\Forbidden $e) {
    log1($e);
} catch (\App\Forbidden $e) {
    log2($e);
}

try {
    run();
} catch (\Exception $e) {
    log1($e);
} catch (\RuntimeException $e) {
    log2($e);
} catch (\LogicException|\TypeError $e) {
    log3($e);
}

try {
    run();
} catch (\RuntimeException $e) {
    log1($e);
} catch (\LogicException|\UnexpectedValueException $e) {
    log2($e);
}

// Allowed: a narrower class before its parent, and a parent of a user class, which can't be known.
try {
    run();
} catch (\RuntimeException $e) {
    log1($e);
} catch (\Exception $e) {
    log2($e);
} catch (\App\NotFound $e) {
    log3($e);
}
