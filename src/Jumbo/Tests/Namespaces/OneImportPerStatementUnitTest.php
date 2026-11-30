<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.OneImportPerStatement sniff.
 */
class OneImportPerStatementUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // A compound namespace in a namespace with braces.
        if ($testFile === 'OneImportPerStatementUnitTest.1.inc') {
            return [5 => 1];
        }

        // Several imports, compound namespaces, and two with a comment inside.
        return [10 => 1, 11 => 1, 15 => 1, 16 => 1, 17 => 1, 18 => 1, 24 => 1, 25 => 1];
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
