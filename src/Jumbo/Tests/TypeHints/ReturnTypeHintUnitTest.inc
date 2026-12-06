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
