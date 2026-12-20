<?php

declare(strict_types=1);

namespace Jumbo\Tests\Strings;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Strings.InterpolatedVariables sniff.
 */
class InterpolatedVariablesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        // Missing braces, then unnecessary quotes, then each check turned off, then ${...}, then a tab
        // kept, then missing braces beside a shift, whose quotes stay.
        return [17 => 1, 18 => 2, 19 => 4, 20 => 1, 21 => 1, 22 => 2, 25 => 2, 28 => 2]
            + [53 => 1, 54 => 1, 55 => 1, 56 => 1, 57 => 2, 58 => 1, 59 => 1, 60 => 1, 61 => 1, 62 => 1, 63 => 1]
            + [66 => 1, 68 => 1, 69 => 1, 74 => 1, 78 => 1] + [82 => 1, 83 => 1, 84 => 1, 85 => 1, 87 => 1, 89 => 2]
            + [94 => 1, 96 => 1, 99 => 1, 100 => 1];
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
