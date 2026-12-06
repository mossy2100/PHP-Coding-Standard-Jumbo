<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.FileHeader sniff.
 */
class FileHeaderUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'FileHeaderUnitTest.5.inc') {
            // A statement after a block declare, where section 3 wants a blank line.
            return [6 => 1];
        }

        $belowFirstLine = ['FileHeaderUnitTest.8.inc', 'FileHeaderUnitTest.9.inc', 'FileHeaderUnitTest.23.inc'];
        if (in_array($testFile, $belowFirstLine, true)) {
            // A file with markup, declaring strict types below the first line. File 23 sets strict_types to 0, and
            // file 24 has that on the first line, so nothing is reported.
            return [3 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.33.inc') {
            // The same, in a declare statement after another one. The fix keeps the blank line after the other one.
            return [4 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.19.inc' || $testFile === 'FileHeaderUnitTest.20.inc') {
            // The same, after a shebang line. File 21 has the declaration on the second line, and file 22 has a
            // shebang line and no markup, so nothing is reported.
            return [4 => 1];
        }

        $inLaterBlock = [
            // In a PHP block after one that holds only a comment: all the block holds, so the block goes.
            'FileHeaderUnitTest.41.inc' => [8 => 1],
            // The same, with the rest of the header in the block.
            'FileHeaderUnitTest.42.inc' => [4 => 1],
            // With another directive, which stays where it is, after another declare statement.
            'FileHeaderUnitTest.43.inc' => [4 => 1],
            // With a comment inside the parentheses, which isn't fixed.
            'FileHeaderUnitTest.44.inc' => [3 => 1],
            // In a later block, after a shebang line, with strict_types set to 0.
            'FileHeaderUnitTest.45.inc' => [3 => 1],
            // After another declare statement between PHP tags on the first line.
            'FileHeaderUnitTest.46.inc' => [2 => 1],
            // On the first line, but not between its own PHP tags.
            'FileHeaderUnitTest.47.inc' => [1 => 1],
        ];
        if (isset($inLaterBlock[$testFile])) {
            // A file with markup, declaring strict types below the first line. File 48 has it on the first line with
            // another directive, so nothing is reported.
            return $inLaterBlock[$testFile];
        }

        $inNextBlock = [
            // A declare statement before the file docblock, and a function import before a class import.
            'FileHeaderUnitTest.49.inc' => [6 => 1, 14 => 1],
            // No blank line after the tag or between the blocks.
            'FileHeaderUnitTest.50.inc' => [2 => 1, 5 => 1, 6 => 1, 7 => 1, 8 => 1, 9 => 1],
            // No blank line after the header's last block, before the closing tag.
            'FileHeaderUnitTest.54.inc' => [4 => 1],
        ];
        if (isset($inNextBlock[$testFile])) {
            // A file with markup that starts with the first-line declaration, whose header is in the next PHP block,
            // and is checked as a PHP file's is. File 51 has it in order, with one blank line between its blocks. In
            // file 52 the block has only code, so no header, and in file 53 its tag shares its line. Nothing is
            // reported in those.
            return $inNextBlock[$testFile];
        }

        if ($testFile === 'FileHeaderUnitTest.7.inc') {
            // No blank line after a use statement with several imports.
            return [7 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.13.inc' || $testFile === 'FileHeaderUnitTest.14.inc') {
            // An import after the rest of the code, in a PHP file and in a file with markup. File 15 has a closure's
            // and a trait's use, and a second namespace with its own imports, so nothing is reported.
            return $testFile === 'FileHeaderUnitTest.13.inc' ? [7 => 1] : [9 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.12.inc' || $testFile === 'FileHeaderUnitTest.18.inc') {
            // An import in a file that starts with markup, so it can't be at the top of the file. The rest of the
            // header in file 12 isn't checked.
            return [4 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.25.inc') {
            // An import after markup, in a file with a declare statement between PHP tags on the first line. File 26
            // has its imports in the next PHP block, before any markup, so nothing is reported.
            return [5 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.27.inc') {
            // The same kind of file, with an import after code in the next PHP block, before any markup.
            return [8 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.28.inc') {
            // The same kind of file, with an import after a <?= block, in the PHP block after it.
            return [5 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.31.inc') {
            // A blank line in the file docblock, empty and only spaces. A line with a star, and a blank line in a class
            // docblock, aren't reported.
            return [5 => 1, 8 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.32.inc') {
            // A blank line in a file docblock with no stars, which isn't fixed.
            return [5 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.30.inc') {
            // A comment at the end of a block's last line, with no blank line after it, or two. File 29 has a comment
            // at the end of every block, each with one blank line after it, so nothing is reported.
            return [3 => 1, 4 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.2.inc') {
            // A blank line between a declare statement and a block declare.
            return [3 => 1];
        }

        if ($testFile === 'FileHeaderUnitTest.39.inc') {
            // A docblock with a description after a declare statement, before code that isn't a declaration, is the
            // file docblock out of order.
            return [5 => 1, 7 => 1];
        }

        if ($testFile !== 'FileHeaderUnitTest.1.inc') {
            // The other files use a declare statement between PHP tags on the first line, which is allowed, with a
            // comment in file 34, several imports in one use statement, or markup with no declare statement, or start
            // with markup, so have no file header. Files 16 and 17 are templates whose only PHP tag shares the first
            // line with a statement or a docblock, which section 3 allows in a file with markup. Files 35 and 36 have
            // a docblock on a global constant, after the imports and straight after the opening tag, which isn't the
            // file docblock. Nor is one on a variable, in file 38, or one with only a tool's annotations, before code
            // in file 37 and before an import in file 40, where a comment before an import doesn't start a block.
            return [];
        }

        return [
            // An ordinary header with no blank lines, which the parent still checks.
            1 => 1,
            2 => 1,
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
