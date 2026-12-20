<?php

declare(strict_types=1);

namespace Jumbo\Tests\WhiteSpace;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.WhiteSpace.EmptyLines sniff.
 */
class EmptyLinesUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // After a statement, which the parent checks.
            5 => 1,
            // After a trailing comment.
            8 => 1,
            // After a comment on its own line: two surplus blank lines.
            13 => 1,
            14 => 1,
            // After a hash comment, a phpcs comment, a block comment, and a region.
            18 => 1,
            21 => 1,
            25 => 1,
            30 => 1,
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
