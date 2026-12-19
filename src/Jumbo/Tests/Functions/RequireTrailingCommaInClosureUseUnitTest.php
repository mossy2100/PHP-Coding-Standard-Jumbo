<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.RequireTrailingCommaInClosureUse sniff.
 */
class RequireTrailingCommaInClosureUseUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // No comma, with the closing parenthesis on its own line, then on the last variable's.
            29 => 1,
            32 => 1,
            // With a comment after the last variable, on its line, then on the next.
            37 => 1,
            40 => 1,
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
