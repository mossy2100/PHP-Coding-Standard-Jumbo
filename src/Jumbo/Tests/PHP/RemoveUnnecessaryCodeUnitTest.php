<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.RemoveUnnecessaryCode sniff.
 */
class RemoveUnnecessaryCodeUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the file being tested.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // The rest of the file isn't read right until the b prefix is fixed.
        if ($testFile === 'RemoveUnnecessaryCodeUnitTest.2.inc') {
            return [3 => 1];
        }

        if ($testFile === 'RemoveUnnecessaryCodeUnitTest.3.inc') {
            return self::getParenthesesErrorList();
        }

        return [
            // Nullsafe $this.
            6 => 1,
            7 => 1,
            // Binary strings.
            11 => 1,
            12 => 1,
            13 => 1,
            16 => 1,
            // Braces: on their own lines, inside a case body, and on one line.
            39 => 1,
            43 => 1,
            48 => 1,
            // Return: at the end, in a closure with a comment, and with a comment inside.
            69 => 1,
            73 => 1,
            77 => 1,
            // Masked catches: after Throwable, imported or not, the same class, a union's type, a subclass alone and
            // in a union, and one type of a union.
            90 => 1,
            98 => 1,
            106 => 1,
            114 => 1,
            122 => 1,
            124 => 1,
            132 => 1,
            // String conversions: in echo, two in one echo, in print, with a comment after the cast, and in <?=.
            149 => 1,
            150 => 2,
            151 => 1,
            152 => 1,
            159 => 1,
        ];
    }

    /**
     * Returns the lines where unnecessary parentheses should be reported.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function getParenthesesErrorList(): array
    {
        return [
            // After an assignment operator.
            89 => 1,
            90 => 1,
            91 => 1,
            92 => 1,
            93 => 1,
            94 => 1,
            // After =>: in an array, a match arm with and without a comma, an arrow function, and a yield.
            97 => 1,
            99 => 1,
            100 => 1,
            102 => 1,
            106 => 1,
            // After a keyword, with two values in one echo.
            112 => 1,
            113 => 1,
            114 => 2,
            115 => 1,
            116 => 1,
            117 => 1,
            118 => 1,
            119 => 1,
            120 => 1,
            121 => 1,
            125 => 1,
            126 => 1,
            // A list item, a named argument, an index, and nested parentheses.
            130 => 2,
            131 => 1,
            132 => 2,
            133 => 1,
            134 => 1,
            // A control structure's condition, a for header's three parts, and a case condition on one line.
            137 => 1,
            140 => 3,
            144 => 1,
            // Split over lines.
            149 => 1,
            153 => 1,
            // Array keys, a match arm's conditions, a foreach subject, and a yield's key.
            160 => 2,
            161 => 1,
            163 => 1,
            164 => 2,
            167 => 1,
            173 => 1,
            // With a comment just inside, and in <?=.
            177 => 1,
            180 => 1,
            183 => 1,
            185 => 1,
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
