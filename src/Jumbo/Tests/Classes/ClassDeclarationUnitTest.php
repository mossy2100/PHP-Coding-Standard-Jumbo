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

        if ($testFile === 'ClassDeclarationUnitTest.4.inc') {
            // Every class, interface, enum or anonymous class header that fits on one line, then one whose {} or {
            // just fits on the line too. The header before each of those is one character too long.
            return [23 => 1, 29 => 1, 35 => 1, 41 => 1, 54 => 1, 67 => 1];
        }

        if ($testFile === 'ClassDeclarationUnitTest.5.inc') {
            // Two spaces before each interface, and a line break before extends in a header too long to join.
            return [16 => 2, 61 => 1];
        }

        return [
            // A non-empty class with its brace on the same line.
            17 => 1,
            // Two spaces after the class keyword.
            21 => 1,
            // A blank line after the opening brace of a class, and two after an enum's.
            30 => 1,
            36 => 1,
            // The space before extends and implements: two spaces before each, and none beside a comment. Then a line
            // break, in a header that fits, so it's joined, and a line break after a comment (not fixable).
            50 => 2,
            52 => 1,
            54 => 1,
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
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'ClassDeclarationUnitTest.2.inc') {
            // With the indent set to 2, a header too long for its line.
            return [10 => 1];
        }

        if ($testFile === 'ClassDeclarationUnitTest.5.inc') {
            // Headers too long for 40 characters: a class, an empty one, an interface, an enum, one interface, two
            // anonymous classes and the one in the second's arguments, and one with a comment (not fixable).
            return [22 => 1, 27 => 1, 29 => 1, 33 => 1, 38 => 1, 44 => 1, 48 => 2, 53 => 1];
        }

        return [];
    }
}
