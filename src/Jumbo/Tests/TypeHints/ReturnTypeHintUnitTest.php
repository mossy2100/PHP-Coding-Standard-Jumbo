<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.ReturnTypeHint sniff.
 */
class ReturnTypeHintUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // The parent's checks, outside a miscased constructor, destructor or __clone: a method with no return type,
            // and a closure with no void return type. A named function with no void return type is reported under the
            // parent's own name, SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint, which a sniff
            // test doesn't see, so it's in RulesetUnitTest, with the miscased constructor.
            26 => 1,
            32 => 1,
            39 => 1,
            47 => 1,
            // A bare return; and a return with a value.
            83 => 1,
            95 => 1,
            113 => 1,
            139 => 1,
            160 => 1,
            165 => 1,
            // An empty closure with a by-reference use variable, which can't be an arrow function.
            172 => 1,
            // Not fixed: doc types PHP rejects as native ones.
            179 => 1,
            187 => 1,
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
