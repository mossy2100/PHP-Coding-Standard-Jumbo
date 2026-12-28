<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.DocBlock sniff.
 */
class DocBlockUnitTest extends AbstractSniffTestCase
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
            // Layout: a declaration's docblock on one line, a star in a one-line docblock, one tag on several lines,
            // text before and code after the closer, a blank line at the start, star spacing, a docblock with no tag
            // in a body, comments before declarations, and two docblocks, merged or not.
            'DocBlockUnitTest.1.inc' => [
                76 => 1,
                79 => 1,
                82 => 1,
                88 => 1,
                93 => 1,
                97 => 1,
                102 => 1,
                104 => 1,
                106 => 1,
                112 => 1,
                116 => 1,
                121 => 1,
                129 => 1,
                140 => 1,
            ],
            // Text: no summary, an inline {@inheritDoc} alone, a full stop inside a summary, a list in a summary, the
            // blank lines before the tags, a property's docblock starting with @var, and a summary in lower case, with
            // no full stop, and with an inline tag.
            'DocBlockUnitTest.2.inc' => [
                20 => 1,
                25 => 1,
                30 => 1,
                38 => 1,
                47 => 1,
                55 => 1,
                59 => 1,
                64 => 1,
                69 => 1,
                75 => 1,
                80 => 1,
                85 => 1,
                90 => 1,
                // A type with a space in it, after a colon and around a |, and a summary in lower-case Cyrillic.
                103 => 1,
                108 => 1,
                141 => 1,
            ],
            // Code: <code> tags, @code and @endcode, an untagged fence, @example tags followed by code, one with a
            // blank line in its indented code, one whose code isn't indented, and one in the description. Then two
            // docblocks, the first with a line in a fence that looks like a tag, and two blank lines between tags.
            'DocBlockUnitTest.3.inc' => [
                22 => 1,
                31 => 1,
                40 => 1,
                49 => 1,
                62 => 1,
                75 => 1,
                85 => 1,
                123 => 1,
                134 => 1,
            ],
            // Refill, before a lower-case letter and a capital, and a docblock with no tag in a body, left to
            // TextOnlyInBody however long it is. Then one with a brace in its summary, and ones where a dash, a number,
            // or a tag name would start a line.
            'DocBlockUnitTest.4.inc' => [45 => 1, 62 => 1, 67 => 1, 85 => 1, 105 => 1, 121 => 1],
            // Comments that contain the end of a docblock, one before a promoted property, stars in one-line docblocks,
            // and block comments over several lines.
            'DocBlockUnitTest.5.inc' => [5 => 1, 8 => 1, 63 => 1, 83 => 1, 86 => 2, 92 => 1, 100 => 1, 105 => 1],
            // Markers with too many stars, text on the opener's line, and on the next with no star, and stars out of
            // line: a trait's docblock, a property's, a constant's with no space after the star, and an array item's.
            // Then a line with no space after its star, and its summary.
            'DocBlockUnitTest.6.inc' => [
                38 => 1,
                40 => 1,
                41 => 1,
                44 => 2,
                50 => 1,
                55 => 1,
                56 => 1,
                60 => 1,
                61 => 1,
                67 => 2,
                68 => 1,
                73 => 1,
                76 => 1,
                81 => 1,
                85 => 1,
            ],
            default => [],
        };
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        return match ($testFile) {
            // A one-line docblock too long for its line, and tags' descriptions wrapped, with a backtick span kept
            // whole, and the line after a wrap refilled.
            'DocBlockUnitTest.4.inc' => [41 => 1, 55 => 1, 56 => 1, 57 => 1, 124 => 1],
            default => [],
        };
    }
}
