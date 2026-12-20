<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.FunctionSignatureLayout sniff.
 */
class FunctionSignatureLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // The other two files only have signatures that are too long, which are warnings.
        if ($testFile !== 'FunctionSignatureLayoutUnitTest.inc') {
            return [];
        }

        return [
            // Split signatures that fit on one line: functions, closures, methods, and an arrow function.
            49 => 1,
            54 => 1,
            60 => 1,
            64 => 1,
            69 => 1,
            74 => 1,
            81 => 1,
            89 => 1,
            94 => 1,
            98 => 1,
            // A function whose line is 120 characters, without its `{`.
            103 => 1,
            // A method whose line is 120 characters, with its empty body.
            118 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur: a signature too long for one line, as the line length is a soft
     * limit.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'FunctionSignatureLayoutUnitTest.2.inc') {
            // At a line length of 40: a function, an abstract method, an interface method, an arrow function, items
            // with commas in them, six closures, then a comment and a promoted property's hook, not fixed, and a
            // parameter with an attribute block with commas in it.
            return [21 => 1, 27 => 1, 31 => 1, 33 => 1, 34 => 1]
                + [39 => 1, 42 => 1, 45 => 1, 48 => 1, 51 => 1, 54 => 1] + [59 => 1, 65 => 1, 71 => 1];
        }

        if ($testFile === 'FunctionSignatureLayoutUnitTest.3.inc') {
            // With the indent set to 2: a method split with its items indented 2.
            return [8 => 1];
        }

        return [];
    }
}
