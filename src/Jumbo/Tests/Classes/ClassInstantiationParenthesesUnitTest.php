<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.ClassInstantiationParentheses sniff.
 */
class ClassInstantiationParenthesesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // An argument list after new (expression).
        if ($testFile === 'ClassInstantiationParenthesesUnitTest.2.inc') {
            return [
                // new (expression) with no argument list.
                18 => 1,
                19 => 1,
                // Two in an array, and one with comments.
                20 => 2,
                21 => 1,
            ];
        }

        // Only the class's parentheses, with no argument list after them.
        return [80 => 1];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'ClassInstantiationParenthesesUnitTest.2.inc') {
            return [];
        }

        return [
            // ->.
            16 => 1,
            // ?->.
            17 => 1,
            // ::.
            18 => 1,
            // Spaces inside the parentheses, and a fully qualified name.
            19 => 1,
            // A variable class name.
            20 => 1,
            // An anonymous class.
            21 => 1,
            // A comment between the parentheses and the expression (not fixable).
            26 => 1,
            27 => 1,
            // A keyword straight before the parentheses: echo, print, yield, throw and return.
            33 => 1,
            34 => 1,
            35 => 1,
            36 => 1,
            37 => 1,
            // After a block's closing brace.
            55 => 1,
            // After include, include_once, require and require_once.
            58 => 1,
            59 => 1,
            60 => 1,
            61 => 1,
            // A readonly anonymous class, and one with attributes.
            64 => 1,
            67 => 1,
            // The class from a property, an array, a static property, an expression, and a property named by one.
            72 => 1,
            73 => 1,
            74 => 1,
            75 => 1,
            76 => 1,
            // The first value of a short array.
            77 => 1,
        ];
    }
}
