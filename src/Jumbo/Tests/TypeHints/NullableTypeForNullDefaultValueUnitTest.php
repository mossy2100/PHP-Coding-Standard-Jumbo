<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.NullableTypeForNullDefaultValue sniff.
 */
class NullableTypeForNullDefaultValueUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A single type, one by reference, a union and an intersection.
            3 => 4,
            // A DNF type, and a fully qualified null.
            5 => 1,
            6 => 1,
            // A closure and an arrow function.
            8 => 1,
            9 => 1,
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
