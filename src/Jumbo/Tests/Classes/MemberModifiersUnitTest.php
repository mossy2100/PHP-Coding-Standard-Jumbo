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
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'MemberModifiersUnitTest.2.inc') {
            return [
                // MissingMethodVisibility: a method on its own, with each other modifier, and in each kind of
                // structure.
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
                // MissingPropertyVisibility and VarUsed: in an anonymous class that's an argument, and in one inside a
                // hook.
                64 => 1,
                66 => 1,
                68 => 1,
                72 => 1,
                83 => 1,
            ];
        }

        if ($testFile === 'MemberModifiersUnitTest.4.inc') {
            return [
                // MissingPropertyVisibility: promoted constructor parameters.
                8 => 1,
                9 => 1,
                10 => 1,
                // MissingPropertyVisibility: properties with each modifier, VarUsed, and a promoted one with final.
                22 => 1,
                24 => 1,
                26 => 1,
                28 => 1,
                30 => 1,
                32 => 1,
                37 => 1,
                39 => 1,
                49 => 1,
                // MissingConstantVisibility: in a class, after final, in an interface, a trait and an enum.
                57 => 1,
                59 => 1,
                66 => 1,
                71 => 1,
                78 => 1,
            ];
        }

        if ($testFile === 'MemberModifiersUnitTest.3.inc') {
            return [
                // EnumProtected: a protected method.
                41 => 1,
                // A protected static method, after an attribute.
                47 => 1,
                // A final protected method; the fix also removes final.
                52 => 1,
                // A protected constant.
                56 => 1,
                // A final protected constant; the fix also removes final.
                58 => 1,
                // A protected constant, after an attribute.
                61 => 1,
            ];
        }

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
            // Protected in an enum, reported as EnumProtected.
            122 => 1,
            127 => 1,
            129 => 1,
            // Static methods: one using a constant of a class by its name, and two calling a static method that way.
            212 => 1,
            226 => 1,
            231 => 1,
            // A property with final as its only modifier has no visibility either.
            250 => 1,
            252 => 1,
            254 => 1,
            256 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile !== 'MemberModifiersUnitTest.1.inc') {
            return [];
        }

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
