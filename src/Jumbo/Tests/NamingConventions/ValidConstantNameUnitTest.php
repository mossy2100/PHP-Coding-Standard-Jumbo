<?php

declare(strict_types=1);

namespace Jumbo\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.NamingConventions.ValidConstantName sniff.
 */
class ValidConstantNameUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A leading underscore.
        if ($testFile === 'ValidConstantNameUnitTest.2.inc') {
            return [
                // Typed class constant.
                29 => 1,
                // Untyped protected class constant.
                31 => 1,
                // A double one.
                33 => 1,
                // The second constant in a statement.
                35 => 1,
                // Interface constant.
                40 => 1,
                // Global constants.
                57 => 1,
                58 => 1,
            ];
        }

        // A `define()` that's imported from another namespace isn't PHP's, but `\define()` is.
        if ($testFile === 'ValidConstantNameUnitTest.3.inc') {
            return [12 => 1];
        }

        // The case.
        return [
            // A class constant not in UPPER_CASE.
            33 => 1,
            // An enum constant in neither PascalCase nor UPPER_CASE.
            41 => 1,
            44 => 1,
            // Global constants and aliases not in UPPER_CASE.
            56 => 1,
            57 => 1,
            58 => 1,
            74 => 1,
            75 => 1,
            // The second constant in a statement declaring several.
            81 => 1,
            // Global constants with a double leading underscore, a double underscore between words, a trailing one,
            // and a single leading one, and the same from define().
            100 => 1,
            101 => 1,
            102 => 1,
            103 => 1,
            104 => 1,
            105 => 1,
            // Class constants, with two in one statement, and one in lower case, which only gets the case error.
            111 => 1,
            112 => 2,
            113 => 1,
            // All three; a double underscore twice, reported once; a double trailing one; underscores alone; and a
            // name in lower case with a double underscore, which gets the case error too.
            114 => 3,
            115 => 1,
            116 => 1,
            117 => 1,
            118 => 1,
            119 => 2,
            // An enum constant in upper case with a double underscore.
            128 => 1,
            // A global constant with a letter outside ASCII, and one of only underscores, which gets LeadingUnderscore.
            132 => 1,
            133 => 1,
            // Class constants with a letter outside ASCII, the second name in a list, and underscores and digits.
            139 => 1,
            140 => 1,
            141 => 1,
            142 => 1,
            143 => 1,
            // An enum constant of only an underscore, and one with a leading underscore and a lower-case letter.
            150 => 1,
            151 => 2,
            // A `define()` name with a namespace: only its own name is checked.
            156 => 1,
            157 => 1,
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
        // An enum constant in UPPER_CASE, as PascalCase is recommended.
        if ($testFile === 'ValidConstantNameUnitTest.2.inc') {
            return [22 => 1];
        }

        if ($testFile === 'ValidConstantNameUnitTest.3.inc') {
            return [];
        }

        return [
            22 => 1,
            47 => 1,
            48 => 1,
            49 => 1,
            // Enum constants in upper case.
            127 => 1,
            128 => 1,
            150 => 1,
        ];
    }
}
