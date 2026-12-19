<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.EmbeddedPhp sniff.
 */
class EmbeddedPhpUnitTest extends AbstractSniffTestCase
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
            // With the indent set to 2: code after markup on the opening tag's line indented 6, and an opening tag
            // indented 4 past the line before it.
            'EmbeddedPhpUnitTest.8.inc' => [5 => 1, 10 => 1],
            'EmbeddedPhpUnitTest.inc' => [
                // A semicolon in a short echo tag.
                20 => 1,
                // The code one level past the tags, on the first line and a later one.
                29 => 1,
                30 => 1,
                36 => 1,
                // Code on a tag's line.
                41 => 1,
                43 => 1,
                46 => 1,
                51 => 1,
                // Markup on a tag's line, with the code level with it.
                55 => 1,
                // A short echo tag over several lines (not fixable).
                59 => 1,
                64 => 1,
                // A closing tag not level with its opening tag.
                72 => 1,
                77 => 1,
                // An empty tag on one line.
                81 => 1,
                82 => 1,
                83 => 1,
            ],
            'EmbeddedPhpUnitTest.3.inc' => [
                // The only block in the file, in markup, one level past its tags.
                3 => 1,
            ],
            'EmbeddedPhpUnitTest.5.inc' => [
                // A first tag with only an indent before it.
                2 => 1,
            ],
            'EmbeddedPhpUnitTest.6.inc' => [
                // A tag on one line that only echoes.
                17 => 1,
                // Code on the opening tag's line.
                33 => 1,
                // The code level with the markup's line, or two levels past it.
                36 => 1,
                39 => 1,
                // A later statement indented too far.
                43 => 1,
                // A closing tag indented past the markup's line.
                48 => 1,
                // Code on the closing tag's line.
                51 => 1,
                // Inside an element, code on the opening tag's line and on the closing tag's.
                53 => 1,
                55 => 1,
            ],
            // A semicolon in a short echo tag, and tags that only echo.
            'EmbeddedPhpUnitTest.7.inc' => [7 => 1, 8 => 1, 9 => 1, 10 => 1],
            // Code level with a tag indented by 1 space, level with a line of markup indented by 3, and two levels past
            // one indented by 1.
            'EmbeddedPhpUnitTest.9.inc' => [3 => 1, 9 => 1, 15 => 1],
            // A semicolon in a short echo tag, and one allowed in the tag that ends the file.
            'EmbeddedPhpUnitTest.10.inc' => [3 => 1],
            // A tag that only echoes, and ends the file, so it keeps its semicolon.
            'EmbeddedPhpUnitTest.11.inc' => [3 => 1],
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
