<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TernaryHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;

/**
 * Requires `??` in place of a ternary that tests whether a variable is set or `null`, as in
 * `isset($a) ? $a : 1`, `$a !== null ? $a : 1`, and `$a === null ? 1 : $a`, with the `null` on either side.
 *
 * It's reported without a fix where a comment is in the way, or where the default has a ternary or an `and`, `or`, or
 * `xor`, which would need parentheses after `??`.
 *
 * It skips:
 * - A ternary whose condition is more than the test. `'x' . isset($a) ? $a : 1` means `('x' . isset($a)) ? $a : 1`, so
 *   `'x' . $a ?? 1` isn't the same, and nor are a cast or a `??` before the test.
 * - A variable with a call in it, as in `$a->next() !== null ? $a->next() : 1`, which `??` would call once, not twice.
 *
 * This replaces SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator, whose fix deletes comments, and
 * changes what the code does in the cases above.
 */
class RequireNullCoalesceOperatorSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NULL_COALESCE_OPERATOR_NOT_USED = 'NullCoalesceOperatorNotUsed';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_INLINE_THEN];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `?`.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (
            PropertyHookHelper::isHookParameterType($phpcsFile, $stackPtr)
            || OperatorHelper::isPlaceholder($phpcsFile, $stackPtr)
        ) {
            return;
        }

        $test = self::readTest($phpcsFile, $stackPtr);
        if ($test === null) {
            return;
        }

        [$start, $variableStart, $variableEnd, $isNullTest] = $test;
        $inlineElse = TernaryHelper::findElse($phpcsFile, $stackPtr);
        if ($inlineElse === null) {
            return;
        }

        $valueStart = SlevomatTokenHelper::findNextEffective($phpcsFile, ($isNullTest ? $inlineElse : $stackPtr) + 1);
        $valueEnd = $valueStart === null ? null : IdentificatorHelper::findEndPointer($phpcsFile, $valueStart);
        $after = $valueEnd === null ? null : SlevomatTokenHelper::findNextEffective($phpcsFile, $valueEnd + 1);
        if ($valueStart === null || $valueEnd === null || $after === null) {
            return;
        }

        $isWholeValue = $isNullTest ? self::isExpressionEnd($phpcsFile, $after) : $after === $inlineElse;
        $variable = IdentificatorHelper::getContent($phpcsFile, $variableStart, $variableEnd);
        if (!$isWholeValue || IdentificatorHelper::getContent($phpcsFile, $valueStart, $valueEnd) !== $variable) {
            return;
        }

        $isFixable = !TernaryHelper::hasComment($phpcsFile, $start, $isNullTest ? $valueEnd : $inlineElse)
            && !($isNullTest && self::needsParentheses($phpcsFile, $stackPtr + 1, $inlineElse));
        $error = 'Use ?? instead of a ternary that tests whether %s is set or null';
        $code = self::CODE_NULL_COALESCE_OPERATOR_NOT_USED;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, $code, [$variable])) {
            return;
        }

        $content = $phpcsFile->getTokensAsString($variableStart, $variableEnd - $variableStart + 1);
        $lastRemoved = $isNullTest ? $stackPtr : $inlineElse;
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, "{$content} ??");
        FixerHelper::blankBetween($phpcsFile, $start, $lastRemoved + 1);
        if ($isNullTest) {
            $defaultEnd = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $inlineElse - 1);
            FixerHelper::blankBetween($phpcsFile, $defaultEnd, $valueEnd + 1);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Read a ternary's condition, if it only tests whether a variable is set or `null`, and the variable has no call.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $inlineThen The position of the `?`.
     * @return array{int, int, int, bool}|null The positions of the condition's first token, and the variable's first
     * and
     *     last, and whether the test is true for `null`, or null if it's another condition.
     */
    private static function readTest(File $phpcsFile, int $inlineThen): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $start = TernaryHelper::findStart($phpcsFile, $inlineThen);
        $end = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $inlineThen - 1);
        if ($end === null || $end <= $start) {
            return null;
        }

        $isNullTest = false;
        if ($tokens[$start]['code'] === T_ISSET) {
            $opener = SlevomatTokenHelper::findNextEffective($phpcsFile, $start + 1);
            if ($opener === null || ($tokens[$opener]['parenthesis_closer'] ?? null) !== $end) {
                return null;
            }

            $first = $opener + 1;
            $last = $end - 1;
        } else {
            $operator = TokenHelper::findNextAtLevel(
                $phpcsFile,
                $start,
                $end,
                static fn(array $token): bool => in_array($token['code'], [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL], true),
            );
            if ($operator === null) {
                return null;
            }

            $isNullTest = $tokens[$operator]['code'] === T_IS_IDENTICAL;
            if ($tokens[$end]['code'] === T_NULL) {
                [$first, $last] = [$start, $operator - 1];
            } elseif ($tokens[$start]['code'] === T_NULL) {
                [$first, $last] = [$operator + 1, $end];
            } else {
                return null;
            }
        }

        $first = SlevomatTokenHelper::findNextEffective($phpcsFile, $first);
        $last = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $last);
        $isVariable = $first !== null && $last !== null && $first <= $last
            && IdentificatorHelper::findEndPointer($phpcsFile, $first) === $last
            && !TernaryHelper::hasSideEffect($phpcsFile, $first, $last);

        return $isVariable ? [$start, $first, $last, $isNullTest] : null;
    }

    /**
     * Check whether a token comes after the end of an expression, rather than being part of it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it does.
     */
    private static function isExpressionEnd(File $phpcsFile, int $ptr): bool
    {
        $ends = [
            T_SEMICOLON,
            T_COMMA,
            T_CLOSE_TAG,
            T_DOUBLE_ARROW,
            T_MATCH_ARROW,
            T_COLON,
            T_INLINE_ELSE,
            T_AS,
            T_LOGICAL_AND,
            T_LOGICAL_OR,
            T_LOGICAL_XOR,
        ];
        $token = $phpcsFile->getTokens()[$ptr];

        return in_array($token['code'], $ends, true) || TokenHelper::findOpener($token) !== null;
    }

    /**
     * Check whether a default would need parentheses after `??`, as it has a ternary, `and`, `or`, or `xor`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position to look from.
     * @param int $end The position to stop before.
     * @return bool True if it would.
     */
    private static function needsParentheses(File $phpcsFile, int $start, int $end): bool
    {
        $looser = [T_INLINE_THEN, T_LOGICAL_AND, T_LOGICAL_OR, T_LOGICAL_XOR];

        return TokenHelper::findNextAtLevel(
            $phpcsFile,
            $start,
            $end,
            static fn(array $token): bool => in_array($token['code'], $looser, true),
        ) !== null;
    }
}
