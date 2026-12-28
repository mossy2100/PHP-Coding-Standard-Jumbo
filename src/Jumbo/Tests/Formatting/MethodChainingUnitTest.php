<?php

declare(strict_types=1);

namespace Jumbo\Tests\Formatting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Formatting.MethodChaining sniff.
 */
class MethodChainingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'MethodChainingUnitTest.2.inc') {
            // With the indent set to 2: two object operators indented 6.
            return [6 => 1, 7 => 1];
        }

        return [
            // The first method on the object's line.
            41 => 1,
            // The first method after a property access.
            45 => 1,
            // The first method after a nullsafe operator.
            48 => 1,
            // The first method on $this's line.
            53 => 1,
            // A chain inside a function call's argument.
            57 => 1,
            // An operator at the end of a line: the only one, the first, a later one, and one alone on its line.
            61 => 1,
            64 => 1,
            69 => 1,
            73 => 1,
            // An operator at the end of a line, before a comment.
            77 => 1,
            // A chain's first method, before brackets, in a statement split after it.
            99 => 1,
            // A chain's lines not indented, and indented too far.
            104 => 1,
            105 => 1,
            108 => 1,
            109 => 1,
            // A chain in a ternary's branch, and after a wrapped operator, level with the line it starts on.
            114 => 1,
            115 => 1,
            120 => 1,
            // A blank line before the first method.
            125 => 1,
            // The first property access on the object's line.
            130 => 1,
            133 => 1,
            // A `::` that isn't indented once.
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
