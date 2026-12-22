<?php

declare(strict_types=1);

namespace Jumbo\Tests\Formatting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Formatting.ExpressionFormat sniff.
 */
class ExpressionFormatUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the file being tested.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'ExpressionFormatUnitTest.10.inc') {
            // A long `?? throw`, and a call split around an empty closure. Then a condition too long for its line,
            // and one split at `&&` with an operand too long, each split with its lines level.
            return [23 => 1, 24 => 1, 31 => 1, 36 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.9.inc') {
            // Split arrow function signatures, at a line length of 40: `=> body` on the next line when it fits after
            // the signature, after it when it doesn't, too long for its own line, and nested. Then a closure with a
            // split signature in a call, and one with no parameters in an assignment. Then a named argument's closure
            // that starts on the call's line, without an attribute and with one. Then arrow functions whose bodies end
            // in a bracket.
            return [24 => 1, 29 => 1, 33 => 1, 39 => 1, 44 => 1, 51 => 1, 86 => 1, 89 => 1, 97 => 1, 99 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.8.inc') {
            // With the indent set to 2: an assignment too long for 40 characters, split with its value indented 2.
            return [8 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.5.inc') {
            // Calls and arrays too long, at a line length of 40: chopped down, hugged, outermost first, and an argument
            // on its own line.
            return [12 => 1, 13 => 1, 16 => 1, 20 => 1, 21 => 1, 24 => 1, 25 => 1, 28 => 1, 30 => 1]
                // In strict: a split call that fits, chopped when it should be, and a split call in an expression that
                // fits.
                + [35 => 1, 39 => 1, 49 => 1]
                // Hugging: closures, which never are, a call, a named argument, an expression that fits on its own
                // line, and one that doesn't, a ternary, a chain, an arrow function, an anonymous class, and a string.
                + [56 => 1, 65 => 1, 72 => 1, 73 => 1, 74 => 1, 75 => 1, 76 => 1, 77 => 1, 78 => 1, 79 => 1, 83 => 2]
                // Pairs: a value with operators on its own line, a split key, no room after `key =>`, and an array.
                + [88 => 1, 89 => 1, 90 => 1, 92 => 1]
                // Arms with several conditions: a value on its own line, conditions too long, and conditions that fit.
                + [98 => 1, 99 => 1, 100 => 1]
                // Ternaries: too long, with a call, short, in a group, as a pair's value, and one that fits.
                + [105 => 1, 106 => 1, 107 => 1, 108 => 1, 109 => 1, 112 => 1]
                // Arrow functions and a yield pair, empty brackets, and a destructuring list.
                + [119 => 1, 121 => 1, 122 => 1, 123 => 1, 124 => 1, 126 => 1]
                // Nested arrow functions.
                + [136 => 1, 137 => 1, 138 => 1, 139 => 1]
                // Assignments.
                + [143 => 1, 144 => 1, 145 => 1, 147 => 1, 150 => 1, 153 => 1]
                // Chains.
                + [156 => 1, 157 => 1, 158 => 1, 159 => 1, 160 => 1, 161 => 1]
                // A line break before a call's bracket, and echo lists.
                + [166 => 1, 168 => 1, 170 => 1, 172 => 1]
                // A partial function application's placeholder: a call too long, and a split call that fits.
                + [175 => 1, 176 => 1]
                // A pair split after its `=>`: in an array, a yield and a match arm.
                + [181 => 1, 187 => 1, 191 => 1]
                // Destructuring lists: too long, split with the `=` on the next line, with a value that fits after the
                // closing bracket and one that doesn't, and one that fits on its line.
                + [207 => 1, 208 => 1, 215 => 1, 216 => 1, 217 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.6.inc') {
            // Strings written over lines, heredocs and nowdocs, at a line length of 40, then strings split instead.
            return [8 => 1, 10 => 1, 16 => 1, 17 => 1, 18 => 1, 19 => 1, 22 => 1, 24 => 1, 26 => 1, 30 => 1, 31 => 1]
                // A string with a carriage return is left as it is, and PHP_CodeSniffer warns that the file has mixed
                // line endings.
                + [1 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.7.inc') {
            // A file with CRLF line breaks: a string split, not written as a heredoc.
            return [11 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.4.inc') {
            // Not strict: only the expression written on one line that's too long.
            return [10 => 1];
        }

        if ($testFile === 'ExpressionFormatUnitTest.2.inc') {
            // String expressions, from line 20 to line 46, then too long from line 49, in an attribute on line 70, and
            // escapes before digits and variables before text that looks like part of them.
            $lines = [...range(20, 46), 49, 50, 51, 52, 56, 57, 58, 59, 63, 66, 70, 84, 85, 87, 88, 89, 90];

            return array_fill_keys($lines, 1);
        }

        if ($testFile === 'ExpressionFormatUnitTest.3.inc') {
            // An array split over lines is one expression, reported at its start. A value that fits on a line of its
            // own: a string, one that becomes one string (and its string), and a match arm's. A key too long for its
            // line. An array of pairs that fits on one line, split before or after their `=>`.
            return [28 => 1, 30 => 1, 34 => 1, 39 => 1, 40 => 1, 44 => 1];
        }

        return [
            // Fits on one line, an arrow function too.
            43 => 1,
            45 => 1,
            47 => 1,
            49 => 1,
            53 => 1,
            // Split at a tighter operator, or not split at all.
            60 => 1,
            67 => 1,
            68 => 1,
            // A line broken before an operand that fits on it.
            70 => 1,
            // An operand split while the level around it isn't.
            73 => 1,
            75 => 1,
        ];
    }
}
