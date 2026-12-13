<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.DefaultValuesLast sniff.
 */
class DefaultValuesLastUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A scalar default, and a null one on a ?type, a |null type, a null| type, a DNF type, mixed, and no type.
            17 => 1,
            19 => 1,
            21 => 1,
            23 => 1,
            25 => 1,
            27 => 1,
            29 => 1,
            // Two defaults before a required parameter, but not the one after it.
            32 => 2,
            // A closure, an arrow function, and a promoted constructor parameter.
            34 => 1,
            36 => 1,
            41 => 1,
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
