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
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'MultiLineFunctionDeclarationUnitTest.2.inc') {
            // With the indent set to 2: two parameters indented 6, each reported as Indent and ParameterIndent.
            return [6 => 2, 7 => 2];
        }

        if ($testFile === 'MultiLineFunctionDeclarationUnitTest.3.inc') {
            // Code after the brace, past a comment, and two parameters on a line of a split list, but not a comment
            // alone, or a list on one line beside it.
            return [38 => 1, 42 => 1];
        }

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
            // A blank line after a comment that ends the opening parenthesis's line. The parent's EmptyLine, which
            // the Jumbo ruleset excludes, reports it too.
            119 => 2,
            127 => 2,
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
