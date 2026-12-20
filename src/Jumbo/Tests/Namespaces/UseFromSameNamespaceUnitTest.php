<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.UseFromSameNamespace sniff.
 */
class UseFromSameNamespaceUnitTest extends AbstractSniffTestCase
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
            'UseFromSameNamespaceUnitTest.1.inc' => [14 => 1],
            // A comment in the import, which isn't fixed, and code or a comment after one, which the fix keeps.
            'UseFromSameNamespaceUnitTest.2.inc' => [5 => 1, 6 => 1, 7 => 1],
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
