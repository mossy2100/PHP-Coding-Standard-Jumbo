<?php

declare(strict_types=1);

namespace Vendor\Package;

use Vendor\Other\BOOLEAN;
use Vendor\Other\integer;
use Vendor\Other\Real as double;

// Imported, in any case, or by an alias, so the class is meant: not reported.
function imported(integer $a, double $b, Boolean $c): INTEGER
{
    return $a;
}

// Qualified, so the class is meant: not reported.
function qualified(\binary $a, Other\binary $b): void {}

// Not imported, in any case: reported, but not fixed, as the class may be in another file.
function notImported(binary $a, Binary $b): void {}

// A class declared in the file isn't imported, so PHP still warns: reported, but not fixed.
final class binary {}

function declared(binary $a): void {}

// An enum's backing type can only be int or string, so an imported name there is still fixed.
enum Suit: integer {}

// A cast is still fixed.
$a = (double) $b;
