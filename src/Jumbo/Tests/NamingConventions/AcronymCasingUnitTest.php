<?php

declare(strict_types=1);

namespace Jumbo\Tests\NamingConventions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.NamingConventions.AcronymCasing sniff.
 */
class AcronymCasingUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [
            // A class, an enum and an enum case with no lower-case letter.
            54 => 1,
            56 => 1,
            58 => 1,
            // An interface and a trait with no lower-case letter.
            301 => 1,
            306 => 1,
            // Classes, interfaces, traits, enums, enum cases and enum constants.
            76 => 1,
            78 => 1,
            80 => 1,
            82 => 1,
            84 => 1,
            86 => 1,
            88 => 1,
            89 => 1,
            90 => 1,
            // Functions and methods.
            97 => 1,
            99 => 1,
            101 => 1,
            103 => 1,
            106 => 1,
            108 => 1,
            110 => 1,
            // Namespaces, properties, parameters and variables.
            134 => 1,
            136 => 1,
            140 => 1,
            142 => 1,
            144 => 2,
            146 => 2,
            148 => 2,
            149 => 1,
            154 => 1,
            // Import aliases.
            182 => 1,
            183 => 1,
            184 => 2,
            185 => 2,
            // Names that excludedNames doesn't cover.
            197 => 1,
            199 => 1,
            211 => 1,
            // Acronyms that end before the last capital of a run.
            218 => 1,
            220 => 1,
            222 => 1,
            224 => 1,
            // Capitals with digits among them, or next to a digit or an underscore.
            232 => 1,
            234 => 1,
            236 => 1,
            238 => 1,
            240 => 1,
            // Trait aliases.
            251 => 1,
            252 => 1,
            253 => 1,
            254 => 1,
            // A trait alias in an anonymous class in a call, and a foreach's variable, not its `as`.
            293 => 1,
            297 => 1,
            // An acronym before or after digits, and digits among capitals.
            312 => 1,
            313 => 1,
            314 => 1,
            315 => 1,
            318 => 1,
            319 => 1,
            // A property with hooks, a hook's parameter, an arrow function's parameter, and a caught exception.
            332 => 1,
            333 => 1,
            334 => 1,
            339 => 2,
            343 => 1,
        ];
    }
}
