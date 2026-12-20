<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.BuiltInNameCase sniff.
 */
class BuiltInNameCaseUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'BuiltInNameCaseUnitTest.2.inc') {
            // In a short echo tag before the first <?php, and after it.
            return [2 => 1, 4 => 1];
        }

        return [
            // use statements: an import, and one of two.
            5 => 1,
            8 => 1,
            // References: new, a fully qualified name, a static call, instanceof, an imported name and a namespaced
            // one.
            20 => 1,
            21 => 1,
            22 => 1,
            23 => 1,
            24 => 1,
            25 => 1,
            26 => 1,
            // Type declarations, a catch and an attribute.
            28 => 3,
            31 => 1,
            35 => 1,
            // Magic methods: declarations, and calls with ::, ?-> and &.
            65 => 1,
            67 => 1,
            70 => 1,
            72 => 2,
            75 => 1,
            79 => 1,
            // Attributes with arguments, and two in one block.
            85 => 1,
            88 => 2,
            94 => 2,
        ];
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
