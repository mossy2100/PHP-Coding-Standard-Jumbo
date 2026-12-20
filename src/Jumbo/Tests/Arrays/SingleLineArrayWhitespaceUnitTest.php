<?php

declare(strict_types=1);

namespace Jumbo\Tests\Arrays;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Arrays.SingleLineArrayWhitespace sniff.
 */
class SingleLineArrayWhitespaceUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // An array, and a destructuring list with a long array.
            14 => 2,
            15 => 4,
            // Nested in an array on one line.
            18 => 2,
            // Nested in an array over several lines: as a value, in an arrow function, and two levels down.
            20 => 2,
            21 => 2,
            24 => 1,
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
