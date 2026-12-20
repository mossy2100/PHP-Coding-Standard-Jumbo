<?php

declare(strict_types=1);

namespace Jumbo\Tests\Formatting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Formatting.DisallowMultipleStatements sniff.
 */
class DisallowMultipleStatementsUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // Two statements.
            26 => 1,
            // Two statements in a hook body.
            31 => 1,
            // A short hook body, then a bodiless operation.
            34 => 1,
            // A second statement that ends on a later line, or has no semicolon.
            50 => 1,
            54 => 1,
            58 => 1,
            // The same, with a comment after the first statement.
            63 => 1,
            // A loop after a statement, with its body on later lines, and on the same one.
            88 => 1,
            92 => 1,
            // A comment between two statements.
            95 => 1,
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
