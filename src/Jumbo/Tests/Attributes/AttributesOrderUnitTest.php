<?php

declare(strict_types=1);

namespace Jumbo\Tests\Attributes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Attributes.AttributesOrder sniff.
 */
class AttributesOrderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A set order.
        if ($testFile === 'AttributesOrderUnitTest.2.inc') {
            return [13 => 1];
        }

        return [
            19 => 1,
            // With comments that end a block's line.
            27 => 1,
            31 => 1,
            36 => 1,
            // In a parameter list.
            40 => 1,
            // With another comment (not fixable).
            44 => 1,
            49 => 1,
            52 => 1,
            55 => 1,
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
