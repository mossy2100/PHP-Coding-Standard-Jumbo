<?php

declare(strict_types=1);

namespace Jumbo\Tests\WhiteSpace;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.WhiteSpace.ScopeIndent sniff.
 *
 * Focuses on PHP 8.4 property hook indentation, which is the reason this sniff was forked from
 * Generic.WhiteSpace.ScopeIndent.
 */
class ScopeIndentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A braced case body before another label, which only has to finish.
        if ($testFile === 'ScopeIndentUnitTest.3.inc') {
            return [];
        }

        // Code level with an opening tag indented by one space: after the file's first tag, and after a later one.
        if ($testFile === 'ScopeIndentUnitTest.4.inc') {
            return [3 => 1, 7 => 1];
        }

        // Opening tags in markup, which aren't checked or moved: only the code after one, and an `if` on its own line.
        if ($testFile === 'ScopeIndentUnitTest.6.inc') {
            return [
                // A comment between an array's elements: too little, too far, and less than the function's body.
                10 => 1,
                12 => 1,
                14 => 1,
                // In a nested array: too little, too far, and after a key.
                18 => 1,
                20 => 1,
                23 => 1,
                // A block comment, one in array(), and the only line of an array.
                31 => 1,
                39 => 1,
                42 => 1,
            ];
        }

        if ($testFile === 'ScopeIndentUnitTest.5.inc') {
            return [19 => 1, 23 => 1];
        }

        if ($testFile === 'ScopeIndentUnitTest.2.inc') {
            return [
                // A body indented too far, and too little, past an indented PHP opening tag.
                33 => 1,
                38 => 1,
                // A match arm indented too far past an indented PHP opening tag.
                43 => 1,
                // A block two levels past its tags.
                78 => 1,
                79 => 1,
                80 => 1,
            ];
        }

        return [
            // Hook body under-indented.
            89 => 1,
            // Code after hooks over-indented.
            94 => 1,
            // An anonymous class with attributes, not indented from new: the class, its body and its closing brace.
            129 => 1,
            130 => 1,
            131 => 1,
            // A match arm indented too far: first, later, nested, in a function.
            244 => 1,
            250 => 1,
            255 => 1,
            264 => 1,
            // A body's first line indented too far.
            327 => 1,
            332 => 1,
            338 => 1,
            342 => 1,
            346 => 1,
            351 => 1,
            357 => 1,
            362 => 1,
            369 => 1,
            374 => 1,
            // A hook's closing brace, and a hook list's, indented too far.
            384 => 1,
            385 => 1,
            // A braced case after a fall-through, indented too far: its label, its body and its closing brace.
            409 => 1,
            410 => 1,
            412 => 1,
            // A match arm in a call indented too little, after the first.
            461 => 1,
            // A match arm indented twice after a split subject.
            487 => 1,
            // A case body indented once past the colon's line, after a condition split with no parentheses.
            499 => 1,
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
