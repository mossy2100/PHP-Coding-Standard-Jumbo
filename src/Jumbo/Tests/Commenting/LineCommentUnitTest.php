<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.LineComment sniff.
 */
class LineCommentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // No space before a comment after a statement, an argument and a brace.
            27 => 1,
            28 => 1,
            30 => 1,
            32 => 1,
            // No space after the slashes: two of them, three, a heading, after a closing brace, and after a statement.
            35 => 1,
            36 => 1,
            37 => 1,
            40 => 1,
            41 => 2,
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
