<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.CompoundNamespaceLayout sniff.
 */
class CompoundNamespaceLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'CompoundNamespaceLayoutUnitTest.2.inc') {
            // With the indent set to 2: two names indented 6.
            return [6 => 1, 7 => 1];
        }

        return [
            // The first name on the opening brace's line.
            18 => 1,
            // Two names on one line.
            24 => 1,
            // The closing brace after the last name.
            31 => 1,
            // All three: the first name and a second on the brace's line, and the closing brace after the last.
            34 => 2,
            35 => 1,
            // A comment before the first name, which isn't fixed.
            38 => 1,
            // A space inside both braces of a compound namespace on one line, before the closing one, and after the
            // opening one.
            43 => 2,
            44 => 1,
            45 => 1,
            // A blank line after the opening brace, before the closing one, and between names.
            52 => 1,
            55 => 1,
            59 => 1,
            65 => 1,
            // Names indented too far, and not at all.
            72 => 1,
            73 => 1,
            // The opening brace on the next line, after a space, and after a comment, which isn't fixed.
            78 => 1,
            82 => 1,
            84 => 1,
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
