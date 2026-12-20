<?php

declare(strict_types=1);

namespace Jumbo\Tests\CodeAnalysis;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.CodeAnalysis.ForeachUniqueAssignment sniff.
 */
class ForeachUniqueAssignmentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Not fixed, as only the developer knows which variable was meant.
            8 => 1,
            11 => 1,
            14 => 1,
            19 => 1,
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
