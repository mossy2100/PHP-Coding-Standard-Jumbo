<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\CommentHelper;
use SlevomatCodingStandard\Sniffs\Commenting\EmptyCommentSniff as SlevomatSniff;

/**
 * Disallows an empty comment, apart from a line of stars.
 *
 * This extends SlevomatCodingStandard.Commenting.EmptyComment, which has two fixes that lose something:
 *
 * - It takes a line of stars for an empty comment, and deletes it, as from a heading with one above and below it. So
 *   this sniff skips a block comment on one line with a star between its markers. `/** *\/` and `/***\/` are still
 *   empty.
 * - It deletes a comment that's the only thing between two words, which joins them, as in `return/**\/9`. So this sniff
 *   fixes a comment with code straight after it, and leaves a space if there's none before it.
 *
 * Everything else is left to the parent.
 */
class EmptyCommentSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $commentStartPointer The position of the comment's first token.
     */
    public function process(File $phpcsFile, int $commentStartPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $end = CommentHelper::getCommentEndPointer($phpcsFile, $commentStartPointer);
        $content = $end === null
            ? ''
            : $phpcsFile->getTokensAsString($commentStartPointer, $end - $commentStartPointer + 1);
        if ($end === null || preg_match('~^/\*[\s*]*\*/$~', $content) !== 1) {
            parent::process($phpcsFile, $commentStartPointer);

            return;
        }

        $isOneLine = $tokens[$commentStartPointer]['line'] === $tokens[$end]['line'];
        if ($isOneLine && preg_match('~^/\*\*?\s*\*/$~', $content) !== 1) {
            return;
        }

        if (!isset($tokens[$end + 1]) || $tokens[$end + 1]['code'] === T_WHITESPACE) {
            parent::process($phpcsFile, $commentStartPointer);

            return;
        }

        if (!$phpcsFile->addFixableError('Empty comment', $commentStartPointer, self::CODE_EMPTY_COMMENT)) {
            return;
        }

        $isSpaced = preg_match('/\s$/', $tokens[$commentStartPointer - 1]['content']) === 1;
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($commentStartPointer, $isSpaced ? '' : ' ');
        for ($i = $commentStartPointer + 1; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
