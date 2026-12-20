<?php

declare(strict_types=1);

namespace Jumbo\Tests\WhiteSpace;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.WhiteSpace.ConsistentIndent sniff.
 */
class ConsistentIndentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'ConsistentIndentUnitTest.8.inc') {
            // With the indent set to 2: a statement indented 6.
            return [8 => 1];
        }

        if ($testFile === 'ConsistentIndentUnitTest.3.inc') {
            return [
                // A closure: assigned, a call's only argument, in a split call, and in an array.
                5 => 1,
                9 => 1,
                15 => 1,
                31 => 1,
                // An anonymous class's method. Its typed property, on line 26, is Jumbo.WhiteSpace.ScopeIndent's.
                23 => 1,
                // A switch case's body. Its default label, on line 43, is Jumbo.WhiteSpace.ScopeIndent's.
                37 => 1,
                // A closure in a match arm, in an if in a closure, and in a switch in a closure.
                50 => 1,
                57 => 1,
                62 => 1,
                // A closure returned by an arrow function.
                68 => 1,
            ];
        }

        if ($testFile === 'ConsistentIndentUnitTest.4.inc') {
            return [
                // Dead code after a break and a return, over and under-indented.
                24 => 1,
                28 => 1,
            ];
        }

        if ($testFile === 'ConsistentIndentUnitTest.5.inc') {
            return [
                // Statements indented 1, 2 and 3 spaces too far, and 2 too far in an if body.
                7 => 1,
                8 => 1,
                9 => 1,
                12 => 1,
                // With checkComments on: comments indented too far, one of them, over two lines, not fixable, a
                // docblock on one line, a comment in a closure, and a docblock over several lines.
                30 => 1,
                31 => 1,
                32 => 1,
                34 => 1,
                38 => 1,
                48 => 1,
                // At the top level: a comment, and a docblock before a class.
                59 => 1,
                60 => 1,
            ];
        }

        if ($testFile === 'ConsistentIndentUnitTest.6.inc') {
            // Dead code after a case that returns a closure, level with the return.
            return [];
        }

        if ($testFile === 'ConsistentIndentUnitTest.7.inc') {
            // The first statement in the file, indented by one space.
            return [5 => 1];
        }

        if ($testFile === 'ConsistentIndentUnitTest.2.inc') {
            return [
                // After a PHP opening tag at the start of its line, in a file with markup.
                29 => 1,
            ];
        }

        return [
            // A statement indented further than the function body.
            27 => 1,
            // A statement indented further than an if body.
            30 => 1,
            // A statement indented further than a property hook's body.
            39 => 1,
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
