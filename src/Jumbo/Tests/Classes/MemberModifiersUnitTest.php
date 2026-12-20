<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.MemberModifiers sniff.
 */
class MemberModifiersUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Protected in a final class: a constant, a property, a set visibility, a promoted property and a method.
            24 => 1,
            25 => 1,
            26 => 1,
            28 => 1,
            35 => 1,
            // Static methods: one calling static methods, and one calling get_class() with an argument.
            96 => 1,
            111 => 1,
            // Protected in an enum without a trait: a constant and a method.
            127 => 1,
            129 => 1,
            // Static methods: one using a constant of a class by its name, and two calling a static method that way.
            212 => 1,
            226 => 1,
            231 => 1,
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
            // Final in a final class: two trait aliases, a constant, a property, a promoted property and two methods.
            139 => 1,
            140 => 1,
            143 => 1,
            145 => 1,
            148 => 1,
            151 => 1,
            153 => 1,
            // Final as a property's only modifier, before readonly, and as a promoted property's only modifier.
            250 => 1,
            252 => 1,
            254 => 1,
            256 => 1,
        ];
    }
}
