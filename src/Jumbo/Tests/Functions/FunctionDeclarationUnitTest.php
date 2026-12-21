<?php

declare(strict_types=1);

namespace Jumbo\Tests\Functions;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Functions.FunctionDeclaration sniff.
 */
class FunctionDeclarationUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'FunctionDeclarationUnitTest.2.inc') {
            // With the indent set to 2: two parameters indented 6, each reported as Indent and ParameterIndent.
            return [7 => 2, 8 => 2];
        }

        if ($testFile === 'FunctionDeclarationUnitTest.4.inc') {
            // Split signatures that fit on one line: functions, closures, methods, and an arrow function. Then a
            // function whose line is 120 characters, without its `{`, and a method whose line is 120 characters, with
            // its empty body.
            return array_fill_keys([52, 57, 63, 67, 72, 77, 84, 92, 97, 101, 106, 121], 1);
        }

        if ($testFile === 'FunctionDeclarationUnitTest.5.inc' || $testFile === 'FunctionDeclarationUnitTest.6.inc') {
            // Only signatures that are too long, which are warnings.
            return [];
        }

        if ($testFile === 'FunctionDeclarationUnitTest.3.inc') {
            // Code after the brace, past a comment, and two parameters on a line of a split list, but not a comment
            // alone, or a list on one line beside it.
            return [41 => 1, 45 => 1];
        }

        return [
            // A non-empty single-line declaration.
            25 => 1,
            // A multi-line declaration with its brace on the next line.
            33 => 1,
            // Arrow functions: the first parameter on the opening line, two parameters on one line, a double indent,
            // and the closing parenthesis after the last parameter. The double indent is reported twice here, by the
            // parent's Indent, which the ruleset excludes, and by ParameterIndent.
            44 => 1,
            48 => 1,
            51 => 2,
            55 => 1,
            // A parameter indented too far, after a valid one-line promoted hook: Indent and ParameterIndent.
            74 => 2,
            // A closure's use on the line after the closing parenthesis, the last with a comment in the way.
            84 => 1,
            89 => 1,
            97 => 1,
            // A parameter list split only by an attribute, which the parent read as a single-line declaration.
            102 => 1,
            103 => 1,
            104 => 1,
            108 => 2,
            109 => 2,
            110 => 1,
            114 => 1,
            115 => 1,
            // A blank line after a comment that ends the opening parenthesis's line. The parent's EmptyLine, which
            // the Jumbo ruleset excludes, reports it too.
            122 => 2,
            130 => 2,
        ];
    }

    /**
     * Returns the lines where warnings should occur: a signature too long for one line, as the line length is a soft
     * limit.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        if ($testFile === 'FunctionDeclarationUnitTest.5.inc') {
            // At a line length of 40: a function, an abstract method, an interface method, an arrow function, items
            // with commas in them, six closures, then a comment and a promoted property's hook, not fixed, and a
            // parameter with an attribute block with commas in it.
            return [21 => 1, 27 => 1, 31 => 1, 33 => 1, 34 => 1]
                + [39 => 1, 42 => 1, 45 => 1, 48 => 1, 51 => 1, 54 => 1] + [59 => 1, 65 => 1, 71 => 1];
        }

        if ($testFile === 'FunctionDeclarationUnitTest.6.inc') {
            // With the indent set to 2: a method split with its items indented 2.
            return [8 => 1];
        }

        return [];
    }
}
