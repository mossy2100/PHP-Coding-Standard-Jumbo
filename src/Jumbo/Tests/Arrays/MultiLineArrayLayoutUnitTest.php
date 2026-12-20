<?php

declare(strict_types=1);

namespace Jumbo\Tests\Arrays;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Arrays.MultiLineArrayLayout sniff.
 */
class MultiLineArrayLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'MultiLineArrayLayoutUnitTest.5.inc') {
            // With the indent set to 2: a value on the line after its => indented 6.
            return [7 => 1];
        }

        // Blank lines just inside the brackets.
        if ($testFile === 'MultiLineArrayLayoutUnitTest.6.inc') {
            return [
                // One blank line, then two.
                49 => 1,
                56 => 1,
                // An associative array, and the long array syntax.
                61 => 1,
                66 => 1,
                // A nested array.
                72 => 1,
                // After a comment.
                79 => 1,
                // After the opening bracket: one blank line, two, the long array syntax, and before a comment.
                82 => 1,
                87 => 1,
                93 => 1,
                98 => 1,
                // After a comment that ends the opening bracket's line: a line comment, then a block comment.
                106 => 1,
                111 => 1,
                // Before the closing bracket, after an annotation.
                129 => 1,
            ];
        }

        // An array that starts a foreach or match header is left to Jumbo.ControlStructures.ControlStructureSpacing.
        // One after `=` is still reported.
        if ($testFile === 'MultiLineArrayLayoutUnitTest.3.inc') {
            return [26 => 1];
        }

        // A value wrapped after its =>: indented too far, too little, and in a long array.
        if ($testFile === 'MultiLineArrayLayoutUnitTest.4.inc') {
            return [72 => 1, 74 => 1, 79 => 1];
        }

        // Each value on a line of its own.
        if ($testFile === 'MultiLineArrayLayoutUnitTest.2.inc') {
            return [
                // The first value on the bracket's line.
                44 => 1,
                // Two values on a line, in a short array, a long array and a destructuring list.
                49 => 1,
                54 => 1,
                58 => 1,
                // The first value after a comment on the bracket's line.
                61 => 1,
                // A value after an arrow function, and an arrow function as the first value.
                67 => 1,
                71 => 1,
                // Mixed keyed and unkeyed values: two on a line, three on a line, and the first on the bracket's line.
                77 => 1,
                78 => 2,
                81 => 1,
                // A single value on the bracket's line.
                92 => 1,
                95 => 1,
                // Keyed values: two on a line, without and with a comment between, and the first on the bracket's line.
                104 => 1,
                105 => 1,
                107 => 1,
                // A destructuring list in a foreach.
                121 => 1,
            ];
        }

        return [
            // After =>.
            128 => 1,
            // After return.
            134 => 1,
            // After =.
            139 => 1,
            // After a comment (not fixable).
            145 => 1,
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
