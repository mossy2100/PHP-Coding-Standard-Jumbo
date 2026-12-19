<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.TraitUseOrder sniff.
 */
class TraitUseOrderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Three statements, then two names in one statement.
            35 => 1,
            48 => 1,
            // With a comment at the end of a line, on the lines above, and a region marker.
            54 => 1,
            64 => 1,
            78 => 1,
            // In an anonymous class in a class.
            92 => 1,
            // A comment among the names (not fixable).
            101 => 1,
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
