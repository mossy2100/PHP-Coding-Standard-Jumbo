<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Helper class for the labels of a `switch`.
 *
 * PHP_CodeSniffer gives a label's colon as its scope opener, but not if a block follows the colon, and it gives a label
 * whose condition holds a `match` no scope. So the colon is found by walking from the keyword.
 */
class CaseLabelHelper
{
    /**
     * Find a label's colon.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $label The position of the `case` or `default` keyword.
     * @return ?int The position of the colon, or null if the label doesn't end in one.
     */
    public static function findColon(File $phpcsFile, int $label): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $label + 1; $i < $phpcsFile->numTokens; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_COLON) {
                return $i;
            }

            if ($code === T_SEMICOLON || $code === T_CLOSE_TAG) {
                return null;
            }

            // The colon of a closure's return type comes between its keyword and its body, which is passed over whole.
            $closureEnd = in_array($code, [T_CLOSURE, T_FN], true) ? TokenHelper::findClosureEnd($phpcsFile, $i) : null;
            $end = $closureEnd ?? TokenHelper::findCloser($tokens[$i]);
            if ($end !== null && $end > $i) {
                $i = $end;
            }
        }

        return null;
    }

    /**
     * Check whether a colon ends a label of a `switch`, or starts the body of a control structure such as `if ($a):`,
     * so a statement can start after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it's such a colon.
     */
    public static function isStatementColon(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] !== T_COLON) {
            return false;
        }

        if (isset($tokens[$stackPtr]['scope_condition'])) {
            return true;
        }

        $label = $phpcsFile->findPrevious([T_CASE, T_DEFAULT], $stackPtr - 1);

        return $label !== false && self::findColon($phpcsFile, $label) === $stackPtr;
    }
}
