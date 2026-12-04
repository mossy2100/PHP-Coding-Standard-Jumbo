<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.MultiLineFunctionDeclaration sniff.
 */
class MultiLineFunctionDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(): array
    {
        return [
            // A non-empty single-line declaration.
            22 => 1,
            // A multi-line declaration with its brace on the next line.
            30 => 1,
            // Arrow functions: the first parameter on the opening line, two parameters on one line, a double indent,
            // and the closing parenthesis after the last parameter. The double indent is reported twice here, by the
            // parent's Indent, which the ruleset excludes, and by ParameterIndent.
            41 => 1,
            45 => 1,
            48 => 2,
            52 => 1,
            // A parameter indented too far, after a valid one-line promoted hook: Indent and ParameterIndent.
            71 => 2,
            // A closure's use on the line after the closing parenthesis, the last with a comment in the way.
            81 => 1,
            86 => 1,
            94 => 1,
            // A parameter list split only by an attribute, which the parent read as a single-line declaration.
            99 => 1,
            100 => 1,
            101 => 1,
            105 => 2,
            106 => 2,
            107 => 1,
            111 => 1,
            112 => 1,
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
