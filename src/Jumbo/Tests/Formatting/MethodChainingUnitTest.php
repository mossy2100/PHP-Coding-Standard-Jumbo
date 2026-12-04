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
            31 => 1,
            // The first method after a property access.
            35 => 1,
            // The first method after a nullsafe operator.
            38 => 1,
            // The first method on $this's line.
            43 => 1,
            // A chain inside a function call's argument.
            47 => 1,
            // An operator at the end of a line: the only one, the first, a later one, and one alone on its line.
            51 => 1,
            54 => 1,
            59 => 1,
            63 => 1,
            // An operator at the end of a line, before a comment.
            67 => 1,
            // A chain's first method, before brackets, in a statement split after it.
            88 => 1,
            // A chain's lines not indented, and indented too far.
            93 => 1,
            94 => 1,
            97 => 1,
            98 => 1,
            // A chain in a ternary's branch, and after a wrapped operator, level with the line it starts on.
            103 => 1,
            104 => 1,
            109 => 1,
            // A blank line before the first method.
            114 => 1,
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
