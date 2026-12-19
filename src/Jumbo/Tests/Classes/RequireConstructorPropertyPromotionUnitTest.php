<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.RequireConstructorPropertyPromotion sniff.
 */
class RequireConstructorPropertyPromotionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Four properties, with docblocks, an attribute, and an assignment over two lines.
            57 => 1,
            60 => 1,
            63 => 1,
            65 => 1,
            // With a default value.
            89 => 1,
            91 => 1,
            // With a comment: after, above, and in the property, and after and above the assignment (not fixable).
            105 => 1,
            108 => 1,
            110 => 1,
            112 => 1,
            114 => 1,
            // With a doc type to lose, two assignments on one line, and a return before the assignment (not fixable).
            130 => 1,
            132 => 1,
            134 => 1,
            136 => 1,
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
