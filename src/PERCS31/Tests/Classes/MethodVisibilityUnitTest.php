<?php

declare(strict_types=1);

namespace PERCS31\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.Classes.MethodVisibility sniff.
 */
class MethodVisibilityUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        // A method with no visibility: on its own, with each other modifier, and in each kind of structure.
        return [
            22 => 1,
            24 => 1,
            26 => 1,
            28 => 1,
            30 => 1,
            32 => 1,
            35 => 1,
            40 => 1,
            45 => 1,
            50 => 1,
            55 => 1,
            59 => 1,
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
