<?php

declare(strict_types=1);

namespace Jumbo\Tests\ControlStructures;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.ControlStructures.ControlStructureEmptyStatement sniff.
 */
class ControlStructureEmptyStatementUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A while, for, foreach and if with no body.
            38 => 1,
            39 => 1,
            40 => 1,
            41 => 1,
            // An elseif with no body.
            45 => 1,
            // An else with no body, without and with a space.
            49 => 1,
            53 => 1,
            // An else with a comment before the semicolon: not fixable.
            57 => 1,
            // An else that another one follows: not fixable.
            61 => 1,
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
