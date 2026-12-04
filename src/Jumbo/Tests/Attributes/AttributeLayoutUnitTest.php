<?php

declare(strict_types=1);

namespace Jumbo\Tests\Attributes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Attributes.AttributeLayout sniff.
 */
class AttributeLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'AttributeLayoutUnitTest.4.inc') {
            // With the indent set to 2: an attribute block and a closure that continue a statement, indented 6.
            return [6 => 1, 7 => 1];
        }

        // Several attributes in a block split over lines.
        if ($testFile === 'AttributeLayoutUnitTest.2.inc') {
            return [
                // A block split over lines, one attribute per line.
                19 => 1,
                // A block split by an attribute's argument list.
                25 => 1,
                // A method's attributes, with arguments.
                32 => 1,
                // A comment between the attributes (not fixable).
                39 => 1,
            ];
        }

        // Two or more blocks before a closure go in parentheses, with parenthesiseClosure on.
        if ($testFile === 'AttributeLayoutUnitTest.3.inc') {
            return self::getParenthesisedErrorList();
        }

        return [
            // Class.
            42 => 1,
            // Constant.
            44 => 1,
            // Property.
            46 => 1,
            // Method, after a second attribute, which is on the first one's line.
            48 => 2,
            // Parameter in a multi-line parameter list.
            53 => 1,
            // A comment between the attribute and its target (not fixable), which is reported too.
            58 => 2,
            // Function.
            63 => 1,
            // Anonymous class: an attribute on the line with new.
            80 => 1,
            // Anonymous class: the attribute and class not indented.
            82 => 1,
            // Anonymous class: class on the attribute's line.
            86 => 1,
            // Anonymous class: two attributes and class on the line with new.
            89 => 1,
            // Anonymous class: a comment (not fixable).
            91 => 1,
            // Anonymous class: a function call's argument.
            93 => 1,
            // A blank line after a docblock, and between two attribute blocks.
            122 => 1,
            129 => 1,
            // Two spaces, and no space, between an attribute and its parameter.
            134 => 2,
            // A closure argument: two spaces in a single-line list, inline in a split list, and mis-indented.
            149 => 1,
            151 => 1,
            155 => 1,
            // A blank line, and a comment, between the last attribute and its target.
            180 => 1,
            184 => 1,
            // A blank line after an attribute with a comment at the end of its line.
            199 => 1,
            // An enum case, as for a constant: one attribute, several in a block, and one not fixable.
            223 => 1,
            228 => 1,
            230 => 1,
            235 => 2,
            // A constant in an enum.
            237 => 1,
            // A comment on its own line before a parameter.
            241 => 1,
            245 => 1,
            // A hook with a body in braces, unlike a short hook.
            270 => 1,
            // Two spaces after a closure's attribute outside a call.
            161 => 1,
            171 => 1,
            // A hook's parameter: two spaces, and inline in a split list.
            293 => 1,
            309 => 1,
            // A method called get.
            316 => 1,
            // Two spaces before a short hook on the same line.
            322 => 1,
            327 => 1,
            331 => 1,
            // A comment between an attribute and a short hook on its line.
            344 => 1,
            // An enum case on its attribute's line, after two spaces, and after one.
            350 => 1,
            352 => 1,
            // Two spaces before a closure outside a call.
            358 => 1,
            363 => 1,
            // An enum case on its attribute's line, and two spaces after an attribute on a closure outside a call.
            369 => 1,
            372 => 1,
            // Two or more attribute blocks on an enum case, sharing its line, one block holding two attributes, and
            // one not fixable.
            378 => 2,
            381 => 1,
            383 => 1,
            385 => 3,
            // Two spaces between inline blocks in a single-line parameter list, and three in an argument list.
            402 => 1,
            404 => 1,
            // Code before the blocks.
            408 => 1,
            // A readonly anonymous class, with its attribute on the line of `new`, and on the line of `readonly`.
            417 => 1,
            421 => 1,
            // A hook with a body in braces: one attribute block on its line, and two, which share a line.
            432 => 1,
            445 => 2,
            // An attribute with no space before its target.
            457 => 1,
            459 => 1,
            // An attribute after other code on its line: on a method, a constant, a hook with a body, and an enum case.
            465 => 1,
            468 => 1,
            471 => 1,
            485 => 1,
            // An anonymous class's first attribute after a blank line, without and with a comment (not fixable).
            491 => 1,
            502 => 1,
            // A comment on its own line between two attribute blocks: on a class, a property and a parameter. Then
            // one before a parameter, which was already reported. A comment at the end of a block's line passes.
            510 => 1,
            515 => 1,
            529 => 1,
            534 => 1,
            // In a single-line parameter list, a comment between two blocks, and one before the parameter. A comment
            // before the blocks passes.
            546 => 1,
            548 => 1,
            // Two blocks with two spaces between them, where everything is on one line.
            597 => 1,
            // Two blocks on one line before a class, and before a short hook on the next line, then with a comment
            // between them (not fixable), and after the end of another statement.
            601 => 1,
            607 => 1,
            612 => 2,
            616 => 2,
            // Two blocks sharing a closure's line: a `function` closure, a wrapped arrow function, in an array, and
            // after `return`.
            621 => 2,
            624 => 2,
            627 => 2,
            634 => 2,
            // A continuation not indented once.
            640 => 1,
            641 => 1,
            643 => 1,
            644 => 1,
            647 => 1,
        ];
    }

    /**
     * Returns the lines where errors should occur in the fixture with parenthesiseClosure on.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function getParenthesisedErrorList(): array
    {
        return [
            // A `function` closure, inline, as a continuation, and in an array.
            35 => 1,
            38 => 1,
            44 => 1,
            // An arrow function too long for its line, and one in parentheses of its own.
            50 => 1,
            51 => 1,
            // A comment between the blocks (not fixable), which is reported too.
            54 => 2,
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
