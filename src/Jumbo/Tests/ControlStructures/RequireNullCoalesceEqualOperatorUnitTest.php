<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireNullCoalesceEqualOperator sniff.
 */
class RequireNullCoalesceEqualOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A variable, a property, and an array element.
            4 => 1,
            5 => 1,
            6 => 1,
            // Not reported: a ternary or short ternary after the ??, a variable variable, and a call in the variable (9
            // to 12). Reported: a ternary in brackets.
            15 => 1,
            // Not fixed: a comment before the ??. Fixed: a comment after it.
            18 => 1,
            20 => 1,
            23 => 1,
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
