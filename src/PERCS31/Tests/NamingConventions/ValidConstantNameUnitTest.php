<?php

declare(strict_types=1);

namespace PERCS31\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.NamingConventions.ValidConstantName sniff.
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
                32 => 1,
                // Untyped protected class constant.
                34 => 1,
                // A double one.
                36 => 1,
                // The second constant in a statement.
                38 => 1,
                // Interface constant.
                43 => 1,
                // Global constants, with checkGlobalConstants on.
                61 => 1,
                62 => 1,
            ];
        }

        // The case.
        return [
            // A class constant not in UPPER_CASE, left to the parent.
            37 => 1,
            // An enum constant in neither PascalCase nor UPPER_CASE.
            45 => 1,
            48 => 1,
            // Global constants and aliases not in UPPER_CASE, with checkGlobalConstants set.
            61 => 1,
            62 => 1,
            63 => 1,
            79 => 1,
            80 => 1,
            // The second constant in a statement declaring several.
            87 => 1,
            // Global constants with a double leading underscore, a double underscore between words, a trailing one,
            // and a single leading one, and the same from define(), with checkGlobalConstants on.
            108 => 1,
            109 => 1,
            110 => 1,
            111 => 1,
            112 => 1,
            113 => 1,
            // Class constants, with two in one statement, and one in lower case, which only gets the case error.
            119 => 1,
            120 => 2,
            121 => 1,
            // All three; a double underscore twice, reported once; a double trailing one; underscores alone; and a
            // name in lower case with a double underscore, which gets the case error too.
            122 => 3,
            123 => 1,
            124 => 1,
            125 => 1,
            126 => 1,
            127 => 2,
            // An enum constant in upper case with a double underscore.
            136 => 1,
            // A class constant, with checkGlobalConstants off.
            143 => 1,
            // A global constant with a letter outside ASCII, and one of only underscores, which gets LeadingUnderscore.
            148 => 1,
            149 => 1,
            // Class constants with a letter outside ASCII, the second name in a list, and underscores and digits.
            156 => 1,
            157 => 1,
            158 => 1,
            159 => 1,
            160 => 1,
            // An enum constant of only an underscore, and one with a leading underscore and a lower-case letter.
            167 => 1,
            168 => 2,
            // A `define()` name with a namespace: only its own name is checked.
            174 => 1,
            175 => 1,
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

        return [
            21 => 1,
            51 => 1,
            52 => 1,
            53 => 1,
            // Enum constants in upper case.
            135 => 1,
            136 => 1,
            167 => 1,
        ];
    }
}
