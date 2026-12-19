<?php

declare(strict_types=1);

namespace Jumbo\Tests\PHP;

use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PHP.FunctionCalls sniff.
 */
class FunctionCallsUnitTest extends AbstractSniffTestCase
{
    /**
     * Set the project's lowest PHP version: 8.5 for the first fixture, for array_first() and array_last(), 7.4 for the
     * fourth, and unset for the others.
     *
     * @param string $testFile The name of the test input file.
     * @param Config $config The config data for the run.
     */
    public function setCliValues(string $testFile, Config $config): void
    {
        $version = match ($testFile) {
            'FunctionCallsUnitTest.inc' => '80500',
            'FunctionCallsUnitTest.4.inc' => '70400',
            default => null,
        };
        $config->setConfigData('php_version', $version, true);
    }

    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        // Which functions are PHP's: an imported global one, and a fully qualified call, but not one imported from
        // elsewhere or declared in the file.
        if ($testFile === 'FunctionCallsUnitTest.2.inc') {
            return [18 => 1, 19 => 1, 22 => 1, 29 => 1, 30 => 2, 31 => 1, 44 => 1];
        }

        // Outside a polyfill, but not in it.
        if ($testFile === 'FunctionCallsUnitTest.3.inc') {
            return [11 => 1];
        }

        // The modern string functions need PHP 8.0.
        if ($testFile === 'FunctionCallsUnitTest.4.inc') {
            return [];
        }

        return [
            // Casts, but not intval() with a base.
            3 => 1,
            5 => 1,
            // settype().
            6 => 1,
            7 => 1,
            // Aliases.
            8 => 1,
            9 => 1,
            // ini_set() with a dedicated function (as a statement, and not), ini_alter(), and a cookie setting.
            13 => 1,
            14 => 1,
            16 => 1,
            17 => 1,
            // strpos(), but not inside arithmetic.
            18 => 1,
            19 => 1,
            20 => 1,
            // substr() and strncmp(), but not substr() with a variable needle for an ending.
            22 => 1,
            23 => 1,
            25 => 1,
            // strlen().
            26 => 1,
            27 => 1,
            // array_push() with one value, implode(), sprintf() and printf(), but not sprintf() with a %.
            28 => 1,
            30 => 1,
            31 => 1,
            33 => 1,
            // pow().
            34 => 1,
            35 => 1,
            36 => 1,
            // call_user_func() and call_user_func_array(), but not one that changes its callable.
            37 => 1,
            38 => 1,
            39 => 1,
            40 => 1,
            // array_first() and array_last(), but not for another array.
            44 => 1,
            45 => 1,
            // Statements after a case's, default's and goto's label.
            53 => 1,
            56 => 1,
            57 => 1,
            60 => 1,
            // Casts before a tighter operator.
            62 => 1,
            63 => 1,
            64 => 1,
            65 => 1,
            // call_user_func() with a class's name and $this.
            67 => 1,
            68 => 1,
            // ini_set() with numbers.
            70 => 1,
            71 => 1,
            72 => 1,
            73 => 1,
            // Calls with a comment, and array_push() with and.
            75 => 1,
            79 => 1,
            80 => 1,
            81 => 1,
            82 => 1,
            83 => 1,
            84 => 1,
            85 => 1,
            86 => 1,
            87 => 1,
            88 => 1,
            89 => 1,
            90 => 1,
            91 => 1,
            92 => 1,
            93 => 1,
            95 => 1,
            96 => 1,
            // array_first() and array_last(), read in each way, and as an argument of a call.
            118 => 1,
            119 => 1,
            120 => 1,
            121 => 2,
            122 => 1,
            123 => 2,
            124 => 1,
            125 => 1,
            126 => 1,
            // strlen() of each kind of argument.
            128 => 1,
            129 => 1,
            130 => 1,
            131 => 1,
            132 => 1,
            133 => 1,
            134 => 1,
            135 => 1,
            138 => 1,
            140 => 5,
            146 => 2,
            148 => 1,
            150 => 3,
            155 => 1,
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
        // fopen()'s text mode.
        return $testFile === 'FunctionCallsUnitTest.inc' ? [42 => 1] : [];
    }
}
