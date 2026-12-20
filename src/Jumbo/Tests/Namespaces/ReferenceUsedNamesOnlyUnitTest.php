<?php

declare(strict_types=1);

namespace Jumbo\Tests\Namespaces;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Namespaces.ReferenceUsedNamesOnly sniff.
 */
class ReferenceUsedNamesOnlyUnitTest extends AbstractSniffTestCase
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
            'ReferenceUsedNamesOnlyUnitTest.1.inc' => [6 => 1, 12 => 2, 13 => 1, 18 => 1],
            'ReferenceUsedNamesOnlyUnitTest.2.inc' => [13 => 2, 19 => 2, 25 => 1],
            // Beside a relative name, a name in full is still reported.
            'ReferenceUsedNamesOnlyUnitTest.3.inc' => [13 => 1, 15 => 1],
            // ReferenceUsedNamesOnlyUnitTest.inc has a compound namespace, so the whole file is skipped.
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
