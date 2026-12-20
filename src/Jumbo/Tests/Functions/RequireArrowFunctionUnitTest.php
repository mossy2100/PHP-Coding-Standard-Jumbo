<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.RequireArrowFunction sniff.
 */
class RequireArrowFunctionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // The closure nested in one using an outer variable, which reads its use list from that closure's scope.
            23 => 1,
            // Only parameters, use variables, $this and superglobals.
            42 => 1,
            45 => 1,
            48 => 1,
            51 => 1,
            // An argument, two array elements, a named argument and a match arm.
            56 => 1,
            59 => 1,
            61 => 1,
            64 => 1,
            68 => 1,
            // After yield, a yield's =>, return and an arrow function's =>.
            77 => 1,
            80 => 1,
            84 => 1,
            88 => 1,
            // An operator after the closure, so the fix puts it in parentheses.
            93 => 1,
            96 => 1,
            // A ternary's branches, after ??, after a pipe, and a ternary's else branch as an argument.
            102 => 1,
            104 => 1,
            107 => 1,
            110 => 1,
            113 => 1,
            // With static and attributes, which go inside the parentheses.
            118 => 1,
            // Already in parentheses.
            123 => 1,
            // A closure returning a closure, and the nested one.
            128 => 1,
            129 => 1,
            // A comment the fix would remove: reported, not fixed.
            135 => 1,
            // A closure inside one in a constant expression.
            174 => 1,
            // Only its own variables in a string.
            269 => 1,
            // A static property.
            274 => 1,
            277 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [
            // Empty closures: plain, with parameters, with a use list, static, with a return type, with an attribute,
            // and with the braces on separate lines.
            190 => 1,
            191 => 1,
            192 => 1,
            193 => 1,
            194 => 1,
            195 => 1,
            196 => 1,
            // With a multi-line signature.
            198 => 1,
            // With a comment before the body, in the use list, in the parameters, after `function`, and a line
            // comment before the body: reported but not fixed. The closures after these are void, never, return by
            // reference, capture by reference or have a comment in the body, so nothing is reported.
            202 => 1,
            203 => 1,
            204 => 1,
            205 => 1,
            206 => 1,
            // With an operator after, an operator after a static one and one with an attribute, an operator before,
            // and both of a ternary's branches, so the fix puts each in parentheses.
            222 => 1,
            223 => 1,
            224 => 1,
            225 => 1,
            226 => 2,
        ];
    }
}
