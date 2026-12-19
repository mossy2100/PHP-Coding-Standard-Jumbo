<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.UselessIfConditionWithReturn sniff.
 */
class UselessIfConditionWithReturnUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed: a return after the if, and an else.
            5 => 1,
            14 => 1,
            // Not fixed: !$a === $b, a ?? in the condition, then code after the return in the if, and in the else.
            23 => 1,
            32 => 1,
            62 => 1,
            72 => 1,
            // Not fixed by the parent, as the condition has no comparison.
            82 => 1,
            // Not reported: the same value either way (41), and an if straight after else, with no braces (53).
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
