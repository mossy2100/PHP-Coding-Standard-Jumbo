<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.RequireMultiLineMethodSignature sniff.
 */
class RequireMultiLineMethodSignatureUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'RequireMultiLineMethodSignatureUnitTest.2.inc') {
            // With maxLineLength set to 40: a signature of 41 characters.
            return [13 => 1];
        }

        if ($testFile === 'RequireMultiLineMethodSignatureUnitTest.3.inc') {
            // With minParametersCount set to 2: a short signature with two parameters, but not a long one with one.
            return [13 => 1];
        }

        return [
            // A signature of 121 characters, one more than maxLineLength.
            11 => 1,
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
