<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.DisallowInvisibleCharacters sniff.
 */
class DisallowInvisibleCharactersUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // With allowTabs, only the tabs in a string's value, not in a heredoc's indent or
        // markup.
        if ($testFile === 'DisallowInvisibleCharactersUnitTest.2.inc') {
            return [6 => 1, 10 => 1];
        }

        // A carriage return, which Jumbo.Files.LineEndings checks.
        if ($testFile === 'DisallowInvisibleCharactersUnitTest.3.inc') {
            return [];
        }

        // Names, a shell command, and a heredoc's marker, then a joiner in a name, and a no-break space beside one.
        if ($testFile === 'DisallowInvisibleCharactersUnitTest.4.inc') {
            return [4 => 1, 5 => 1, 6 => 1, 7 => 1, 11 => 1, 23 => 1, 24 => 1, 25 => 1];
        }

        // Tabs with an indent of 2, so a tab stop every 2 columns.
        if ($testFile === 'DisallowInvisibleCharactersUnitTest.5.inc') {
            return [6 => 1, 9 => 1, 10 => 1];
        }

        // Strings, code, comments, a nowdoc, a heredoc, a name and inline HTML: one character each. Then strings that
        // become double-quoted, a nowdoc that becomes a heredoc, a heredoc indented with tabs, and interpolated
        // expressions.
        return array_fill_keys(
            [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 19, 22, 24, 25, 27, 29, 32, 36, 42, 43, 44, 46],
            1,
        ) + [37 => 2, 38 => 3, 39 => 2];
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
        return $testFile === 'DisallowInvisibleCharactersUnitTest.3.inc' ? [1 => 1] : [];
    }
}
