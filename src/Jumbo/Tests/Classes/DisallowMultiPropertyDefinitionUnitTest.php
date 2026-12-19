<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.DisallowMultiPropertyDefinition sniff.
 */
class DisallowMultiPropertyDefinitionUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Two, with several modifiers, and three with arrays.
            34 => 1,
            35 => 1,
            36 => 1,
            // With an attribute, a docblock, a comment, a comma that starts a line, and a closure.
            40 => 1,
            45 => 1,
            47 => 1,
            49 => 1,
            // With a comment in the way.
            54 => 1,
            55 => 1,
            // In a trait, and in an anonymous class in a call.
            60 => 1,
            64 => 1,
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
