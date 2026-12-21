<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.HeaderLayout sniff.
 */
class HeaderLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A split foreach or match header, without the join.
        if ($testFile === 'HeaderLayoutUnitTest.5.inc') {
            return [
                // A foreach's expression on the ( line, with `as` and ) on the expression's last line.
                70 => 1,
                72 => 3,
                // `as` on the expression's last line.
                80 => 1,
                // An array that fits on a line of its own, on the ( line.
                86 => 1,
                89 => 3,
                // `as` indented twice, and its variables split over lines.
                96 => 2,
                // A comment before the break after `as` (not fixable).
                105 => 1,
                // A match's subject on the ( line.
                112 => 1,
                115 => 2,
            ];
        }

        // A foreach or match header that hugs an array, at a line length of 40.
        if ($testFile === 'HeaderLayoutUnitTest.6.inc') {
            return [
                // A hugged array's [ on the line after (.
                51 => 1,
                56 => 1,
                62 => 1,
                67 => 1,
                // A hugged header not ended on the array's last line, the last after a comment (not fixable).
                78 => 1,
                88 => 1,
                97 => 1,
                107 => 1,
                // A space inside a hugged header's parentheses.
                113 => 1,
                117 => 1,
                121 => 1,
                125 => 1,
            ];
        }

        if ($testFile === 'HeaderLayoutUnitTest.4.inc') {
            return [
                // The parent's checks: spaces in a single-line foreach, and the first expression on the ( line.
                18 => 2,
                22 => 1,
                28 => 1,
                // A split header's ) on the last expression's line.
                38 => 1,
                // A blank line before a split header's ) in an if, a while, a for, a switch and a do while, which is an
                // extra rule.
                46 => 1,
                53 => 1,
                62 => 1,
                69 => 1,
                79 => 1,
                // The first expression on the ( line after a comment, and a blank line after one.
                96 => 1,
                104 => 1,
                // A split catch with its first type on the ( line, and its ) on the last type's.
                123 => 1,
                124 => 1,
            ];
        }

        // HeaderLayoutUnitTest.1.inc is a live-coding case with an unclosed header, which must produce no
        // errors. HeaderLayoutUnitTest.2.inc and .3.inc only have headers that are too long, which is a warning.
        if ($testFile !== 'HeaderLayoutUnitTest.inc') {
            return [];
        }

        return [
            // foreach.
            9 => 1,
            // foreach containing a multi-line array.
            16 => 1,
            // for.
            26 => 1,
            // switch.
            35 => 1,
            // match.
            43 => 1,
            // Wrapped method chain.
            50 => 1,
            // A split foreach that can't be joined, as it's too long, or has a comment or a closure, so the layout
            // checks run: `as` doesn't start a line.
            59 => 1,
            66 => 1,
            75 => 1,
            // if, elseif, while and do-while.
            81 => 1,
            85 => 1,
            92 => 1,
            100 => 1,
            // catch: split but fits, twice.
            140 => 1,
            144 => 1,
            // Split but fits, with a comment after its brace that doesn't.
            163 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur: a header too long for one line, as the line length is a soft
     * limit.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'HeaderLayoutUnitTest.2.inc') {
            // With the indent set to 2: a header too long for 40 characters, split with its condition indented 2.
            return [8 => 1];
        }

        if ($testFile === 'HeaderLayoutUnitTest.3.inc') {
            // At 40 characters: a foreach and a match that hug their arrays, one whose array starts a longer
            // expression, and one whose array fits on a line of its own.
            return [5 => 1, 9 => 1, 14 => 1, 19 => 1];
        }

        if ($testFile !== 'HeaderLayoutUnitTest.inc') {
            return [];
        }

        return [
            // Too long for one line, so split.
            105 => 1,
            107 => 1,
            111 => 1,
            115 => 1,
            119 => 1,
            123 => 1,
            128 => 1,
            // catch: too long, with a variable, with one type, and with none.
            149 => 1,
            151 => 1,
            153 => 1,
        ];
    }
}
