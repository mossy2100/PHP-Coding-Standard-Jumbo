<?php

declare(strict_types=1);

namespace Jumbo\Tests\Operators;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Operators.BooleanOperatorPrecedence sniff.
 */
class BooleanOperatorPrecedenceUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed.
            12 => 1,
            13 => 1,
            14 => 2,
            15 => 2,
            16 => 2,
            18 => 1,
            19 => 1,
            20 => 1,
            21 => 1,
            24 => 1,
            // Not fixed.
            28 => 1,
            29 => 1,
            30 => 1,
            31 => 1,
            32 => 1,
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
