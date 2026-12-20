<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.ArrowFunctionSpacing sniff.
 */
class ArrowFunctionSpacingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A line break after fn. The last has a comment in the way, so it isn't fixable.
            13 => 1,
            15 => 1,
            17 => 1,
            // A blank line before a wrapped =>.
            23 => 1,
            // Not one space before a =>, without and with a comment before it.
            33 => 1,
            34 => 1,
            35 => 1,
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
