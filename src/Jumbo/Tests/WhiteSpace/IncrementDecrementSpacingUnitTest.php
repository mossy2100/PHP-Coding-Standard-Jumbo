<?php

declare(strict_types=1);

namespace Jumbo\Tests\WhiteSpace;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.WhiteSpace.IncrementDecrementSpacing sniff.
 */
class IncrementDecrementSpacingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // The operands the parent knows.
            4 => 1,
            5 => 1,
            6 => 1,
            7 => 1,
            // A property named by an expression. The last has a comment, so it isn't fixed.
            10 => 1,
            12 => 1,
            13 => 1,
            14 => 1,
            // A prefix operator before another operand. The last has a comment, so it isn't fixed.
            18 => 1,
            19 => 1,
            20 => 1,
            21 => 1,
            22 => 1,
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
