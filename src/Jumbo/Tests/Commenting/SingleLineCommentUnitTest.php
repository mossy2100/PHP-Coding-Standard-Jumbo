<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.SingleLineComment sniff.
 */
class SingleLineCommentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // Spaces around the marker.
        if ($testFile === 'SingleLineCommentUnitTest.3.inc') {
            return [
                // A # comment after code, with a space before it.
                8 => 1,
                // No space before a comment after a statement, after a statement with a hash too, an argument, and a
                // brace.
                27 => 1,
                28 => 2,
                30 => 1,
                32 => 1,
                // No space after the slashes: two of them, three, a heading, after a closing brace, and after a
                // statement.
                35 => 1,
                36 => 1,
                37 => 1,
                40 => 1,
                41 => 2,
                // A # comment with no space after it: only HashComment, whose fix adds the space.
                42 => 1,
            ];
        }

        // The exceptions property cleared, then set to a custom list.
        if ($testFile === 'SingleLineCommentUnitTest.2.inc') {
            return [5 => 1, 6 => 1, 12 => 1];
        }

        // A # comment, with the default exceptions, region and endregion.
        return [
            // Text after a space, and straight after the hash.
            23 => 1,
            24 => 1,
            // Not a whole exception word, straight after the hash and after spaces.
            25 => 1,
            26 => 1,
            // After code, alone, two hashes, and a tab after the hash.
            27 => 1,
            28 => 1,
            29 => 1,
            30 => 1,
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
