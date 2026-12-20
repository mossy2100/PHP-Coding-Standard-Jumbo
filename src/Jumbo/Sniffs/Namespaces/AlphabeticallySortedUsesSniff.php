<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use Jumbo\Helpers\ImportHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\UseStatementHelper;
use SlevomatCodingStandard\Sniffs\Namespaces\AlphabeticallySortedUsesSniff as SlevomatSniff;

/**
 * Requires `use` statements in alphabetical order, without a fix that loses a comment or code.
 *
 * The parent's fix deletes everything from the first import to the last, and writes the imports again, with only the
 * comment on the lines just before each. So a comment in an import, or with a blank line after it, was deleted, as was
 * any code between two imports, and a comment at the end of an import's line moved to the next import. This sniff
 * reports the order without a fix where there's one of those. Everything else is left to the parent.
 */
class AlphabeticallySortedUsesSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openTagPointer The position of the open tag.
     */
    public function process(File $phpcsFile, int $openTagPointer): void
    {
        $isSortable = true;
        $lines = [];
        foreach (UseStatementHelper::getFileUseStatements($phpcsFile) as $useStatements) {
            $pointers = [];
            foreach ($useStatements as $useStatement) {
                $pointers[] = $useStatement->getPointer();
                $lines[] = $phpcsFile->getTokens()[$useStatement->getPointer()]['line'];
            }

            $isSortable = $isSortable && self::canSort($phpcsFile, $pointers);
        }

        $process = fn(File $file) => parent::process($file, $openTagPointer);
        if ($isSortable) {
            $process($phpcsFile);
        } else {
            UnfixableMessageHelper::processWithoutFixing($phpcsFile, $process, $lines, self::CODE_INCORRECT_ORDER);
        }
    }

    /**
     * Check whether the parent can sort a block of imports with nothing lost: each comment is on the lines just before
     * an import, and there's nothing else between two of them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<int> $pointers The position of each import's `use` keyword.
     * @return bool True if it can.
     */
    private static function canSort(File $phpcsFile, array $pointers): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previousEnd = null;
        foreach ($pointers as $pointer) {
            $end = $phpcsFile->findNext(T_SEMICOLON, $pointer);
            if ($end === false || ImportHelper::hasComment($phpcsFile, $pointer)) {
                return false;
            }

            $line = $tokens[$end]['line'];
            $after = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
            $isLineEnd = $after === false || $tokens[$after]['line'] !== $line || in_array($after, $pointers, true);
            $canMoveComment = self::canMoveComment($phpcsFile, $pointer, $previousEnd);
            if (!$isLineEnd || !$canMoveComment) {
                return false;
            }

            $previousEnd = $end;
        }

        return true;
    }

    /**
     * Check whether the parent moves what's between two imports, if anything, with the second: one comment, on lines of
     * its own, with no blank line after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the second import's `use` keyword.
     * @param ?int $previousEnd The position of the first one's `;`, or null if the second is the first in the block.
     * @return bool True if it does.
     */
    private static function canMoveComment(File $phpcsFile, int $pointer, ?int $previousEnd): bool
    {
        $tokens = $phpcsFile->getTokens();
        $nextLine = $tokens[$pointer]['line'];
        $ptr = $pointer;
        while (true) {
            $ptr = $phpcsFile->findPrevious(T_WHITESPACE, $ptr - 1, $previousEnd, true);
            if ($ptr === false || $ptr === $previousEnd) {
                return true;
            }

            $code = $tokens[$ptr]['code'];
            $opener = $tokens[$ptr]['comment_opener'] ?? null;
            $isDocBlock = $code === T_DOC_COMMENT_CLOSE_TAG && is_int($opener);
            if (!$isDocBlock && $code !== T_COMMENT) {
                // What's before the first import stays there.
                return $previousEnd === null;
            }

            // A comment further from the import, or one before a docblock, isn't moved with it.
            $isNext = $tokens[$ptr]['line'] === $nextLine - 1;
            if (!$isNext || ($isDocBlock && $nextLine !== $tokens[$pointer]['line'])) {
                return $previousEnd === null && $tokens[$ptr]['line'] !== $tokens[$pointer]['line']
                    && $tokens[$pointer]['column'] === 1;
            }

            $start = $isDocBlock ? $opener : $ptr;
            $before = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
            if ($before !== false && $tokens[$before]['line'] === $tokens[$start]['line']) {
                return false;
            }

            $ptr = $start;
            $nextLine = $isDocBlock ? -1 : $tokens[$start]['line'];
        }
    }
}
