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

$closure = function () {};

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
