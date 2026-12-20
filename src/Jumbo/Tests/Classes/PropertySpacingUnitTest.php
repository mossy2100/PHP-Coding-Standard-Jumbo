<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.PropertySpacing sniff.
 */
class PropertySpacingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A final class whose closing brace is on the last line, as `final` is a property modifier too.
        if ($testFile === 'PropertySpacingUnitTest.2.inc') {
            return [5 => 1];
        }

        return [
            // Too many blank lines after it. The parent still checks it.
            5 => 1,
            // No blank line after it.
            8 => 1,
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
