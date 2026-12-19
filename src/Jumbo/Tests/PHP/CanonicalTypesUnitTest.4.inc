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

/**
 * Imported, in any case, or in PascalCase as Resource and Scalar are: a class, so not reported.
 *
 * @param array<string, INTEGER> $a The values.
 * @param Resource $b The resource.
 * @param array<string, Scalar> $c The nodes.
 * @return Boolean The result.
 */
function docImported(array $a, $b, array $c): bool
{
    return true;
}

/**
 * Not imported: Binary is fixed, and so are RESOURCE and SCALAR, which aren't PascalCase.
 *
 * @param Binary $a The bytes.
 * @param RESOURCE $b The resource.
 * @return Scalar|SCALAR The result.
 */
function docNotImported($a, $b)
{
    return 1;
}

/**
 * A @return whose first word starts its description has no type: left to Jumbo.Commenting.PhpDocTags.
 *
 * @return True on success, false on failure.
 */
function docSentence(): bool
{
    return true;
}
