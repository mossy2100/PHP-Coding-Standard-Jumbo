<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for the signature of a function, method, closure or arrow function: from its parameter list's `(` to the
 * end of its return type, or of its `use` list or `)` if there's none.
 *
 * A signature's line must also hold what follows it there: ` {}` for an empty body, ` {` for a closure, and `;` for a
 * method with no body. The `{` of a function or method whose body isn't empty goes on the next line when its signature
 * is on one line, so it isn't counted, and nor is an arrow function's `=>` and body, which can go on the next line.
 */
class FunctionSignatureHelper
{
    /**
     * Find the last token of a function's signature.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function, closure or arrow function keyword.
     * @return ?int The position of the last token of its return type, or of its `use` list's or parameter list's `)`,
     * or null if it has no parameter list.
     */
    public static function findEnd(File $phpcsFile, int $function): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$function]['parenthesis_closer'] ?? null;
        if (!is_int($closer)) {
            return null;
        }

        // The `{` of a body, an arrow function's `=>`, or the `;` of a method with no body.
        $after = $tokens[$function]['scope_opener'] ?? $phpcsFile->findNext(T_SEMICOLON, $closer + 1);
        if (!is_int($after)) {
            return null;
        }

        return (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $after - 1, $closer, true);
    }

    /**
     * Find a closure's `use` list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function, closure or arrow function keyword.
     * @return ?int The position of the `(` after `use`, or null if there's none.
     */
    public static function findUseOpener(File $phpcsFile, int $function): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$function]['parenthesis_closer'] ?? null;
        if ($tokens[$function]['code'] !== T_CLOSURE || !is_int($closer)) {
            return null;
        }

        $use = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        $opener = $use === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $use + 1, null, true);
        if (
            $use === false || $opener === false || $tokens[$use]['code'] !== T_USE
            || !is_int($tokens[$opener]['parenthesis_closer'] ?? null)
        ) {
            return null;
        }

        return $opener;
    }

    /**
     * Check whether a parameter or `use` list has any items.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's `(`.
     * @return bool True if it has.
     */
    public static function hasItems(File $phpcsFile, int $opener): bool
    {
        $closer = (int) $phpcsFile->getTokens()[$opener]['parenthesis_closer'];

        return $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true) !== false;
    }

    /**
     * Get the length of what must follow a signature on its line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function, closure or arrow function keyword.
     * @return int 3 for an empty body's ` {}`, 2 for a closure's ` {`, 1 for the `;` of a method with no body, and 0
     * for anything else.
     */
    public static function suffixLength(File $phpcsFile, int $function): int
    {
        $tokens = $phpcsFile->getTokens();

        return match (true) {
            EmptyBodyHelper::isEmpty($phpcsFile, $function) => 3,
            $tokens[$function]['code'] === T_CLOSURE => 2,
            $tokens[$function]['code'] === T_FUNCTION && !isset($tokens[$function]['scope_opener']) => 1,
            default => 0,
        };
    }

    /**
     * Get the length of a signature's line, from its start to the end of the signature, with what must follow it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function, closure or arrow function keyword.
     * @param int $end The position of the signature's last token.
     * @return int The length.
     */
    public static function lineLength(File $phpcsFile, int $function, int $end): int
    {
        $token = $phpcsFile->getTokens()[$end];

        return $token['column'] - 1 + mb_strlen($token['content']) + self::suffixLength($phpcsFile, $function);
    }

    /**
     * Check whether a signature is on one line that's too long for it, and has a list with items that can be split.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function, closure or arrow function keyword.
     * @param int $maxLineLength The maximum line length.
     * @return bool True if it is.
     */
    public static function isTooLongOnOneLine(File $phpcsFile, int $function, int $maxLineLength): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$function]['parenthesis_opener'] ?? null;
        $end = self::findEnd($phpcsFile, $function);
        if (!is_int($opener) || $end === null || $tokens[$opener]['line'] !== $tokens[$end]['line']) {
            return false;
        }

        $useOpener = self::findUseOpener($phpcsFile, $function);
        if (!self::hasItems($phpcsFile, $opener) && ($useOpener === null || !self::hasItems($phpcsFile, $useOpener))) {
            return false;
        }

        return self::lineLength($phpcsFile, $function, $end) > $maxLineLength;
    }

    /**
     * Check whether a span of code, such as an expression, holds a closure or arrow function whose signature is on one
     * line that's too long for it, outside any closure's body, which holds statements of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the span's first token.
     * @param int $end The position of its last token.
     * @param int $maxLineLength The maximum line length.
     * @return bool True if it holds one.
     */
    public static function hasTooLongInSpan(File $phpcsFile, int $start, int $end, int $maxLineLength): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            if (!in_array($tokens[$i]['code'], [T_CLOSURE, T_FN], true)) {
                continue;
            }

            if (self::isTooLongOnOneLine($phpcsFile, $i, $maxLineLength)) {
                return true;
            }

            $closer = $tokens[$i]['scope_closer'] ?? null;
            if ($tokens[$i]['code'] === T_CLOSURE && is_int($closer)) {
                $i = $closer;
            }
        }

        return false;
    }

    /**
     * Check whether a parenthesis opens a parameter list: a function's, method's or closure's, or a `set` hook's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     * @return bool True if it does.
     */
    public static function isParameterList(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
        $isFunction = is_int($owner) && in_array($tokens[$owner]['code'], [T_FUNCTION, T_CLOSURE, T_FN], true);

        return $isFunction || PropertyHookHelper::isHookParameterList($phpcsFile, $opener);
    }
}
