<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.AssignmentPlacement sniff.
 */
class AssignmentPlacementUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return match ($testFile) {
            // InExpression, for an assignment to a property after &&, and for a chain in a closure in an if.
            'AssignmentPlacementUnitTest.1.inc' => [71 => 1, 93 => 1],
            // InExpression: fixed, then not fixed.
            'AssignmentPlacementUnitTest.2.inc'
                => [11 => 1, 12 => 2, 13 => 1, 14 => 1] + [20 => 1, 21 => 1, 22 => 1, 23 => 1, 24 => 1, 28 => 1]
                    // After a label, then in a for loop.
                    + [33 => 1, 36 => 1, 39 => 1]
                    // A variable assigned to twice.
                    + [42 => 1, 43 => 2],
            // InStatement: fixed, with InExpression for the chain on line 15, then not fixed.
            'AssignmentPlacementUnitTest.3.inc' => [6 => 1, 7 => 1, 8 => 1, 9 => 1, 10 => 1, 12 => 1, 15 => 2]
                + [22 => 1, 23 => 1, 24 => 1, 25 => 1, 26 => 1, 27 => 1, 49 => 1]
                // In a property hook, with InExpression on the first two lines.
                + [57 => 1, 58 => 1, 64 => 1],
            default => [],
        };
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        return match ($testFile) {
            // InCondition: fixed, then not fixed, with InWhileCondition on line 39.
            'AssignmentPlacementUnitTest.1.inc' => [11 => 1, 13 => 1, 17 => 1, 21 => 1, 26 => 1, 30 => 1, 34 => 1]
                + [39 => 1, 42 => 1, 44 => 1, 47 => 1, 51 => 1, 53 => 1, 55 => 1, 57 => 1, 59 => 1, 61 => 1]
                // Not fixed, then fixed.
                + [67 => 1, 69 => 1, 71 => 1, 74 => 1, 76 => 2, 78 => 1, 80 => 1, 84 => 1, 86 => 1]
                // To a property, with InWhileCondition on the last line.
                + [106 => 1, 108 => 1, 110 => 1, 112 => 1],
            // InWhileCondition, and two InCondition in an if.
            'AssignmentPlacementUnitTest.2.inc' => [7 => 1, 25 => 2],
            default => [],
        };
    }
}
