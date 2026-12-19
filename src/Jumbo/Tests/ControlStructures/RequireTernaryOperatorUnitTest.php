<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireTernaryOperator sniff.
 */
class RequireTernaryOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed: an assignment, one with an assignment in brackets in its condition, and one with a comment in its
            // condition.
            5 => 1,
            11 => 1,
            17 => 1,
            // Not fixed: a short ternary in the condition, then a comment before the else, after it, and before the
            // if's brace.
            23 => 1,
            35 => 1,
            42 => 1,
            48 => 1,
            // Fixed: a return.
            59 => 1,
            // Not fixed: an assignment in the condition, alone and after &&.
            68 => 1,
            77 => 1,
            // Not reported: `and` in a branch (29), a return with no value (86, 95), a function or closure that returns
            // by reference (104, 112), and yield in a branch (121).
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
