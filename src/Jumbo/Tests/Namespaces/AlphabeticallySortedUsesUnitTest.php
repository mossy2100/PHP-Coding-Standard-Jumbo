<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.AlphabeticallySortedUses sniff.
 */
class AlphabeticallySortedUsesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return match ($testFile) {
            // Fixed: each comment is on the lines just before an import.
            'AlphabeticallySortedUsesUnitTest.1.inc' => [9 => 1],
            // Not fixed: a comment at the end of an import's line, inside an import, and before one on its line.
            'AlphabeticallySortedUsesUnitTest.2.inc',
            'AlphabeticallySortedUsesUnitTest.3.inc',
            'AlphabeticallySortedUsesUnitTest.4.inc',
                => [4 => 1],
            // Not fixed: a comment with a blank line after it, and a docblock before a comment.
            'AlphabeticallySortedUsesUnitTest.5.inc', 'AlphabeticallySortedUsesUnitTest.6.inc' => [6 => 1],
            // Not fixed: code between two imports.
            'AlphabeticallySortedUsesUnitTest.7.inc' => [5 => 1],
            default => [],
        };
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
