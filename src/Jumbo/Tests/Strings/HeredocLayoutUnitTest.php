<?php

declare(strict_types=1);

namespace Jumbo\Tests\Strings;

use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Strings.HeredocLayout sniff.
 */
class HeredocLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Set a tab width, as PHP_CodeSniffer then replaces each tab in a token's content with spaces.
     *
     * @param string $testFile The name of the test input file.
     * @param Config $config The config data for the run.
     */
    public function setCliValues(string $testFile, Config $config): void
    {
        if ($testFile === 'HeredocLayoutUnitTest.3.inc') {
            $config->tabWidth = 4;
        }
    }

    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'HeredocLayoutUnitTest.2.inc') {
            // With the indent set to 2: a heredoc's closing marker indented 4 past its line.
            return [9 => 1];
        }

        if ($testFile === 'HeredocLayoutUnitTest.3.inc') {
            // With tabs in the text, with no indent, then indented with tabs, then with lines of only white space.
            return [7 => 1, 12 => 1, 18 => 1, 25 => 1];
        }

        return [
            // Not indented, as in PER's counterexample.
            36 => 1,
            // Indented too far.
            40 => 1,
            // Not indented enough, with interpolation.
            44 => 1,
            // Not on the line of its context: after =, with = on the next line, after yield and return.
            92 => 1,
            97 => 1,
            102 => 1,
            107 => 1,
            // In an array: after =>, and with => on the next line.
            114 => 1,
            118 => 1,
            // After a match arm's =>, and an arrow function's =>.
            125 => 1,
            132 => 1,
            // A comment in the way (not fixable).
            138 => 1,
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
