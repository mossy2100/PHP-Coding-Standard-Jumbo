<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.UnusedUses sniff.
 */
class UnusedUsesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // An unused class import, in a file with a namespace, and in a markup file with one.
        return match ($testFile) {
            'UnusedUsesUnitTest.1.inc' => [8 => 1],
            'UnusedUsesUnitTest.3.inc' => [9 => 1],
            // An import named in a set hook's parameter type is used.
            'UnusedUsesUnitTest.4.inc' => [8 => 1],
            // A constant, function, or namespace used only in a string's embedded expression is used.
            'UnusedUsesUnitTest.5.inc' => [7 => 1, 8 => 1, 11 => 1],
            // A class named only in an inline @see or @link tag is used, but not a fully qualified one, or a URL.
            'UnusedUsesUnitTest.6.inc' => [9 => 1, 10 => 1],
            // An import with code or a comment straight after its semicolon, which the fix keeps.
            'UnusedUsesUnitTest.7.inc' => [5 => 1, 6 => 2, 7 => 1, 8 => 1, 9 => 1, 13 => 1],
            // One with a comment in it, which isn't fixed, and one without.
            'UnusedUsesUnitTest.8.inc' => [6 => 1, 7 => 1],
            // UnusedUsesUnitTest.inc has a miscased keyword, and UnusedUsesUnitTest.2.inc has its imports in a later
            // PHP block with no namespace, so the whole file is skipped.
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
