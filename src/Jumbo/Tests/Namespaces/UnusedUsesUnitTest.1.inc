<?php

// No miscased keyword: the parent's checks run.

namespace Vendor\Package;

use function Vendor\Helpers\helper;
use Vendor\Other\Unused;
use Vendor\Types\Handler;

function run(): string
{
    return helper();
}

// A class used only as a typed constant's type is used.
final class Holder
{
    public const ?Handler NONE = null;
}
