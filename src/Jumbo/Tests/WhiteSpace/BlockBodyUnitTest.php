<?php

declare(strict_types=1);

namespace Jumbo\Tests\WhiteSpace;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.WhiteSpace.BlockBody sniff.
 */
class BlockBodyUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Empty bodies. A class, interface, trait, and enum split, with one blank line, and with two.
            103 => 1,
            107 => 1,
            112 => 1,
            118 => 1,
            // No space before the braces, two spaces, and a space inside them.
            122 => 1,
            124 => 1,
            126 => 1,
            // A promoted constructor, a split signature, a method after a line comment (not fixed), a method with a
            // blank line, and a hook's body.
            133 => 1,
            139 => 1,
            143 => 1,
            147 => 1,
            154 => 1,
            // A function, and three anonymous classes.
            160 => 1,
            166 => 1,
            168 => 1,
            169 => 1,
            // Closures: a space inside, no space before, a use list, a split signature, after a block comment, and
            // after a line comment (not fixed).
            178 => 1,
            179 => 1,
            180 => 1,
            184 => 1,
            186 => 1,
            189 => 1,
            // A catch, a finally, a while, a do, two ifs, a foreach with a blank line, a match, and a block declare.
            197 => 1,
            198 => 1,
            201 => 1,
            204 => 1,
            207 => 1,
            208 => 1,
            210 => 1,
            214 => 1,
            217 => 1,
            // Blank lines after the opening brace and before the closing one: a class, an interface, a trait, an enum,
            // a function, a method, a closure, an anonymous class, and a block declare.
            226 => 1,
            228 => 1,
            233 => 1,
            235 => 1,
            240 => 1,
            242 => 1,
            247 => 1,
            249 => 1,
            255 => 1,
            257 => 1,
            264 => 1,
            266 => 1,
            271 => 1,
            273 => 1,
            278 => 1,
            280 => 1,
            285 => 1,
            287 => 1,
            // A hook list, a hook's body, two blank lines in a hook's body, and a hook list with short hooks.
            294 => 1,
            296 => 1,
            298 => 1,
            302 => 1,
            303 => 1,
            306 => 1,
            311 => 1,
            313 => 1,
            // After a comment that ends the opening brace's line: a block declare, a hook list, and a hook's body.
            320 => 1,
            327 => 1,
            329 => 1,
            // Control structures: if, elseif, else, for, foreach, while, do, switch, try, catch, finally, and match.
            337 => 1,
            339 => 1,
            341 => 1,
            343 => 1,
            345 => 1,
            347 => 1,
            351 => 1,
            353 => 1,
            357 => 1,
            359 => 1,
            363 => 1,
            365 => 1,
            369 => 1,
            371 => 1,
            375 => 1,
            378 => 1,
            382 => 1,
            384 => 1,
            386 => 1,
            388 => 1,
            390 => 1,
            392 => 1,
            396 => 1,
            398 => 1,
            // A control structure whose body starts with a docblock, ends with a function, after a comment on the
            // opening brace's line, and with two blank lines after a class.
            403 => 1,
            411 => 1,
            413 => 1,
            415 => 1,
            416 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [];
    }
}
