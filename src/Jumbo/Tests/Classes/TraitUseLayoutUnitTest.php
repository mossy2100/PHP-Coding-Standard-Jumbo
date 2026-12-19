<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.TraitUseLayout sniff.
 */
class TraitUseLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'TraitUseLayoutUnitTest.2.inc') {
            // With the indent set to 2: a conflict resolution statement on the opening brace's line. The use statement
            // has two traits too.
            return [7 => 2];
        }

        return [
            // Two spaces, and a line break, after the visibility.
            14 => 1,
            16 => 1,
            // After final.
            19 => 1,
            // A comment in the way (not fixable).
            22 => 1,
            // A statement on the opening brace's line, the closing brace on its line, and two traits in the use
            // statement (not fixable with a conflict block).
            34 => 3,
            // Two traits in the use statement, and blank lines in its conflict block.
            40 => 1,
            41 => 1,
            43 => 1,
            45 => 1,
            52 => 1,
            // No blank line after the last trait use, with a comment at the end of its line, before a comment of its
            // own, and before a statement on the same line. A comment at the end of the line, with the class's closing
            // brace next, passes.
            80 => 1,
            86 => 1,
            92 => 1,
            98 => 1,
            // A blank line between two trait uses, after a statement, after a conflict block, and before a comment.
            105 => 1,
            109 => 1,
            111 => 1,
            // Several traits in one statement. One with a comment before a trait on its line isn't fixable.
            138 => 1,
            139 => 1,
            141 => 1,
            145 => 1,
            // The first trait use after a property, and a later one apart from it (not fixable).
            167 => 1,
            171 => 1,
            // A blank line after a comment before the first trait use.
            185 => 1,
            // A conflict block's opening brace on the next line, with no space, with two, and after a comment (not
            // fixable).
            192 => 1,
            195 => 1,
            198 => 1,
            202 => 1,
            // The spaces around as and insteadof. A line break beside a comment isn't fixable.
            214 => 2,
            216 => 2,
            218 => 2,
            221 => 1,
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
