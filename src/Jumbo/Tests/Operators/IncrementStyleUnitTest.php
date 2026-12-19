<?php

declare(strict_types=1);

namespace Jumbo\Tests\Operators;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Operators.IncrementStyle sniff.
 */
class IncrementStyleUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Not standalone, at file scope.
            5 => 1,
            6 => 1,
            8 => 1,
            // Statements: a variable, a decrement, a property, an array element and a static property.
            11 => 1,
            12 => 1,
            13 => 1,
            14 => 1,
            15 => 1,
            // A for loop's step, and two in one step.
            16 => 1,
            17 => 2,
            // Adding or subtracting 1, fixed.
            23 => 1,
            24 => 1,
            27 => 1,
            32 => 1,
            33 => 1,
            // Not fixed.
            40 => 1,
            41 => 1,
            42 => 1,
            43 => 1,
            45 => 1,
            48 => 1,
            53 => 1,
            55 => 1,
            58 => 1,
            // Not standalone, fixed.
            64 => 1,
            65 => 1,
            67 => 1,
            // Not standalone, not fixed.
            76 => 1,
            80 => 1,
            81 => 1,
            82 => 1,
            83 => 1,
            85 => 1,
            88 => 1,
            // The first statement after a label.
            92 => 1,
            95 => 1,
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
