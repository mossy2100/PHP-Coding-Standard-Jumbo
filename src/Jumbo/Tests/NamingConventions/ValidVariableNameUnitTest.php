<?php

declare(strict_types=1);

namespace Jumbo\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.NamingConventions.ValidVariableName sniff.
 */
class ValidVariableNameUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Outside a class, a leading underscore isn't camelCase: a variable, a parameter, and a renamed local.
            5 => 1,
            7 => 1,
            9 => 1,
            10 => 2,
            // Inside a class, the rest of the name isn't camelCase either. The first two are renamed.
            47 => 1,
            48 => 1,
            49 => 1,
            // Renamed: locals, in a string and a heredoc, and a foreach variable.
            76 => 1,
            77 => 1,
            79 => 1,
            80 => 1,
            81 => 3,
            85 => 2,
            // Not renamed: a parameter, a global, a static, an arrow function's capture, compact(), a taken name, and
            // at file scope. A closure's own local is renamed.
            91 => 1,
            93 => 1,
            94 => 1,
            95 => 1,
            96 => 1,
            97 => 1,
            99 => 1,
            102 => 4,
            104 => 1,
            105 => 1,
            106 => 2,
            108 => 1,
            // A name starting with an acronym, an all-capitals name, and an all-capitals part, all renamed.
            126 => 1,
            127 => 1,
            128 => 1,
            130 => 3,
            // A property hook's parameter and local variable, at each use, not renamed. A promoted parameter isn't
            // reported, as it's a property, but the plain one is.
            137 => 1,
            138 => 2,
            139 => 1,
            143 => 1,
            // Not renamed: a function that calls \compact(), \extract(), or \get_defined_vars().
            151 => 1,
            158 => 1,
            161 => 1,
            166 => 1,
            // Not renamed: a function that calls extract(), get_defined_vars(), or eval(), or has a variable variable,
            // an include, include_once, require, or require_once, or an escaped `$` before the name in a string.
            173 => 1,
            179 => 1,
            185 => 1,
            191 => 1,
            197 => 1,
            203 => 1,
            209 => 1,
            215 => 1,
            221 => 1,
            223 => 1,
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
            // Constructor parameter that isn't promoted.
            23 => 1,
            // Method parameter.
            27 => 1,
            // Local variable.
            30 => 1,
            // Closure parameter, closure local, and both used.
            39 => 1,
            40 => 1,
            41 => 2,
            // Foreach variable.
            43 => 1,
            // Uses of $_methodParam, $_local and $_item.
            51 => 3,
            // Enum method parameter, and its use.
            57 => 1,
            59 => 1,
            // Trait method local.
            67 => 1,
            // A method parameter, and its use in a string.
            229 => 1,
            231 => 1,
        ];
    }
}
