<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.ClassDeclaration sniff.
 */
class ClassDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'ClassDeclarationUnitTest.2.inc') {
            // With the indent set to 2: a split implements list's first name on the implements line.
            return [5 => 1];
        }

        if ($testFile === 'ClassDeclarationUnitTest.3.inc') {
            // A comment and a line break before extends, on the file's last line (not fixable).
            return [5 => 1];
        }

        return [
            // A non-empty class with its brace on the same line.
            17 => 1,
            // Two spaces after the class keyword.
            21 => 1,
            // A blank line after the opening brace of a class, and two after an enum's.
            30 => 1,
            36 => 1,
            // The space before extends and implements: two spaces before each, none beside a comment, a line break, and
            // a line break after a comment (not fixable).
            50 => 2,
            52 => 1,
            55 => 1,
            58 => 1,
            // Two interfaces that share a line with the one before, the second with a comment.
            74 => 2,
            // Code after the opening brace, and a comment (not fixable).
            82 => 1,
            86 => 1,
            // A space before an enum's colon, and a comment (not fixable).
            92 => 1,
            94 => 1,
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
