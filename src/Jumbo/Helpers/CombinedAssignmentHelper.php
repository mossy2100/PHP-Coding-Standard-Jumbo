<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;

/**
 * Reads an assignment that repeats its variable, as in `$a = $a + $b`, which a combined operator can replace.
 */
class CombinedAssignmentHelper
{
    /**
     * The tokens that start a string.
     */
    private const array STRING_STARTS = [
        T_CONSTANT_ENCAPSED_STRING,
        T_DOUBLE_QUOTED_STRING,
        T_START_HEREDOC,
        T_START_NOWDOC,
    ];

    /**
     * Find the operator after the variable that starts an assignment's value, if it's the variable assigned to.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equal The position of the `=`.
     * @return ?int The position of the first code after the variable, or null if the value starts with anything else.
     */
    public static function findOperator(File $phpcsFile, int $equal): ?int
    {
        $targetEnd = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $equal - 1, null, true);
        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $equal + 1, null, true);
        if ($targetEnd === false || $start === false) {
            return null;
        }

        $targetStart = IdentificatorHelper::findStartPointer($phpcsFile, $targetEnd);
        $end = IdentificatorHelper::findEndPointer($phpcsFile, $start);
        if (
            $targetStart === null || $end === null
            || IdentificatorHelper::getContent($phpcsFile, $targetStart, $targetEnd)
            !== IdentificatorHelper::getContent($phpcsFile, $start, $end)
        ) {
            return null;
        }

        $operator = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);

        return $operator === false ? null : $operator;
    }

    /**
     * Check whether an assignment appends to its own variable, as in `$a = $a . 'b'`, so that
     * Jumbo.Operators.RequireCombinedAssignmentOperator reports it. That sniff leaves a string after an array element,
     * and a value with an arithmetic operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equal The position of the `=`.
     * @return bool True if it does.
     */
    public static function isAppending(File $phpcsFile, int $equal): bool
    {
        $tokens = $phpcsFile->getTokens();
        $operator = self::findOperator($phpcsFile, $equal);
        if ($operator === null || $tokens[$operator]['code'] !== T_STRING_CONCAT) {
            return false;
        }

        $semicolon = $phpcsFile->findNext(T_SEMICOLON, $operator + 1);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $operator + 1, null, true);
        $variableEnd = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $operator - 1, null, true);
        if ($semicolon === false || $next === false || $variableEnd === false) {
            return false;
        }

        $isStringAfterElement = $tokens[$variableEnd]['code'] === T_CLOSE_SQUARE_BRACKET
            && in_array($tokens[$next]['code'], self::STRING_STARTS, true);

        return !$isStringAfterElement && $phpcsFile->findNext(Tokens::OPERATORS, $operator + 1, $semicolon) === false;
    }
}
