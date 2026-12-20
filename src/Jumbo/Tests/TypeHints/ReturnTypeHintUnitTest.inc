<?php

// === VALID ===

class Valid
{
    // A constructor, destructor or __clone takes no void return type.
    public function __construct() {}

    public function __destruct() {}

    public function __clone() {}

    // One whose name isn't in lower case is skipped, as Jumbo.PHP.BuiltInNameCase fixes the name first.
    public function __Construct() {}

    public function __DESTRUCT() {}

    public function __Clone() {}
}

// === INVALID: the parent's checks still run ===

class Invalid
{
    public function ids()
    {
        return [1];
    }
}

$closure = function () { run(); };

// === LESS SPECIFIC: reported, without a fix, as the doc type may be wrong ===

/**
 * @return true on success, false on failure.
 */
function saveLower(): bool
{
    return true;
}

/**
 * @return never
 */
function stop(): void
{
    exit;
}

// === Skipped while Jumbo.Commenting.PhpDocTags reads the first word as the start of a sentence ===

/**
 * @return True on success, false on failure.
 */
function saveSettings(): bool
{
    return true;
}

/**
 * @return True on success, false on failure.
 */
function saveUntyped()
{
    return true;
}

/**
 * @return Array of names.
 */
function names()
{
    return [];
}

// === A bare return; and a return with a value: no native type can be added ===

final class Returns
{
    // No @return: reported as missing any type.
    public function firstEven(array $numbers)
    {
        if ($numbers === []) {
            return;
        }

        return $numbers[0];
    }

    /**
     * @return ?int
     */
    public function firstOdd(array $numbers)
    {
        if ($numbers === []) {
            return;
        }

        return $numbers[0];
    }

    // Only a bare return: void is added.
    public function stopEarly(bool $a)
    {
        if ($a) {
            return;
        }
    }

    // A generator may have both.
    public function numbers(bool $a)
    {
        if ($a) {
            return;
        }

        yield 1;
    }
}

// A closure with both isn't reported, as it's only asked for void.
$both = function (bool $a) {
    if ($a) {
        return;
    }

    return 1;
};

// === A method that may be overridden: reported, not fixed ===

class Base
{
    /**
     * @return string The name.
     */
    public function name()
    {
        return 'base';
    }

    public function reset()
    {
    }

    // Private or final: can't be overridden, so fixed.
    private function secret()
    {
    }

    final public function sealed()
    {
    }
}

interface Named
{
    public function label();
}

abstract class Shape
{
    abstract public function area();
}

// === EMPTY CLOSURES: only one that can't be an arrow function needs a void return type ===

$empty = function () {};
$handlers = [static function (int $a) use ($b) {}];
$byReference = function () use (&$a) {};

// === DOC TYPES PHP REJECTS AS A NATIVE TYPE: not fixed ===

/**
 * @return value-of<Status> The status.
 */
function status()
{
    return 'open';
}

/**
 * @return object|Order The order.
 */
function order()
{
    return new Order();
}

/**
 * @return never
 */
function stop()
{
    exit();
}

// === A BODY THAT PHP_CODESNIFFER DOESN'T FIND: skipped ===

function heredocDefault(
    string $message = <<<'TXT'
        Hello
        TXT,
) {}
