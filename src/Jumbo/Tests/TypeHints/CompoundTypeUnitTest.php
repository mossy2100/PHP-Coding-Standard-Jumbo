<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.CompoundType sniff.
 */
class CompoundTypeUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'CompoundTypeUnitTest.7.inc') {
            // With the indent set to 2: a split type's lines indented 6.
            return [8 => 1, 9 => 1, 10 => 1, 11 => 1];
        }

        if ($testFile === 'CompoundTypeUnitTest.2.inc') {
            return [
                // Spaces either side, before only, and after only.
                21 => 3,
                // A property's type.
                27 => 1,
                // The symbol at the end of a line.
                31 => 1,
                // A set hook's parameter type: a union, an intersection, a DNF type, inside its parentheses, and at a
                // line end.
                44 => 1,
                48 => 1,
                52 => 1,
                56 => 1,
                61 => 1,
                // A multi-catch: spaces around the |, and the | at a line end.
                84 => 1,
                87 => 1,
                // A | that only a comment follows on its line, with a space before it and without.
                95 => 1,
                97 => 1,
                // Inside a DNF type's parentheses: a constant's type, a property's, doc types, a parameter's and a
                // return type.
                104 => 1,
                105 => 1,
                110 => 1,
                111 => 1,
                113 => 2,
                115 => 2,
            ];
        }

        // The checks on null.
        if ($testFile === 'CompoundTypeUnitTest.4.inc') {
            // Doc types: null first, spaces, null first in a longer union, inside a generic, and in @var. Then a
            // generic form beside its base type.
            return [15 => 1, 16 => 1, 17 => 1, 18 => 1, 22 => 1, 29 => 1, 30 => 1, 31 => 1, 32 => 1];
        }

        if ($testFile === 'CompoundTypeUnitTest.6.inc') {
            // Joined, with joinSplitTypes: a property's type, a parameter's, and doc types split before and after a |,
            // after a comma, and in a shape. Then a shape with a comma at the end, and one with a callable. Then the
            // lines of a split type: two types on one, a | at the end of one, and a split group.
            return [
                17 => 1,
                21 => 1,
                29 => 1,
                33 => 1,
                43 => 1,
                45 => 1,
                47 => 1,
                69 => 1,
                73 => 1,
                83 => 1,
                85 => 1,
                87 => 1,
            ];
        }

        if ($testFile === 'CompoundTypeUnitTest.5.inc') {
            return [
                // Not sorted: a union, a DNF group and a multi-catch.
                7 => 2,
                11 => 1,
                // Doc types: not sorted, repeated, and redundant (and not sorted).
                16 => 1,
                17 => 1,
                18 => 2,
                19 => 2,
                // A name repeated in another case, and null beside mixed.
                30 => 1,
                37 => 1,
                38 => 1,
                // Not sorted: with a callable in parentheses, a nested type, null first in a return type, and a member
                // with a comment in it.
                46 => 1,
                47 => 2,
                48 => 1,
                49 => 1,
                // DNF groups, in doc types and a native one.
                58 => 1,
                59 => 2,
                61 => 1,
                // null not first, in a native type and a doc type.
                69 => 1,
                71 => 1,
                // Not sorted: a multi-catch with no variable.
                85 => 1,
            ];
        }

        if ($testFile === 'CompoundTypeUnitTest.3.inc') {
            return [
                // null first in a DNF type, and in the middle of one.
                14 => 2,
                // null first in a union of two.
                19 => 1,
                // null in the middle of a union of three.
                24 => 1,
                // A DNF property type.
                31 => 1,
                // Typed constants.
                35 => 1,
                36 => 1,
                // set hook parameters.
                42 => 1,
                54 => 1,
                // A split type, and one with a comment, reported but not fixed.
                68 => 1,
                75 => 1,
                // An arrow function's parameter.
                81 => 1,
                // null before static in a return type.
                95 => 1,
                // Static properties: null first, in the middle, and first in a DNF type.
                115 => 1,
                116 => 1,
                118 => 1,
            ];
        }

        return self::splitTypeErrors();
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'CompoundTypeUnitTest.4.inc') {
            // ?T in doc types.
            return [15 => 1, 18 => 1, 22 => 1];
        }

        if ($testFile === 'CompoundTypeUnitTest.5.inc') {
            // ?T for null|int in a callable's return type.
            return [48 => 1];
        }

        if ($testFile !== 'CompoundTypeUnitTest.3.inc') {
            return [];
        }

        return [
            // ?T for null|int.
            19 => 1,
            // ?T in a typed constant, and in a set hook's parameter.
            34 => 1,
            35 => 1,
            42 => 1,
            48 => 1,
            // ?T in a property, a promoted parameter, parameters and a static return type.
            86 => 1,
            88 => 1,
            90 => 3,
            95 => 1,
            // ?T in a closure and an arrow function.
            107 => 2,
            110 => 2,
            // ?T in a static property.
            117 => 1,
        ];
    }

    /**
     * Returns the lines where errors should occur in the first file, on the lines of a split type.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function splitTypeErrors(): array
    {
        return [
            // Two types of a union on one line.
            28 => 1,
            // A DNF type's intersection split across lines.
            35 => 1,
            // Two types of an intersection on one line.
            40 => 1,
            // Two union segments on one line.
            44 => 1,
            // Two types on one line in a set hook's parameter type.
            61 => 1,
            // Two union segments on one line, with a type that starts with a DNF group.
            107 => 1,
            110 => 1,
            // An intersection split inside the first group, or a later one.
            116 => 1,
            120 => 1,
            // Two types on the first line of a half-split property type.
            133 => 1,
            // A property's and a constant's type lines, level with the type's line, and indented too far.
            144 => 1,
            147 => 1,
            // A parameter's type lines, indented too little and too far, and a promoted one's, level with its line.
            167 => 1,
            169 => 1,
            171 => 1,
            // A catch's type line indented too far.
            177 => 1,
            // A return type's line, level with its function.
            184 => 1,
            // A | at the end of a line.
            192 => 1,
        ];
    }
}
