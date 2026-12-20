<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Arrays;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\Arrays;

/**
 * Disallows a blank line after the opening bracket of a multi-line array, and before its closing bracket.
 *
 * PER Coding Style 3.1, section 11, says the first value MUST be on the next line, and the closing bracket MUST be on
 * the next line after the last value. A comment that ends the opening bracket's line is part of that line, so a blank
 * line after it is reported too.
 *
 * It replaces PhpCollective.Arrays.ArrayBracketSpacing, which only checks the closing bracket, and can't fix a blank
 * line after a comment. A destructuring assignment isn't an array declaration, so section 2.3 allows the blank line.
 * An empty array is left to Squiz.Arrays.ArrayDeclaration's SpaceInEmptyArray.
 */
class ArrayBracketSpacingSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_BLANK_LINE_AFTER_OPENER = 'BlankLineAfterOpener';
    public const string CODE_EXTRA_BLANK_LINE_BEFORE_CLOSER = 'ExtraBlankLineBeforeCloser';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ARRAY, T_OPEN_SHORT_ARRAY];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array keyword or the opening bracket.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // This is false for a destructuring list.
        $bounds = Arrays::getOpenClose($phpcsFile, $stackPtr);
        if ($bounds === false) {
            return;
        }

        ['opener' => $opener, 'closer' => $closer] = $bounds;
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        if ($last === false || $last === $opener) {
            return;
        }

        $afterOpener = [];
        $beforeCloser = [];
        foreach (LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true) as $blankLine) {
            if ($blankLine < $last) {
                $afterOpener[] = $blankLine;
            } else {
                $beforeCloser[] = $blankLine;
            }
        }

        $error = 'The first value of a multi-line array must be on the line after the opening bracket';
        self::report($phpcsFile, $afterOpener, $error, $opener, self::CODE_BLANK_LINE_AFTER_OPENER);
        $error = 'The closing bracket of a multi-line array must be on the line after the last value';
        self::report($phpcsFile, $beforeCloser, $error, $closer, self::CODE_EXTRA_BLANK_LINE_BEFORE_CLOSER);
    }

    /**
     * Report blank lines, if there are any, and fix them by removing them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<int> $blankLines The position of each blank line's white space.
     * @param string $error The message.
     * @param int $stackPtr The position of the bracket to report them on.
     * @param string $code The error code.
     */
    private static function report(File $phpcsFile, array $blankLines, string $error, int $stackPtr, string $code): void
    {
        if ($blankLines !== [] && $phpcsFile->addFixableError($error, $stackPtr, $code)) {
            FixerHelper::removeTokens($phpcsFile, $blankLines);
        }
    }
}
