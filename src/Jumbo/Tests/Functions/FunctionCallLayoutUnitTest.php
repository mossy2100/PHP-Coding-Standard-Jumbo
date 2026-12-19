<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.FunctionCallLayout sniff.
 */
class FunctionCallLayoutUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A space before the parentheses of clone(), and just inside them.
            22 => 3,
            // Spaces just inside the parentheses.
            25 => 2,
            26 => 2,
            // The first argument on the opening line.
            29 => 1,
            // Two arguments on one line.
            33 => 1,
            // Indented twice.
            36 => 1,
            // A comment before the parentheses, reported with no fix.
            77 => 1,
            78 => 1,
            // A heredoc and a nowdoc argument, indented wrongly.
            83 => 1,
            88 => 1,
            // An argument on a new line after a closure or a match split over lines, with the closing parenthesis
            // after it, then on a line of its own.
            95 => 1,
            97 => 1,
            98 => 2,
            99 => 1,
            101 => 1,
            // A blank line after a comment that ends the opening parenthesis's line.
            111 => 1,
            116 => 1,
            // A comment before the first argument, on a line indented too little, then too far.
            146 => 1,
            150 => 1,
            // Two arguments on one line, with a comment between them.
            157 => 1,
            160 => 1,
            162 => 1,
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
