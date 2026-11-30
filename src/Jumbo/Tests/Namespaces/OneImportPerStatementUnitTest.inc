<?php

namespace App;

// Allowed: one import per statement, and uses that aren't imports.
use Vendor\Package\ClassA;
use function Vendor\Package\helper;

// Several imports: fixed.
use Vendor\X, Vendor\Y as Why;
use function Vendor\a, Vendor\b;

// A compound namespace: fixed, with an alias, a function and a constant moved to their own statements, a trailing
// comma, and over several lines.
use Vendor\Package\{ClassB, Sub\ClassC as C};
use Vendor\Mixed\{ClassD, function format, const LIMIT};
use function Vendor\Helpers\{first, last,};
use Vendor\Split\{
    ClassE,
    ClassF,
};

// With a comment inside: reported, not fixed.
use Vendor\Commented\{ClassG, /* note */ ClassH};
use Vendor\Z, /* note */ Vendor\W;

class Holder
{
    use TraitA, TraitB;

    public function run(): void
    {
        $f = function () use ($a, $b) {};
    }
}
