<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.RequireDocBlock sniff.
 */
class RequireDocBlockUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A class, its constant, property and method, an interface and its method, a trait, an enum, a function and
            // a global constant, with no docblock.
            64 => 1,
            66 => 1,
            68 => 1,
            70 => 1,
            73 => 1,
            75 => 1,
            78 => 1,
            82 => 1,
            86 => 1,
            88 => 1,
            // Overrides, fixed: a redeclared property, an overriding method, an interface's method, and a method with
            // #[\Override].
            114 => 1,
            116 => 1,
            121 => 1,
            127 => 1,
            // One that redeclares a promoted property.
            146 => 1,
            // A private property, which overrides nothing, and methods with an annotation, a comment after an attribute
            // and a block comment above them, after a property.
            154 => 1,
            157 => 1,
            163 => 1,
            165 => 1,
            169 => 1,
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
