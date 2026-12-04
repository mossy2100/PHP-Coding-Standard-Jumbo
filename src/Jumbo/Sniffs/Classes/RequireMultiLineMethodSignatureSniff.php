<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Classes\RequireMultiLineMethodSignatureSniff as SlevomatSniff;

/**
 * Requires a method signature longer than the line length to be split, one parameter per line.
 *
 * SlevomatCodingStandard.Classes.RequireMultiLineMethodSignature splits a signature at least minLineLength long, the
 * first length that's too long. This sniff takes the line length itself, as maxLineLength, as every other sniff that
 * checks or wraps long lines does, so one maxLineLength set on the whole standard changes them all. It sets
 * minLineLength to one more before the parent checks a method, and leaves everything else to the parent. A ruleset
 * can't, as XML has no arithmetic.
 *
 * With minParametersCount set, the parent splits by the number of parameters instead, and minLineLength is cleared, as
 * the parent allows only one of the two.
 */
class RequireMultiLineMethodSignatureSniff extends SlevomatSniff
{
    /**
     * The line length: a signature longer than this is split.
     */
    public int $maxLineLength = 120;

    /**
     * Processes this test, when one of its tokens is encountered, with one more than maxLineLength as the parent's
     * minLineLength.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $methodPointer The position of the function keyword.
     */
    public function process(File $phpcsFile, int $methodPointer): void
    {
        $this->minLineLength = $this->minParametersCount === null ? $this->maxLineLength + 1 : null;

        parent::process($phpcsFile, $methodPointer);
    }
}
