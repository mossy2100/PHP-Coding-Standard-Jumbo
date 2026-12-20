<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.PropertyTypeHint sniff.
 */
class PropertyTypeHintUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Fixed, in a final class: a default, a nullable type with no default, a nullable union with a null
            // default, and a private property.
            8 => 1,
            13 => 1,
            18 => 1,
            23 => 1,
            // Not fixed: no default, a null default, and mixed with no default.
            31 => 1,
            36 => 1,
            41 => 1,
            // Not fixed, as it may override a parent's: a property in a class that extends another. Its private
            // property is fixed.
            49 => 1,
            54 => 1,
            // Not fixed: in a class that isn't final, or that uses a trait.
            62 => 1,
            72 => 1,
            // No type at all, which the parent reports.
            77 => 1,
            // Not fixed, then fixed, then not fixed: a doc type PHP rejects as a native one, and one it accepts.
            85 => 1,
            90 => 1,
            95 => 1,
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
