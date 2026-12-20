<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.BlockComment sniff.
 */
class BlockCommentUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A line indented too little, a closer not lined up, twice, and a closer's line indented too little.
            // Then the spaces inside a comment on one line.
            50 => 1,
            56 => 1,
            61 => 1,
            65 => 1,
            69 => 1,
            70 => 1,
            // Stars too far in, lines that move together, a closer not under the stars, and no space before a comment
            // at the end of a line.
            74 => 1,
            75 => 1,
            76 => 1,
            80 => 1,
            82 => 1,
            94 => 1,
            96 => 1,
            97 => 1,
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
