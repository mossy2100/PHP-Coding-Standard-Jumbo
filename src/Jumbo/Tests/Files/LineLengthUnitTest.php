<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.LineLength sniff.
 *
 * The sniff checks the whole file when it reaches the open tag, before any `phpcs:set` comment, so maxLineLength can't
 * be set in an `.inc` file. RulesetPropertiesUnitTest sets it in a ruleset.
 */
class LineLengthUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Over maxLineLength, 120 by default.
            11 => 1,
            // A comment, however long its last word.
            15 => 1,
            18 => 1,
            21 => 1,
            24 => 1,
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
            // Over lineLimit, 80 by default, and within maxLineLength.
            7 => 1,
            8 => 1,
            // A comment, however long its last word.
            14 => 1,
            17 => 1,
            20 => 1,
            30 => 1,
        ];
    }
}
