<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.LineEndings sniff.
 */
class LineEndingsUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A CRLF after an LF first line: after code, at the end of a comment and of two docblock lines, in a single-
        // and a double-quoted string, before a heredoc's and a nowdoc's closing marker, and in markup outside the PHP
        // tags. Then a CR in the middle of a heredoc, a nowdoc, and a single-quoted string, alone in a string, after
        // a backslash, in an interpolated expression and a string inside one, alone in code, and alone in an indented
        // heredoc.
        if ($testFile === 'LineEndingsUnitTest.2.inc') {
            return array_fill_keys([4, 5, 6, 7, 10, 12, 15, 18, 21, 29, 33, 36, 38, 39, 43, 45, 48, 49, 53], 1);
        }

        // Every line ends in CRLF, or in CR, so the parent reports the file once, on line 1.
        if ($testFile === 'LineEndingsUnitTest.3.inc' || $testFile === 'LineEndingsUnitTest.4.inc') {
            return [1 => 1];
        }

        // A CRLF first line, then a mix. PHP_CodeSniffer counts lines by the first line's ending, so the last line,
        // after a line that ends in LF, is line 5.
        if ($testFile === 'LineEndingsUnitTest.5.inc') {
            return array_fill_keys([1, 2, 3, 4, 5], 1);
        }

        // A CR first line, then LF, with a CR in a string, which is still one string.
        if ($testFile === 'LineEndingsUnitTest.6.inc') {
            return [1 => 1, 2 => 1];
        }

        // Every line ends in LF.
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        // PHP_CodeSniffer's own warning that the file has mixed line endings, which the Jumbo ruleset turns off.
        $mixed = ['LineEndingsUnitTest.2.inc', 'LineEndingsUnitTest.5.inc', 'LineEndingsUnitTest.6.inc'];

        return in_array($testFile, $mixed, true) ? [1 => 1] : [];
    }
}
