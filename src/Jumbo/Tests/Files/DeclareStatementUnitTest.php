<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.DeclareStatement sniff.
 */
class DeclareStatementUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile !== 'DeclareStatementUnitTest.inc') {
            return match ($testFile) {
                // A strict_types declaration after the file's first, with the same value: twice in one statement, with
                // another directive after it and before it, where the space after the comma and STRICT_TYPES are
                // reported too, as a statement, with a comment after it, and between two blank lines.
                'DeclareStatementUnitTest.3.inc' => [3 => 1, 4 => 1, 5 => 3, 6 => 1, 7 => 1, 9 => 1],
                // The same, in later PHP blocks of a file with markup: all a block holds, after a comment, and with
                // the rest of the header.
                'DeclareStatementUnitTest.4.inc' => [2 => 1, 3 => 1, 6 => 1],
                // A later declaration with a different value, 0 then 1: the fix also sets the first to 1.
                'DeclareStatementUnitTest.5.inc' => [4 => 1],
                // The same, 1 then 0, as a statement and with another directive.
                'DeclareStatementUnitTest.6.inc' => [4 => 1, 5 => 1],
                // A duplicate, then a conflicting declaration, each with a comment inside its parentheses, so neither
                // is fixed. The space before the second comment is reported too.
                'DeclareStatementUnitTest.7.inc' => [4 => 1, 5 => 2],
                // A closing tag on the line after the statement, in a file with markup.
                'DeclareStatementUnitTest.9.inc' => [1 => 1],
                // No declaration, and strict_types=0. RequireStrictTypesUnitTest tests more of these.
                'DeclareStatementUnitTest.1.inc' => [1 => 1],
                'DeclareStatementUnitTest.2.inc' => [3 => 1],
                // A declaration after the namespace (8), which PHP rejects, isn't one of the file's.
                default => [],
            };
        }

        return [
            // No strict_types declaration.
            1 => 1,
            // A space after the comma.
            11 => 1,
            // A space after declare.
            12 => 1,
            // Spaces everywhere inside the parentheses: around each directive, equals sign, value and comma.
            13 => 6,
            // Spaces around the equals sign, with an integer value and with a string value.
            14 => 2,
            15 => 2,
            // A block declare with several directives: two spaces before the brace, and the brace not aligned.
            21 => 1,
            23 => 1,
            // A space before the semicolon, with a string value.
            24 => 1,
            // No space before the brace, with one directive and with several, and the brace on the next line.
            27 => 1,
            30 => 1,
            34 => 1,
            // A block declare on one line: code after the opening brace.
            39 => 1,
            // Directives not in lowercase.
            56 => 2,
            // A block declare's body with no braces.
            59 => 1,
            60 => 1,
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
