<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.Region sniff.
 */
class RegionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return match ($testFile) {
            // Markers in the wrong form.
            'RegionUnitTest.1.inc' => [37 => 1, 39 => 1, 41 => 1, 43 => 1, 45 => 1, 47 => 1, 49 => 1, 51 => 1],
            // Unmatched markers, and markers in a function, a closure, an anonymous class, a hook and an array, and
            // split across blocks. Then one before a trait use statement, and two in a call.
            'RegionUnitTest.2.inc' => [
                3 => 1,
                7 => 1,
                11 => 1,
                15 => 1,
                17 => 1,
                21 => 1,
                23 => 1,
                30 => 1,
                34 => 1,
                39 => 1,
                43 => 1,
                51 => 1,
                56 => 1,
                72 => 1,
                74 => 1,
                77 => 1,
            ],
            // Blank lines before and after markers.
            'RegionUnitTest.3.inc' => [2 => 2, 6 => 2, 12 => 1, 16 => 1, 22 => 1],
            default => [],
        };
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
