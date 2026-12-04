<?php

declare(strict_types=1);

namespace PERCS31\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.NamingConventions.ValidPropertyName sniff.
 */
class ValidPropertyNameUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // ValidPropertyNameUnitTest.1.inc is a live-coding case with an unterminated property, which must produce no
        // errors.
        if ($testFile !== 'ValidPropertyNameUnitTest.inc') {
            return [];
        }

        return [
            // LeadingUnderscore, on a first and a later property.
            58 => 1,
            67 => 1,
            // LeadingUnderscore: promoted constructor parameters.
            120 => 1,
            121 => 1,
            // LeadingUnderscore: a double underscore, on a property and a promoted parameter.
            131 => 1,
            134 => 1,
            // NotCamelCase, with checkCamelCase on: snake_case, a static property, and with a leading underscore,
            // which gets LeadingUnderscore too, as do `$_` and `$__double2`; and a promoted parameter.
            152 => 1,
            153 => 1,
            154 => 2,
            155 => 2,
            156 => 1,
            157 => 1,
            166 => 1,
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
