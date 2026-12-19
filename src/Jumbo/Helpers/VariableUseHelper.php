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
     * Check whether a use of a variable, or of an array's element, only reads it. An element or property of it, as in
     * `$a[0]['name'] = 1`, counts as the same use.
     *
     * These don't only read it: an assignment, `++`, `--`, a reference, a `foreach` or destructuring target, `unset()`,
     * `isset()`, `empty()`, `global`, `static`, and an argument that PHP's function takes by reference.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return ?bool True if it's only read, or null if it's an argument of a call that may take it by reference.
     */
    public static function isRead(File $phpcsFile, int $start, int $end): ?bool
    {
        $tokens = $phpcsFile->getTokens();
        $before = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $after = self::findChainEnd($phpcsFile, $end);
        if ($after === null) {
            return true;
        }

        $steps = [T_INC, T_DEC];
        $writers = [...$steps, T_AS, T_GLOBAL, T_STATIC];
        if (
            in_array($tokens[$after]['code'], $steps, true) || in_array($tokens[$before]['code'], $writers, true)
            || isset(Tokens::ASSIGNMENT_TOKENS[$tokens[$after]['code']])
            || ($tokens[$before]['code'] === T_BITWISE_AND && OperatorHelper::isReference($phpcsFile, $before))
        ) {
            return false;
        }

        $container = TokenHelper::findContainer($phpcsFile, $start);
        if ($container === null) {
            return true;
        }

        $owner = $tokens[$container]['parenthesis_owner'] ?? null;
        if (is_int($owner) && $tokens[$owner]['code'] === T_FOREACH) {
            return self::isForeachRead($phpcsFile, $container, $start);
        }

        $closer = TokenHelper::findCloser($tokens[$container]);
        $isItem
            = $before === $container || in_array($tokens[$before]['code'], [T_COMMA, T_DOUBLE_ARROW, T_COLON], true);
        if (!$isItem || ($after !== $closer && $tokens[$after]['code'] !== T_COMMA)) {
            return true;
        }

        return self::isItemRead($phpcsFile, $container, $start);
    }

    /**
     * Find the token after an expression, and after any elements or properties of it that follow.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the expression's last token.
     * @return ?int The position, or null if a call or a class member follows, as then the expression is only read.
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
     * Check whether an expression in a `foreach` header is only read: as what's looped over, by value, and not as the
     * key or value that's set.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the header's opening parenthesis.
     * @param int $start The position of the expression's first token.
     * @return bool True if it is.
     */
    private static function isForeachRead(File $phpcsFile, int $opener, int $start): bool
    {
        $closer = (int) $phpcsFile->getTokens()[$opener]['parenthesis_closer'];
        $as = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $opener + 1,
            $closer,
            static fn(array $token): bool => $token['code'] === T_AS,
        );

        return $as !== null && $start < $as && $phpcsFile->findNext(T_BITWISE_AND, $as, $closer) === false;
    }

    /**
     * Check whether a whole item in parentheses or brackets is only read.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $container The position of the opening parenthesis or bracket.
     * @param int $start The position of the item's first token.
     * @return ?bool True if it's only read, or null if it's an argument of a call that may take it by reference.
     */
    private static function isItemRead(File $phpcsFile, int $container, int $start): ?bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$container]['code'] === T_OPEN_SHORT_ARRAY) {
            return !Lists::isShortList($phpcsFile, $container);
        }

        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $container - 1, null, true);
        $beforeCode = $before === false ? null : $tokens[$before]['code'];
        if (in_array($beforeCode, [T_UNSET, T_ISSET, T_EMPTY, T_LIST], true)) {
            return false;
        }

        $isCall = TokenHelper::isArgumentListOpener($phpcsFile, $container)
            && !in_array($beforeCode, [T_ARRAY, T_EXIT, T_EVAL, T_CLONE], true);
        if (!$isCall) {
            return true;
        }

        $isReference = FunctionCallHelper::takesByReference($phpcsFile, (int) $before, $start);

        return $isReference === null ? null : !$isReference;
    }
}
