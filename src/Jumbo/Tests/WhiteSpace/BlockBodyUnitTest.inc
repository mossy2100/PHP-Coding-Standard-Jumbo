<?php

declare(strict_types=1);

namespace Vendor\Package;

use Exception;

// === VALID ===

final class Abbreviated extends Exception {}

interface AbbreviatedInterface {}

trait AbbreviatedTrait {}

enum AbbreviatedEnum {}

final class Filled
{
    public int $a = 1;

    public function __construct(private int $b) {}

    public function commented(): void
    {
        // Intentionally empty.
    }

    public string $c {
        get {
            $d = 'c';

            return $d;
        }

        set {}
    }

    public string $e { get => 'e'; }

    public string $f {
        get => 'f';
    }
}

interface ValidInterface
{
    public string $g { get; set; }
}

function filled(): void
{
    $a = 1;

    $b = 2;
}

$closure = static function (): void {};
$anonymous = new class {};
$readonly = new readonly class {};
$commented = static function (): void /* Why. */ {};

declare(ticks=1) {
    $a = 1;

    $b = 2;
}

declare(ticks=1) {}

if ($first) {} else {
    // Why.
}

while (next($items)) {}

do {} while (next($items));

try {
    run();
} catch (Exception) {} finally {}

$value = match ($first) {
    1 => 'one',
    default => 'other',
};

// A blank line after a comment on a line of its own passes.
final class CommentFirst
{
    public string $b {
        // A note.

        get => 'b';
    }
}

// === INVALID: EMPTY BODIES ===

// A class, interface, trait, and enum with the braces on separate lines, then with blank lines between them.
final class Split extends Exception
{
}

interface SplitInterface
{

}

trait SplitTrait
{


}

enum SplitEnum
{
}

// No space before the braces, two spaces, and a space inside them.
final class NoSpace extends Exception{}

final class TwoSpaces extends Exception  {}

final class Inner extends Exception { }

final class Holder
{
    // A promoted constructor, a split signature, a method after a line comment (reported, not fixed), and a method
    // with a blank line.
    public function __construct(private int $a)
    {
    }

    public function multi(
        int $aLongParameterNameThatPushesTheSignatureOverTheLineLengthLimitSoItStaysMultiLine,
        int $b,
    ): void {
    }

    public function lineComment(): void // Why.
    {
    }

    public function blank(): void
    {

    }

    // An empty hook body.
    public string $hooked {
        get => 'a';
        set {
        }
    }
}

function splitFunction(): void
{
}

function anonymousClasses(): array
{
    return [
        new class {
        },
        new class{},
        new class {

        },
    ];
}

function closures(): array
{
    return [
        static function (): void { },
        static function (): void{},
        static function () use ($a): void {
        },
        static function (
            int $aLongParameterNameThatPushesTheSignatureOverTheLineLengthLimitSoItStaysMultiLine,
        ): void {
        },
        static function (): void /* Why. */ {
        },
        static function (): void // Why.
        {
        },
    ];
}

// Control structures, a match, and a block declare.
try {
    run();
} catch (Exception $e) {
} finally {
}

while (next($items)) {
}

do {
} while (next($items));

if ($first) { }
if ($first){}

foreach ($items as $item) {

}

$value = match ($first) {
};

declare(ticks=1) {

}

// === INVALID: BLANK LINES ===

// A class, an interface, a trait, and an enum.
final class BlankClass
{

    public int $a = 1;

}

interface BlankInterface
{

    public function a(): void;

}

trait BlankTrait
{

    public int $a = 1;

}

enum BlankEnum
{

    case A;

}

// A function, a method, and a closure.
function blankFunction(): void
{

    run();

}

final class BlankMethod
{
    public function a(): void
    {

        run();

    }
}

$blankClosure = static function (): void {

    run();

};

// An anonymous class.
$bad = new class {

    public int $a = 1;

};

// A block declare.
declare(ticks=1) {

    $a = 1;

}

final class Invalid
{
    // A hook list, and a hook's body.
    public string $a {

        get {

            return 'a';

        }

        set {


            $this->a = $value;
        }

    }

    // A hook list with short hooks.
    public string $b {

        get => 'b';

    }
}

// A comment that ends the opening brace's line is part of that line, so a blank line after it is reported: a block
// declare, a hook list, and a hook's body.
declare(ticks=1) { // A note.

    $a = 1;
}

final class CommentOnBraceLine
{
    public string $a { // A note.

        get { /* A note. */

            return 'a';
        }
    }
}

// Control structures: if, elseif, else, for, foreach, while, do, switch, try, catch, finally, and match.
if ($ready) {

    run();

} elseif ($set) {

    run();

} else {

    run();

}

for ($i = 0; $i < 1; $i++) {

    run();

}

foreach ($items as $item) {

    run($item);

}

while ($ready) {

    run();

}

do {

    run();

} while ($ready);

switch ($ready) {

    case 1:
        break;

}

try {

    run();

} catch (Exception) {

    run();

} finally {

    run();

}

$value = match ($ready) {

    1 => 'one',

};

// A control structure whose body starts with a docblock, or starts or ends with a function or class.
if (!function_exists('greet')) {

    /**
     * Greets someone.
     */
    function greet(string $name): string
    {
        return "Hello {$name}";
    }

} else { // Why.

    class Greeter {}


}
