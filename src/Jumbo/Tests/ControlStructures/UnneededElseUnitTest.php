<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.UnneededElse sniff.
 */
class UnneededElseUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // After return, throw, and exit.
            8 => 1,
            14 => 1,
            16 => 1,
            // The elseif after a return, but not the else after the elseif, which only exits sometimes (44).
            42 => 1,
            // Not fixed: a comment between the else and its brace. Fixed: a comment after the brace.
            56 => 1,
            65 => 1,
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
