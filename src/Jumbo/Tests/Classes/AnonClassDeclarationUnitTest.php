<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.AnonClassDeclaration sniff.
 */
class AnonClassDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'AnonClassDeclarationUnitTest.2.inc') {
            // A header that fits on one line, and one whose { just fits on the line too. The header before that is one
            // character too long.
            return [15 => 1, 29 => 1];
        }

        if ($testFile === 'AnonClassDeclarationUnitTest.3.inc') {
            // A comment after the brace (not fixable).
            return [15 => 1];
        }

        return [
            // No space, and two spaces, before the brace.
            28 => 1,
            31 => 1,
            // Code, and a comment (not fixable), after the brace.
            36 => 1,
            39 => 1,
            // No space between the arguments and extends or implements.
            48 => 1,
            51 => 1,
            // The space before extends and implements: two spaces before each, a line break, none beside a comment, and
            // a line break after a comment (not fixable).
            57 => 2,
            61 => 1,
            64 => 1,
            68 => 1,
            // A brace on its own line with the wrong indent.
            74 => 1,
            81 => 1,
            // A brace on the line after split arguments, and with a comment before it (not fixable).
            98 => 1,
            105 => 1,
            // The closing brace on the last member's line.
            131 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'AnonClassDeclarationUnitTest.3.inc') {
            // Headers too long for 40 characters: two anonymous classes and the one in the second's arguments, and one
            // with a comment on its line (not fixable).
            return [6 => 1, 10 => 2, 15 => 1];
        }

        return [];
    }
}
