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
            // With the indent set to 2: a closure put in parentheses, and one in them already, indented 4.
            return [5 => 1, 7 => 1];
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

        // A closure's or an arrow function's attributes.
        if ($testFile === 'AttributeLayoutUnitTest.3.inc') {
            return self::getClosureErrorList();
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
            // A blank line, and a comment, between the last attribute and its target.
            140 => 1,
            144 => 1,
            // A blank line after an attribute with a comment at the end of its line.
            159 => 1,
            // An enum case, as for a constant: one attribute, several in a block, and one not fixable.
            168 => 1,
            173 => 1,
            175 => 1,
            180 => 2,
            // A constant in an enum.
            182 => 1,
            // A comment on its own line before a parameter.
            186 => 1,
            190 => 1,
            // A hook with a body in braces, unlike a short hook.
            215 => 1,
            // A hook's parameter: two spaces, and inline in a split list.
            238 => 1,
            254 => 1,
            // A method called get.
            261 => 1,
            // Two spaces before a short hook on the same line.
            267 => 1,
            272 => 1,
            276 => 1,
            // A comment between an attribute and a short hook on its line.
            289 => 1,
            // An enum case on its attribute's line, after two spaces, and after one.
            295 => 1,
            297 => 1,
            // An enum case on its attribute's line.
            305 => 1,
            // Two or more attribute blocks on an enum case, sharing its line, one block holding two attributes, and
            // one not fixable.
            312 => 2,
            315 => 1,
            317 => 1,
            319 => 3,
            // Two spaces between inline blocks in a single-line parameter list.
            334 => 1,
            // A readonly anonymous class, with its attribute on the line of `new`, and on the line of `readonly`.
            343 => 1,
            347 => 1,
            // A hook with a body in braces: one attribute block on its line, and two, which share a line.
            358 => 1,
            371 => 2,
            // An attribute with no space before its target.
            383 => 1,
            385 => 1,
            // An attribute after other code on its line: on a method, a constant, a hook with a body, and an enum case.
            391 => 1,
            394 => 1,
            397 => 1,
            411 => 1,
            // An anonymous class's first attribute after a blank line, without and with a comment (not fixable).
            417 => 1,
            428 => 1,
            // A comment on its own line between two attribute blocks: on a class, a property and a parameter. Then
            // one before a parameter, which was already reported. A comment at the end of a block's line passes.
            436 => 1,
            441 => 1,
            455 => 1,
            460 => 1,
            // In a single-line parameter list, a comment between two blocks, and one before the parameter. A comment
            // before the blocks passes.
            472 => 1,
            474 => 1,
            // Two blocks on one line before a class, and before a short hook on the next line, then with a comment
            // between them (not fixable), and after the end of another statement.
            486 => 1,
            492 => 1,
            497 => 2,
            501 => 2,
            // A comment after a block's #[, before its ], and both.
            507 => 1,
            510 => 1,
            513 => 2,
            // A blank line after a comment, between two blocks, and between a docblock and the attributes.
            524 => 1,
            533 => 1,
            // A global constant on its attribute's line.
            541 => 1,
        ];
    }

    /**
     * Returns the lines where errors should occur in the fixture of closures and arrow functions.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function getClosureErrorList(): array
    {
        return [
            // After a list's opener or comma: an argument, in a `function` closure, two blocks, an array's element,
            // and a nested call's argument.
            106 => 1,
            107 => 1,
            110 => 1,
            111 => 1,
            112 => 1,
            // A named argument, in a single-line list and a split one.
            117 => 1,
            119 => 1,
            122 => 1,
            // An assignment: one block, two, and blocks already on lines of their own.
            126 => 1,
            127 => 1,
            130 => 1,
            // A pair's value, an operator, an arrow function's body, and `return`.
            138 => 1,
            140 => 1,
            141 => 1,
            145 => 1,
            // A parameter's default value, a constant and a property.
            150 => 1,
            158 => 1,
            162 => 1,
            // The closure's own parentheses.
            168 => 1,
            172 => 1,
            // A comment between the attribute and the closure (not fixable), which is reported too.
            175 => 2,
            // Two blocks on one line, the closure on the block's line, and both.
            181 => 1,
            186 => 1,
            190 => 2,
            // A block, and the closure, not indented the same as the first block.
            198 => 1,
            199 => 1,
            // The closure's own parentheses, indented too far and not at all.
            207 => 1,
            213 => 1,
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
