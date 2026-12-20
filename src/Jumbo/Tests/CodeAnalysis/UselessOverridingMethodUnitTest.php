<?php

declare(strict_types=1);

namespace Jumbo\Tests\CodeAnalysis;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.CodeAnalysis.UselessOverridingMethod sniff.
 */
class UselessOverridingMethodUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [
            // A method and a constructor that only call their parent.
            9 => 1,
            14 => 1,
        ];
    }
}
