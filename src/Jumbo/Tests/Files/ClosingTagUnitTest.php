<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.ClosingTag sniff.
 *
 * Each case is a file of its own, as the sniff judges a whole file. The checkFilesWithMarkup property is tested in
 * RulesetComparisonUnitTest, as the sniff has finished with a file before it reads a `phpcs:set` comment in it.
 */
class ClosingTagUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return match ($testFile) {
            // Short echo tags, one with no spaces, and two blocks on one line.
            'ClosingTagUnitTest.1.inc' => [1 => 1, 2 => 1, 3 => 1, 4 => 2],
            // A closing tag on its own line, at the end of the file.
            'ClosingTagUnitTest.2.inc' => [6 => 1],
            // After a colon, a brace, a closure, a comment, and a semicolon, an empty block, and a tag on its own line.
            'ClosingTagUnitTest.3.inc'
                => [4 => 1, 5 => 1, 6 => 1, 7 => 1, 8 => 1, 9 => 1, 10 => 1, 12 => 1] + [13 => 1, 14 => 1, 17 => 1],
            // After a shebang line.
            'ClosingTagUnitTest.7.inc' => [2 => 1],
            // White space before the first opening tag and after the last closing tag isn't markup.
            'ClosingTagUnitTest.8.inc' => [3 => 1, 5 => 1],
            // ClosingTagUnitTest.4.inc has white space between its PHP blocks, which is markup,
            // ClosingTagUnitTest.5.inc has no closing tag, ClosingTagUnitTest.6.inc has markup, and
            // ClosingTagUnitTest.8.inc has white space before its first opening tag and after its last closing tag.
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
