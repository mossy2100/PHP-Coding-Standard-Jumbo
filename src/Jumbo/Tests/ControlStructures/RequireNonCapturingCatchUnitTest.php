<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireNonCapturingCatch sniff.
 */
class RequireNonCapturingCatchUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A plain catch, with a method named compact() after it, and two in a loop that doesn't read the variable.
            // The rest aren't reported: an include, a require, compact(), get_defined_vars(), extract(), $$name,
            // ${'e'}, and a loop that reads the variable before the try, or in a do-while condition.
            7 => 1,
            20 => 1,
            26 => 1,
            // Not fixed: a comment on either side of the variable.
            135 => 1,
            141 => 1,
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
