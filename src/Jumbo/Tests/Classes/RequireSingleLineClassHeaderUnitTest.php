<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.RequireSingleLineClassHeader sniff.
 */
class RequireSingleLineClassHeaderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Every class, interface, enum or anonymous class header that fits on one line.
            23 => 1,
            29 => 1,
            35 => 1,
            41 => 1,
            // One whose {} or { just fits on the line too. The header before each is one character too long.
            54 => 1,
            67 => 1,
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
