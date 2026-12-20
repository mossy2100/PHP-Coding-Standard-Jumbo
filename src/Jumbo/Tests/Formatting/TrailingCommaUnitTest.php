<?php

declare(strict_types=1);

namespace Jumbo\Tests\Formatting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Formatting.TrailingComma sniff.
 */
class TrailingCommaUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'TrailingCommaUnitTest.2.inc') {
            // A match arm's conditions. Split over lines with no comma after the last: before =>, before a wrapped
            // =>, before a comment, and after a last condition that spans lines, a call then an array. Then with a
            // comma after one condition over lines: a call, and an operator expression, also before a comment. Then on
            // one line with a comma, before a wrapped =>.
            return [33 => 1, 35 => 1, 38 => 1, 42 => 1, 46 => 1, 50 => 1, 52 => 1, 54 => 1, 56 => 1];
        }

        return [
            // A multi-line compound namespace without a trailing comma.
            21 => 1,
            // A single-line compound namespace with one.
            23 => 1,
            // A multi-line match without a trailing comma.
            27 => 1,
            // A single-line match with one.
            29 => 1,
            // A multi-line match without one, before a comment.
            32 => 1,
            // A match arm's conditions split over lines, with no comma after the last.
            62 => 1,
            // Anonymous class arguments: a comma on one line, then none on several, with and without a comment.
            78 => 1,
            81 => 1,
            85 => 1,
            // A comma in a match arm's conditions on one line: alone, in a one-line match, before a comment, default.
            91 => 1,
            94 => 1,
            97 => 1,
            98 => 1,
            // list(): a trailing comma on one line, a missing one on several, and one in a nested list.
            112 => 1,
            115 => 1,
            117 => 1,
            // clone() and exit() with a trailing comma on one line, and clone(), exit() and die() missing one on
            // several.
            137 => 1,
            140 => 1,
            142 => 1,
            144 => 1,
            147 => 1,
            // A comma after a single argument split over lines, in clone() and an anonymous class.
            162 => 1,
            165 => 1,
            // A call through an expression: a comma on one line, and none on several.
            193 => 1,
            196 => 1,
            198 => 1,
            200 => 1,
            202 => 1,
            204 => 1,
            // A comma after a single argument split over lines, in a call through an expression.
            208 => 1,
            // A comma with a comment after it, in a parameter list, a closure's use list, an array and a short list.
            212 => 1,
            214 => 2,
            218 => 1,
            220 => 1,
            222 => 1,
            224 => 1,
            // A comma in a short list on one line after a foreach's `as`.
            237 => 1,
            239 => 1,
            241 => 1,
            243 => 1,
            // A set hook's parameter list.
            263 => 1,
            270 => 1,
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
