<?php

declare(strict_types=1);

namespace Jumbo\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.NamingConventions.ValidFunctionName sniff.
 */
class ValidFunctionNameUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return [
            // MethodNotCamelCase: an underscore anywhere, a capital first, or a letter outside ASCII.
            26 => 1,
            27 => 1,
            28 => 1,
            29 => 1,
            30 => 1,
            31 => 1,
            32 => 1,
            33 => 1,
            34 => 1,
            36 => 1,
            // MethodNotCamelCase: in an interface, a trait, an enum and an anonymous class.
            42 => 1,
            47 => 1,
            52 => 1,
            56 => 1,
            // FunctionNotCamelCase, including a magic method's name, and a function inside a method.
            62 => 1,
            63 => 1,
            64 => 1,
            65 => 1,
            66 => 1,
            72 => 1,
            // FunctionAliasNotCamelCase, in a use and a group use, and TraitAliasNotCamelCase.
            84 => 1,
            85 => 1,
            93 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        return [];
    }
}
