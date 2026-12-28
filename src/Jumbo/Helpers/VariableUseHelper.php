<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Lists;

/**
 * Tells whether a variable, or an array's element, is only read where it's used, so that a value could take its place.
 */
final class VariableUseHelper
{
    /**
     * Check whether a use of a variable, or of an array's element, only reads its value, so another expression could
     * take its place. It isn't so where the use writes to it, as isWritten() says, or is in `isset()` or `empty()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return ?bool True if it's only read, or null if it's an argument of a call that may take it by reference.
     */
    public static function isRead(File $phpcsFile, int $start, int $end): ?bool
    {
        $isWritten = self::isWritten($phpcsFile, $start, $end);
        if ($isWritten !== false) {
            return $isWritten === null ? null : false;
        }

        $container = self::findItemContainer($phpcsFile, $start, $end);
        $before = $container === null
            ? false
            : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $container - 1, null, true);

        return $before === false || !in_array($phpcsFile->getTokens()[$before]['code'], [T_ISSET, T_EMPTY], true);
    }

    /**
     * Check whether a use of a variable, or of an array's element, writes to it. Writing to an element or property of
     * it, as in `$a[0]['name'] = 1`, counts too.
     *
     * These do: an assignment, `++`, `--`, a reference, a `foreach` or destructuring target, `unset()`, `global`,
     * `static`, and an argument that PHP's function takes by reference.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return ?bool True if it does, or null if it's an argument of a call that may take it by reference.
     */
    public static function isWritten(File $phpcsFile, int $start, int $end): ?bool
    {
        $tokens = $phpcsFile->getTokens();
        $before = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $after = self::findChainEnd($phpcsFile, $end);
        if ($after === null) {
            return false;
        }

        $steps = [T_INC, T_DEC];
        $writers = [...$steps, T_AS, T_GLOBAL, T_STATIC];
        if (
            in_array($tokens[$after]['code'], $steps, true) || in_array($tokens[$before]['code'], $writers, true)
            || isset(Tokens::ASSIGNMENT_TOKENS[$tokens[$after]['code']])
            || ($tokens[$before]['code'] === T_BITWISE_AND && OperatorHelper::isReference($phpcsFile, $before))
        ) {
            return true;
        }

        $container = TokenHelper::findContainer($phpcsFile, $start);
        $owner = $container === null ? null : ($tokens[$container]['parenthesis_owner'] ?? null);
        if ($container !== null && is_int($owner) && $tokens[$owner]['code'] === T_FOREACH) {
            return self::isWrittenByForeach($phpcsFile, $container, $start);
        }

        $container = self::findItemContainer($phpcsFile, $start, $end);

        return $container === null ? false : self::isItemWritten($phpcsFile, $container, $start);
    }

    /**
     * Find the parentheses or brackets that an expression is a whole item in, such as a call's argument or an array's
     * value. An element or property of it, as in `foo($a[0])` for `$a`, counts as the item.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return ?int The position of the opener, or null if the expression isn't an item.
     */
    private static function findItemContainer(File $phpcsFile, int $start, int $end): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $container = TokenHelper::findContainer($phpcsFile, $start);
        $after = self::findChainEnd($phpcsFile, $end);
        if ($container === null || $after === null) {
            return null;
        }

        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $startsItem = $before !== false
            && ($before === $container || in_array($tokens[$before]['code'], [T_COMMA, T_DOUBLE_ARROW, T_COLON], true));
        $endsItem = $after === TokenHelper::findCloser($tokens[$container]) || $tokens[$after]['code'] === T_COMMA;

        return $startsItem && $endsItem ? $container : null;
    }

    /**
     * Find the token after an expression, and after any elements or properties of it that follow.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the expression's last token.
     * @return ?int The position, or null if a call or a class member follows, as then nothing writes to the expression.
     */
    private static function findChainEnd(File $phpcsFile, int $end): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);
        while ($next !== false) {
            $code = $tokens[$next]['code'];
            if ($code === T_OPEN_PARENTHESIS || $code === T_DOUBLE_COLON) {
                return null;
            }

            if ($code === T_OBJECT_OPERATOR || $code === T_NULLSAFE_OBJECT_OPERATOR) {
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next + 1, null, true);
            } elseif ($code !== T_OPEN_SQUARE_BRACKET) {
                return $next;
            }

            $last = $next === false ? null : ($tokens[$next]['bracket_closer'] ?? $next);
            $next = is_int($last) ? $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $last + 1, null, true) : false;
        }

        return null;
    }

    /**
     * Check whether a `foreach` writes to an expression in its header: to the key or value it sets, or to what's looped
     * over, if the value is by reference.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the header's opening parenthesis.
     * @param int $start The position of the expression's first token.
     * @return bool True if it does.
     */
    private static function isWrittenByForeach(File $phpcsFile, int $opener, int $start): bool
    {
        $closer = (int) $phpcsFile->getTokens()[$opener]['parenthesis_closer'];
        $as = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $opener + 1,
            $closer,
            static fn(array $token): bool => $token['code'] === T_AS,
        );

        return $as === null || $start > $as || $phpcsFile->findNext(T_BITWISE_AND, $as, $closer) !== false;
    }

    /**
     * Check whether a whole item in parentheses or brackets is written to.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $container The position of the opening parenthesis or bracket.
     * @param int $start The position of the item's first token.
     * @return ?bool True if it is, or null if it's an argument of a call that may take it by reference.
     */
    private static function isItemWritten(File $phpcsFile, int $container, int $start): ?bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$container]['code'] === T_OPEN_SHORT_ARRAY) {
            return Lists::isShortList($phpcsFile, $container);
        }

        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $container - 1, null, true);
        $beforeCode = $before === false ? null : $tokens[$before]['code'];
        if ($beforeCode === T_UNSET || $beforeCode === T_LIST) {
            return true;
        }

        $readers = [T_ARRAY, T_ISSET, T_EMPTY, T_EXIT, T_EVAL, T_CLONE];
        $isCall = TokenHelper::isArgumentListOpener($phpcsFile, $container) && !in_array($beforeCode, $readers, true);

        return $isCall ? FunctionCallHelper::takesByReference($phpcsFile, (int) $before, $start) : false;
    }
}
