<?php

declare(strict_types=1);

namespace Jumbo\Tests\Attributes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Attributes.DisallowAttributeParentheses sniff.
 */
class DisallowAttributeParenthesesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Empty parentheses, with a space inside them, and before them.
            12 => 1,
            15 => 2,
            // With a comment (not fixable). The last has an attribute after it with none.
            19 => 1,
            22 => 1,
            25 => 2,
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
