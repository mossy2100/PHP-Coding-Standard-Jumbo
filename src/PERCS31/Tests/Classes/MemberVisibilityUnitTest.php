<?php

declare(strict_types=1);

namespace PERCS31\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for PERCS31.Classes.MemberVisibility sniff.
 */
class MemberVisibilityUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'MemberVisibilityUnitTest.1.inc') {
            // MethodMissing: a method on its own, with each other modifier, and in each kind of structure.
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
