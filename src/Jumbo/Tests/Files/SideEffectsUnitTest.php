<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.SideEffects sniff.
 */
class SideEffectsUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        return match ($testFile) {
            // A const and an echo, one in a condition, and a function and an echo.
            'SideEffectsUnitTest.1.inc', 'SideEffectsUnitTest.2.inc', 'SideEffectsUnitTest.3.inc' => [1 => 1],
            // Constants alone, a class's constant and an imported one beside a side effect, and a side effect in a part
            // where the sniff is turned off.
            default => [],
        };
    }
}
