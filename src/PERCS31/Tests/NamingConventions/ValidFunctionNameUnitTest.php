<?php

declare(strict_types=1);

namespace PERCS31\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.NamingConventions.ValidFunctionName sniff.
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
            // FunctionNotCamelCase, with checkGlobalFunctions on, including a magic method's name.
            76 => 1,
            77 => 1,
            78 => 1,
            79 => 1,
            80 => 1,
            86 => 1,
            // FunctionAliasNotCamelCase, in a use and a group use, and TraitAliasNotCamelCase, with the flags on.
            121 => 1,
            122 => 1,
            130 => 1,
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
