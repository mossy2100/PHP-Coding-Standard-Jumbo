<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.AnonClassLayout sniff.
 */
class AnonClassLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // No space, and two spaces, before the brace.
            22 => 1,
            25 => 1,
            // Code, and a comment (not fixable), after the brace.
            30 => 1,
            33 => 1,
            // No space between the arguments and extends or implements.
            42 => 1,
            45 => 1,
            // The space before extends and implements: two spaces before each, a line break, none beside a comment, and
            // a line break after a comment (not fixable).
            51 => 2,
            55 => 1,
            58 => 1,
            62 => 1,
            // A brace on its own line with the wrong indent.
            68 => 1,
            75 => 1,
            // A brace on the line after split arguments, and with a comment before it (not fixable).
            92 => 1,
            99 => 1,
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
