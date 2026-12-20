<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.RequireExplicitAssertion sniff.
 */
class RequireExplicitAssertionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            5 => 1,
            // Not fixed: a description, on the same line, on the next, and beside a tag that's fixed.
            10 => 1,
            14 => 1,
            20 => 1,
            21 => 1,
            // A summary, which stays.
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
