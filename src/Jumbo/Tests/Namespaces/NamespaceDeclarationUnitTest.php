<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.NamespaceDeclaration sniff.
 */
class NamespaceDeclarationUnitTest extends AbstractSniffTestCase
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
            // Two spaces after the keyword, and one before the semicolon. Then a comment there, which isn't fixed.
            'NamespaceDeclarationUnitTest.1.inc' => [3 => 2, 5 => 1],
            // Two bracketed namespaces, both fixed. Then one beside a global block, neither fixed.
            'NamespaceDeclarationUnitTest.2.inc', 'NamespaceDeclarationUnitTest.3.inc' => [3 => 1, 7 => 1],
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
