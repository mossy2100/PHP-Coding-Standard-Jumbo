<?php

declare(strict_types=1);

namespace PERCS31\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.Classes.PropertyDeclaration sniff.
 */
class PropertyDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // PropertyDeclarationUnitTest.1.inc is a live-coding case with an unterminated property, which must produce no
        // errors.
        if ($testFile !== 'PropertyDeclarationUnitTest.inc') {
            return [];
        }

        return [
            // LeadingUnderscore.
            58 => 1,
            // VarUsed + ScopeMissing.
            61 => 2,
            // SpacingAfterType: none, two spaces, a line break, and a comment in the way.
            67 => 1,
            70 => 1,
            103 => 1,
            107 => 1,
            // LeadingUnderscore: promoted constructor parameters.
            127 => 1,
            128 => 1,
            // ScopeMissing: promoted constructor parameters with readonly or final, and no visibility.
            140 => 1,
            141 => 1,
            142 => 1,
            // ScopeMissing: properties with other modifiers, and a promoted one with final and readonly.
            163 => 1,
            165 => 1,
            167 => 1,
            169 => 1,
            171 => 1,
            173 => 1,
            178 => 1,
            181 => 1,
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
