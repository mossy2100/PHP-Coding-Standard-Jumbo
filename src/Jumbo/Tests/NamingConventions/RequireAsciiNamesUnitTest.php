<?php

declare(strict_types=1);

namespace Jumbo\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.NamingConventions.RequireAsciiNames sniff.
 */
class RequireAsciiNamesUnitTest extends AbstractSniffTestCase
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
            // A look-alike letter in a qualified namespace name.
            'RequireAsciiNamesUnitTest.2.inc' => [4 => 1],
            // A namespace, import aliases (class, function, constant), an interface, an enum, its case and constant,
            // a class, a trait method alias, a class constant, a property, a promoted parameter, a method and a
            // parameter, a variable once in a method and once in a closure's `use`, not in an arrow function, a
            // function, a label, a variable in a function, a global constant, a `define()` name, and a variable at
            // file scope, once.
            'RequireAsciiNamesUnitTest.3.inc' => [
                4 => 1,
                6 => 1,
                7 => 1,
                8 => 1,
                10 => 1,
                12 => 1,
                15 => 1,
                17 => 1,
                25 => 1,
                28 => 1,
                31 => 1,
                33 => 1,
                35 => 1,
                37 => 2,
                39 => 1,
                42 => 1,
                50 => 1,
                52 => 1,
                53 => 1,
                56 => 1,
                57 => 1,
                58 => 1,
                // A hook's parameter and local variable.
                65 => 1,
                66 => 1,
            ],
            default => [],
        };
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
