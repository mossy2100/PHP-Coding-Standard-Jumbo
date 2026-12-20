<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.PhpDocTagOrder sniff.
 */
class PhpDocTagOrderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // @throws before @return, and @return before a @param that's out of order.
            56 => 1,
            57 => 2,
            // A @template after a @param, and another tag inside the block.
            65 => 1,
            67 => 1,
            // Blank lines inside groups.
            76 => 1,
            79 => 1,
            // No blank line after the block.
            86 => 1,
            // A static analysis tag away from its @param.
            96 => 1,
            // A @param out of order, not fixed because of the stray line after it, and stray lines.
            104 => 1,
            106 => 1,
            116 => 1,
            // A @param after another tag about its parameter.
            161 => 1,
            // A parameter with no @param out of order, after a tag that names no parameter.
            171 => 1,
            // Out of order, and a @param after another tag about its parameter.
            181 => 1,
            182 => 1,
            // Out of order, not fixed because a tag names a parameter the function doesn't have.
            190 => 1,
            // Out of order, after a brace in the text, and after a block with braces in its lines.
            199 => 1,
            215 => 1,
            // No blank line before the block, after another tag.
            223 => 1,
            // Out of order, with a blank line and a line that looks like a tag in a fenced code block.
            232 => 1,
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
