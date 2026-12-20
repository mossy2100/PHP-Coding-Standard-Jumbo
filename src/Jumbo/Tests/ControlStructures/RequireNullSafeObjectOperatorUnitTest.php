<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.RequireNullSafeObjectOperator sniff.
 */
class RequireNullSafeObjectOperatorUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A null check before a method call, one that unpacks its arguments, and, after the skipped closures, a
            // property.
            4 => 1,
            5 => 1,
            13 => 1,
            // After the skipped default that isn't null, and tested calls: the mirror, with the default null.
            22 => 1,
            // Not fixed: a comment in the ternary, or in a condition. Fixed: a comment after the ternary.
            25 => 1,
            28 => 1,
            31 => 1,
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
