<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.ControlSignature sniff.
 */
class ControlSignatureUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // The body on the brace's line: an if, a foreach, a do, and a try, catch and finally.
            35 => 1,
            38 => 1,
            40 => 1,
            43 => 1,
            44 => 1,
            45 => 1,
            // The same in a match, a switch, after a comment, and before HTML.
            56 => 1,
            60 => 1,
            65 => 1,
            137 => 1,
            // The space after the keyword, the `)` and the `}`, and before the `;`. The comment between a `}` and its
            // else (90) stops the fix.
            69 => 1,
            71 => 2,
            75 => 1,
            77 => 1,
            79 => 1,
            82 => 1,
            83 => 2,
            90 => 1,
            // A comment before the brace of an else, a try, a finally, a do, and an if.
            98 => 1,
            103 => 1,
            106 => 1,
            110 => 1,
            115 => 1,
            // A space before the colon of an elseif and an else.
            130 => 1,
            132 => 1,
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
