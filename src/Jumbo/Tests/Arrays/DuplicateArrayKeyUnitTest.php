<?php

declare(strict_types=1);

namespace Jumbo\Tests\Arrays;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Arrays.DuplicateArrayKey sniff.
 */
class DuplicateArrayKeyUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        // Fixed, then not fixed.
        return [8 => 1, 9 => 1, 13 => 1, 15 => 1, 18 => 1, 19 => 1, 20 => 1, 21 => 1];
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
