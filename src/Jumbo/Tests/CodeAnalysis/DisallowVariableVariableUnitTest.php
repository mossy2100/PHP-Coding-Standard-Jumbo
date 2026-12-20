<?php

declare(strict_types=1);

namespace Jumbo\Tests\CodeAnalysis;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.CodeAnalysis.DisallowVariableVariable sniff.
 */
class DisallowVariableVariableUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // In code.
            12 => 1,
            13 => 1,
            // In a string, a heredoc, and two in one string.
            16 => 1,
            17 => 1,
            18 => 1,
            19 => 1,
            21 => 1,
            23 => 2,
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
