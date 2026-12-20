<?php

declare(strict_types=1);

namespace Jumbo\Tests\PhpUnit;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.PhpUnit.RequireDedicatedAssertions sniff.
 */
class RequireDedicatedAssertionsUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // assertSame() with null.
            26 => 1,
            // assertTrue() and assertFalse() of checks, through $this, self and static, with a message, two arguments,
            // a fully qualified function, and is_nan().
            27 => 1,
            28 => 1,
            29 => 1,
            30 => 1,
            31 => 1,
            32 => 1,
            33 => 1,
            // assertSame() with true and false, through self and static, with a message, over several lines, with a
            // comment, which isn't fixed, and with a check, which is fixed twice.
            34 => 1,
            35 => 1,
            36 => 1,
            40 => 1,
            41 => 1,
            // A comment after the first argument's comma, and one after a check's name, which aren't fixed.
            42 => 1,
            46 => 1,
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
