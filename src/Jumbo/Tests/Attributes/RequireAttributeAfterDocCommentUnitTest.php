<?php

declare(strict_types=1);

namespace Jumbo\Tests\Attributes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Attributes.RequireAttributeAfterDocComment sniff.
 */
class RequireAttributeAfterDocCommentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Straight after the attribute, after a comment, after two attributes, and on a parameter.
            17 => 1,
            24 => 1,
            32 => 1,
            40 => 1,
            // Code on the docblock's line, or on the attribute's (not fixable).
            47 => 1,
            50 => 1,
            52 => 1,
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
