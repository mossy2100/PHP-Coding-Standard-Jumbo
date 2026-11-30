<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.AssignmentInCondition sniff.
 */
class AssignmentInConditionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        // Fixed, then not fixed.
        return [11 => 1, 13 => 1, 17 => 1, 21 => 1, 26 => 1, 30 => 1, 34 => 1]
            + [39 => 1, 42 => 1, 44 => 1, 47 => 1, 51 => 1, 53 => 1, 55 => 1, 57 => 1, 59 => 1, 61 => 1];
    }
}
