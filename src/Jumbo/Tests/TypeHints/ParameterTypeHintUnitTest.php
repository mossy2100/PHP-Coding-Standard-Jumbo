<?php

declare(strict_types=1);

namespace Jumbo\Tests\TypeHints;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.TypeHints.ParameterTypeHint sniff.
 */
class ParameterTypeHintUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // The parent's check, outside a constructor with a promoted hook.
            15 => 1,
            23 => 1,
            33 => 1,
            40 => 1,
            47 => 1,
            57 => 1,
            68 => 1,
            // Not fixed: doc types PHP rejects as native ones.
            85 => 1,
            91 => 2,
            100 => 4,
            // Fixed.
            107 => 2,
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
