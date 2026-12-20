<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.SwitchDeclaration sniff.
 */
class SwitchDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'SwitchDeclarationUnitTest.2.inc') {
            return [
                // A blank line after a label: one, two, before a comment, before another label, and on a default.
                8 => 1,
                13 => 1,
                18 => 1,
                23 => 1,
                36 => 1,
                39 => 1,
                // Code on the label's line.
                47 => 1,
                // Code after a comment on the label's line.
                58 => 1,
                // A blank line after a comment on the label's line.
                60 => 1,
            ];
        }

        if ($testFile === 'SwitchDeclarationUnitTest.4.inc') {
            return [
                // A case body wrapped in braces, before a default.
                5 => 1,
                // Both bodies wrapped in braces.
                15 => 1,
                19 => 1,
                // The last case of a switch after them has no terminating statement.
                27 => 1,
                // A block followed by a comment, then the next label, wraps the body. A block followed by a break, or
                // by more statements, doesn't, so lines 33 and 38 aren't reported.
                50 => 1,
                // A block that's part of a body doesn't stop the other checks: two spaces after case, a space before
                // the colon and a fall-through, a break after a block not indented as the body, and a last case with
                // no terminating statement.
                67 => 3,
                73 => 1,
                74 => 1,
            ];
        }

        if ($testFile === 'SwitchDeclarationUnitTest.3.inc') {
            return [
                // A blank line after a label: one, two, before a comment, and before another label.
                8 => 1,
                12 => 1,
                17 => 1,
                22 => 1,
                // Before a break, on a default.
                33 => 1,
            ];
        }

        return [
            // The first condition is on the ( line.
            42 => 1,
            // A final default with no break.
            64 => 1,
            // A final case with no break.
            69 => 1,
            // A final case whose if has no else.
            74 => 1,
            // The } follows code on its line: not fixable.
            81 => 1,
            // The ) isn't on a line of its own, and the first condition is on the ( line.
            85 => 1,
            86 => 1,
            // Whitespace before the ), and the first condition is on the ( line.
            89 => 1,
            90 => 1,
            // No parentheses.
            93 => 1,
            // No parentheses, and a trailing comment: not fixable.
            97 => 1,
            // A comment before the ): not fixable. The first condition is on the ( line: fixable.
            101 => 1,
            102 => 1,
            // A default that falls through with no comment, alone, after an if with no else, and nested.
            157 => 1,
            168 => 1,
            180 => 1,
            // A split condition: the first condition on the ( line, then lines not indented.
            224 => 1,
            228 => 1,
            232 => 1,
            237 => 1,
            238 => 1,
            246 => 1,
            247 => 1,
            // The closing parenthesis of a split condition, indented too far. Too little, on line 263, is left to
            // Jumbo.WhiteSpace.ScopeIndent.
            258 => 1,
            // A condition on one line that fits on the case line: a line break after case, before the colon, and
            // both. It's joined, not wrapped in parentheses.
            270 => 1,
            273 => 1,
            276 => 2,
            // The same, too long for the case line: wrapped in parentheses.
            280 => 2,
            // A comment between case and its condition, on one line and on two: not fixable.
            287 => 1,
            290 => 1,
            // A fall-through after a throw and an exit in an expression, and a last case ending in one.
            298 => 1,
            300 => 1,
            305 => 1,
            // A match as a condition, with no parentheses, and a fall-through.
            311 => 2,
            // A nested switch's own break, in a fall-through and in the last case, then one that leaves only the inner
            // of two nested switches.
            331 => 1,
            340 => 1,
            376 => 1,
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
