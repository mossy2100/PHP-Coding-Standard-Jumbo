<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireShortTernaryOperator sniff.
 */
class RequireShortTernaryOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A full ternary that repeats its condition.
            4 => 1,
            // The same, after a set hook's nullable type, and after a partial function application's placeholder.
            14 => 1,
            18 => 1,
            // Not fixed: a call in the condition, and a comment in the ternary. Fixed: isset().
            21 => 1,
            22 => 1,
            23 => 1,
            24 => 1,
            28 => 1,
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
