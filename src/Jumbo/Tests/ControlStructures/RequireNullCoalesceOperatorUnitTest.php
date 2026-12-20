<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireNullCoalesceOperator sniff.
 */
class RequireNullCoalesceOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // isset(), then !== null and === null, with the null on either side, over one line and three.
            5 => 1,
            6 => 1,
            7 => 1,
            8 => 1,
            9 => 1,
            11 => 1,
            14 => 1,
            // After echo, in a call and an array, as a statement after a block, and with a throw for the default.
            16 => 2,
            17 => 2,
            21 => 1,
            22 => 1,
            // Not fixed: a comment in each position, and a ternary in the default.
            26 => 1,
            28 => 1,
            30 => 1,
            33 => 1,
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
