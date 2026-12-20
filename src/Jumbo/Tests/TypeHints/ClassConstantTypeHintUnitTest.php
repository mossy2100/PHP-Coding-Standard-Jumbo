<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.ClassConstantTypeHint sniff.
 */
class ClassConstantTypeHintUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed: an int, a negative float, a string, an array, false and true as bool, a private or final null,
            // and a nowdoc.
            5 => 1,
            6 => 1,
            7 => 1,
            8 => 1,
            9 => 1,
            10 => 1,
            11 => 1,
            12 => 1,
            13 => 1,
            // Not fixed: a calculation, a concatenation, an array element, another constant, a negated string, a null
            // that a child could override, and two constants in one statement.
            21 => 1,
            22 => 1,
            23 => 1,
            24 => 1,
            25 => 1,
            26 => 1,
            27 => 1,
            28 => 1,
            // Fixed: a null in a final class.
            33 => 1,
            // Beside a @var, which stays until there's a native type: fixed, and not fixed. Then a useless @var.
            49 => 1,
            52 => 1,
            54 => 1,
            60 => 1,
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
