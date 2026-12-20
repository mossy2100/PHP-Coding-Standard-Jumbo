<?php

declare(strict_types=1);

namespace Jumbo\Tests\Operators;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Operators.RequireCombinedAssignmentOperator sniff.
 */
class RequireCombinedAssignmentOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A plain value, a . after a ., a comparison in brackets, and an `and`, which binds more loosely than the
            // assignment. Lines 10 to 17, with a looser operator after the first one, aren't reported.
            4 => 1,
            5 => 1,
            6 => 1,
            7 => 1,
            // A comment before the operator, which isn't fixed, and one after it, which is.
            20 => 1,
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
