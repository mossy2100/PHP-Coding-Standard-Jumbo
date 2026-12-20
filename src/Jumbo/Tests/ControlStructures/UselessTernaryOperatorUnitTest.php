<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.UselessTernaryOperator sniff.
 */
class UselessTernaryOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed: true then false, false then true, ?: false, a call in the condition, and an array element.
            5 => 1,
            6 => 1,
            7 => 1,
            8 => 1,
            9 => 1,
            // Not fixed, as the parent's condition would take in the statement before: after echo, ??=, .=, and yield.
            12 => 1,
            15 => 1,
            18 => 1,
            39 => 1,
            // Not fixed: !$a === $c, a ?? in the condition, a match arm's condition, and an `and` after the ternary.
            20 => 1,
            21 => 1,
            27 => 1,
            31 => 1,
            // Not fixed by the parent, as neither condition has a comparison. Lines 22 to 24 aren't reported, as each
            // gives the same value either way.
            32 => 1,
            33 => 1,
            // Not fixed: a comment in the ternary. Fixed: a comment after it.
            45 => 1,
            47 => 1,
            48 => 1,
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
