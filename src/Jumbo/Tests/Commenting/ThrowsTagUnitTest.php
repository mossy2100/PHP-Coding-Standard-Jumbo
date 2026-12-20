<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.ThrowsTag sniff.
 */
class ThrowsTagUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // No tag, a tag for one of two exceptions, one for a class whose name ends the same way, and no tag for an
            // exception whose class isn't known.
            124 => 1,
            134 => 1,
            148 => 1,
            156 => 1,
            // Both types a catch rethrows, and a throw in an anonymous class's arguments, then an exception that the
            // catch doesn't catch, and a docblock with @inheritDoc and another tag.
            164 => 3,
            181 => 2,
            201 => 1,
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
