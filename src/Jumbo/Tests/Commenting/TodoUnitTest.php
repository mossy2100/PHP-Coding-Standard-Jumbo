<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.Todo sniff.
 */
class TodoUnitTest extends AbstractSniffTestCase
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
            // Markers in the wrong form, in each kind of comment, and markers with no note.
            'TodoUnitTest.1.inc' => [
                17 => 1,
                18 => 1,
                19 => 1,
                20 => 1,
                21 => 1,
                22 => 1,
                23 => 1,
                24 => 1,
                26 => 1,
                28 => 1,
                29 => 2,
                30 => 1,
                31 => 2,
            ],
            // Docblocks: at the end of the description, in the summary, before more description, in the middle of a
            // paragraph (not fixed), and in a tag's description.
            'TodoUnitTest.2.inc' => [28 => 1, 33 => 2, 42 => 1, 54 => 2, 65 => 1],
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
