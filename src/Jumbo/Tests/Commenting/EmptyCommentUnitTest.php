<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.EmptyComment sniff.
 */
class EmptyCommentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Each kind of comment, on a line of its own.
            24 => 1,
            26 => 1,
            28 => 1,
            30 => 1,
            32 => 1,
            36 => 1,
            // Beside code.
            41 => 1,
            42 => 1,
            43 => 1,
            45 => 1,
            47 => 1,
            50 => 1,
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
