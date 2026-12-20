<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Arrays;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Arrays\SingleLineArrayWhitespaceSniff as SlevomatSniff;

/**
 * Disallows a space inside a single-line array's brackets, as every example in PER Coding Style 3.1 is written.
 *
 * The parent tells PHP_CodeSniffer to skip to the end of a multi-line array, so it never checks an array nested in one.
 * This sniff checks every array. NormalizedArrays.Arrays.ArrayBraceSpacing does too, but not a destructuring list.
 */
class SingleLineArrayWhitespaceSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPointer The position of the array keyword or the opening bracket.
     * @return int The position of the next token to check, which is the one after this.
     */
    public function process(File $phpcsFile, int $stackPointer): int
    {
        parent::process($phpcsFile, $stackPointer);

        return $stackPointer + 1;
    }
}
