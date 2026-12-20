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
