<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.ControlStructureSpacing sniff.
 */
class ControlStructureSpacingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A split foreach or match header.
        if ($testFile === 'ControlStructureSpacingUnitTest.2.inc') {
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
        if ($testFile === 'ControlStructureSpacingUnitTest.3.inc') {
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
