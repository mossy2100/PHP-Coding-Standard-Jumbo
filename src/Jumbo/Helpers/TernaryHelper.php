<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TernaryOperatorHelper;

/**
 * Helper class for finding where a condition or ternary starts and ends, and whether it has a comment in it.
 *
 * SlevomatCodingStandard's TernaryOperatorHelper::getStartPointer() searches back for one of a short list of tokens,
 * which has no `;`, `echo`, `yield`, or compound assignment, so it can take in the statement before.
 */
class TernaryHelper
{
    /**
     * Find the first token of the condition that a token is in: the code after a boundary, such as a `;`, an
     * assignment, `return`, `and`, or an open bracket.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token, such as a ternary's `?` or a `!==`.
     * @return int The position of the first token that isn't whitespace or a comment.
     */
    public static function findStart(File $phpcsFile, int $ptr): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $ptr;
        for ($i = $ptr - 1; $i >= 0; $i--) {
            $opener = TokenHelper::findOpener($tokens[$i]);
            $isBlock = $tokens[$i]['code'] === T_CLOSE_CURLY_BRACKET && !TokenHelper::isNameBrace($phpcsFile, $i);
            if ($opener !== null && !$isBlock) {
                $i = $opener;
                $start = $i;
                continue;
            }

            if ($isBlock || self::isBoundary($phpcsFile, $i)) {
                break;
            }

            $start = isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']]) ? $start : $i;
        }

        return $start;
    }

    /**
     * Find the last token of the condition that a token is in, or of the ternary it's the condition of.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token, such as a `!==`.
     * @return int The position of the last token that isn't whitespace or a comment.
     */
    public static function findEnd(File $phpcsFile, int $ptr): int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $ptr;
        for ($i = $ptr + 1; $i < $phpcsFile->numTokens; $i++) {
            if ($tokens[$i]['code'] === T_INLINE_THEN) {
                return TernaryOperatorHelper::getEndPointer(
                    $phpcsFile,
                    $i,
                    TernaryOperatorHelper::getElsePointer($phpcsFile, $i),
                );
            }

            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $i) {
                $i = $closer;
                $end = $i;
                continue;
            }

            if (TokenHelper::findOpener($tokens[$i]) !== null || self::isBoundary($phpcsFile, $i)) {
                break;
            }

            $end = isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']]) ? $end : $i;
        }

        return $end;
    }

    /**
     * Find the `:` of a ternary, passing over any ternary between its `?` and it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $inlineThen The position of the `?`.
     * @return ?int The position of the `:`, or null if there's none.
     */
    public static function findElse(File $phpcsFile, int $inlineThen): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $depth = 1;
        $else = $inlineThen;
        while ($depth > 0 && $else !== null) {
            $else = TokenHelper::findNextAtLevel(
                $phpcsFile,
                $else + 1,
                $phpcsFile->numTokens,
                static fn(array $token): bool => in_array($token['code'], [T_INLINE_THEN, T_INLINE_ELSE], true),
            );
            $depth += $else !== null && $tokens[$else]['code'] === T_INLINE_THEN ? 1 : -1;
        }

        return $else;
    }

    /**
     * Check whether a token ends a condition or a ternary: one that ends an expression, or an array item's or match
     * arm's `=>`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it does.
     */
    private static function isBoundary(File $phpcsFile, int $ptr): bool
    {
        return in_array($phpcsFile->getTokens()[$ptr]['code'], [T_DOUBLE_ARROW, T_MATCH_ARROW], true)
            || ExpressionHelper::isBoundary($phpcsFile, $ptr);
    }

    /**
     * Check whether there's a comment between two tokens, which a fix that rewrites the code there would delete.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the first token.
     * @param int $end The position of the last token.
     * @return bool True if there is.
     */
    public static function hasComment(File $phpcsFile, int $start, int $end): bool
    {
        return $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start + 1, $end) !== false;
    }

    /**
     * Check whether code does something each time it runs, such as a call, so running it once isn't the same as twice.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the first token.
     * @param int $end The position of the last token.
     * @return bool True if it has a call, `new`, `clone`, `++`, `--`, an assignment, `yield`, or an `include`.
     */
    public static function hasSideEffect(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $effects = [T_NEW, T_CLONE, T_INC, T_DEC, T_YIELD, T_YIELD_FROM, T_PRINT, T_BACKTICK, T_EVAL, T_EXIT];
        for ($i = $start; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            $before = $code === T_OPEN_PARENTHESIS && TokenHelper::isArgumentListOpener($phpcsFile, $i)
                ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true)
                : false;
            $isCall
                = $before !== false && !in_array($tokens[$before]['code'], [T_ISSET, T_EMPTY, T_ARRAY, T_LIST], true);
            $isAssignment = isset(Tokens::ASSIGNMENT_TOKENS[$code]) && $code !== T_DOUBLE_ARROW;
            if ($isCall || $isAssignment || in_array($code, $effects, true) || isset(Tokens::INCLUDE_TOKENS[$code])) {
                return true;
            }
        }

        return false;
    }
}
