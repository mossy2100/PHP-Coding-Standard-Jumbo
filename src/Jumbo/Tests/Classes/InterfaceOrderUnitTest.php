<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.InterfaceOrder sniff.
 */
class InterfaceOrderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the file being tested.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'InterfaceOrderUnitTest.2.inc') {
            // Sorted by the full name.
            return [7 => 1];
        }

        return [
            // A class, an interface, an enum, and an anonymous class.
            13 => 1,
            15 => 1,
            17 => 1,
            19 => 1,
            // A split list.
            22 => 1,
            // A list with a comment (not fixable).
            32 => 1,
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
