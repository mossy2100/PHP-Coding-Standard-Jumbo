<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.SwitchContinue sniff.
 */
class SwitchContinueUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // In the case itself, in an if and an else, with a level of 1, and in a catch and a finally.
            41 => 1,
            44 => 1,
            46 => 1,
            52 => 1,
            55 => 1,
            // A level that counts out to the outer switch, past a switch and a loop, and past a switch.
            61 => 1,
            69 => 1,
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
