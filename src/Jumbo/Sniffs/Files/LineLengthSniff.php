<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\Files\LineLengthSniff as GenericSniff;

/**
 * Reports a line longer than the line length, and one longer than the recommended length.
 *
 * Generic.Files.LineLength calls the line length absoluteLineLimit. This sniff calls it maxLineLength, as every other
 * sniff that checks or wraps long lines does, so one maxLineLength set on the whole standard changes them all. It
 * copies maxLineLength into absoluteLineLimit before the parent checks a file, and leaves everything else to the
 * parent.
 * PER Coding Style 3.1, section 2.3, says the soft limit on line length MUST be 120 characters, there MUST NOT be a
 * hard limit, and lines SHOULD NOT be longer than 80 characters. So PERCS31 turns MaxExceeded, the parent's error over
 * absoluteLineLimit, into a warning, and gives TooLong, its warning over lineLimit (80), a severity of 4.
 */
class LineLengthSniff extends GenericSniff
{
    /**
     * The line length: a line longer than this is reported as MaxExceeded.
     */
    public int $maxLineLength = 120;

    /**
     * Processes this test, when one of its tokens is encountered, with maxLineLength as the parent's absoluteLineLimit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to resume at, the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $this->absoluteLineLimit = $this->maxLineLength;

        return parent::process($phpcsFile, $stackPtr);
    }
}
