<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Whitespaces\DuplicateSpacesSniff as SlevomatSniff;

/**
 * Disallows a run of spaces in code, with an option to allow one before a comment after code.
 *
 * SlevomatCodingStandard.Whitespaces.DuplicateSpaces reports the spaces that line up comments after lines of different
 * lengths, as in `$count = 10;    // Items seen.`, and has no setting to allow them. This adds one,
 * `ignoreSpacesBeforeComment`, off by default like the parent's other `ignore*` properties. With it on, the whitespace
 * between code and a `//`, `#` or block comment after it on the same line isn't checked. Everything else is left to the
 * parent.
 *
 * Jumbo turns it on, as comments after code may be lined up in a column. Jumbo.Commenting.TrailingComment still
 * requires at least one space there.
 */
class DuplicateSpacesSniff extends SlevomatSniff
{
    /**
     * Whether to allow a run of spaces between code and a comment after it on the same line.
     */
    public bool $ignoreSpacesBeforeComment = false;

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $whitespacePointer The position of the whitespace.
     */
    public function process(File $phpcsFile, int $whitespacePointer): void
    {
        if ($this->ignoreSpacesBeforeComment && self::isBeforeTrailingComment($phpcsFile, $whitespacePointer)) {
            return;
        }

        parent::process($phpcsFile, $whitespacePointer);
    }

    /**
     * Check whether whitespace is between code and a comment after it on the same line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $whitespacePointer The position of the whitespace.
     * @return bool True if it is.
     */
    private static function isBeforeTrailingComment(File $phpcsFile, int $whitespacePointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $whitespacePointer + 1;
        if (
            $tokens[$whitespacePointer]['code'] !== T_WHITESPACE || !isset($tokens[$next])
            || $tokens[$next]['code'] !== T_COMMENT || $tokens[$next]['line'] !== $tokens[$whitespacePointer]['line']
        ) {
            return false;
        }

        $previous = $whitespacePointer - 1;

        return isset($tokens[$previous]) && $tokens[$previous]['line'] === $tokens[$whitespacePointer]['line'];
    }
}
