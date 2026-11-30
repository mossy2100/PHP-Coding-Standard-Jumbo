<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.DisallowMultipleAssignments sniff.
 */
class DisallowMultipleAssignmentsUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        // Fixed, then not fixed.
        return [10 => 1, 11 => 2, 12 => 1, 13 => 1] + [19 => 1, 20 => 1, 21 => 1, 22 => 1, 23 => 1, 24 => 2];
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
