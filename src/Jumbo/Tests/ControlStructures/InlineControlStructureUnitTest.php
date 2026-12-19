<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.InlineControlStructure sniff.
 */
class InlineControlStructureUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A body the parent fixes.
            19 => 1,
            // A match, an anonymous class, an arrow function and a closure in an array, and a comment after each kind.
            22 => 1,
            26 => 1,
            27 => 1,
            28 => 1,
            31 => 1,
            32 => 1,
            // With an else on the same line, then an elseif and an else, and a do.
            39 => 2,
            40 => 1,
            42 => 1,
            44 => 1,
            46 => 1,
            // One in another, and one in a closure in one.
            49 => 2,
            55 => 1,
            56 => 1,
            // Before a closing tag.
            65 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [
            // With error set to false.
            62 => 1,
        ];
    }
}
