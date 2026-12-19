<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PhpCollective\Sniffs\ControlStructures\UnneededElseSniff as PhpCollectiveSniff;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;

/**
 * Disallows an `else` or `elseif` after branches that all exit, only taking a branch as exiting when its last statement
 * starts with `return`, `throw`, `exit`, `die`, `continue`, or `break`.
 *
 * The parent takes a branch as exiting when one of those keywords is anywhere in its last statement, as in
 * `$b = $c ?: exit(1);`, which only exits when `$c` is empty. Its fix then makes the `else` branch always run.
 */
class UnneededElseSniff extends PhpCollectiveSniff
{
    /**
     * Check whether every branch before an `else` or `elseif` ends with a statement that exits.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `else` or `elseif`.
     * @return bool True if they all do.
     */
    protected function allPrecedingBranchesHaveEarlyExits(File $phpcsFile, int $stackPtr): bool
    {
        if (!parent::allPrecedingBranchesHaveEarlyExits($phpcsFile, $stackPtr)) {
            return false;
        }

        // The parent has checked that each branch is braced, and ends with a `;`.
        $tokens = $phpcsFile->getTokens();
        $exits = [T_RETURN, T_THROW, T_EXIT, T_CONTINUE, T_BREAK];
        $current = $stackPtr;
        do {
            $closer = (int) $phpcsFile->findPrevious(T_WHITESPACE, $current - 1, null, true);
            $semicolon = (int) $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, null, true);
            $last = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $semicolon - 1);
            $start = $phpcsFile->findStartOfStatement($last);
            if (!in_array($tokens[$start]['code'], $exits, true)) {
                return false;
            }

            $current = (int) $tokens[$closer]['scope_condition'];
        } while ($tokens[$current]['code'] === T_ELSEIF);

        return true;
    }
}
