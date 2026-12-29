<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\ExpressionHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PhpCollective\Sniffs\PHP\NoIsNullSniff as PhpCollectiveSniff;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;

/**
 * Requires `=== null` in place of `is_null()`, without the parent's fixes that change what the code does or break it.
 *
 * The parent fixes `is_null($a ?? $b)` to `$a ?? $b === null`, which compares only `$b` with `null`, as `===` binds
 * more tightly than `??`. So this sniff fixes an argument with an operator that binds as loosely as `===` or more, such
 * as `??`, a ternary, a compound assignment, `&&`, or `and`, to `($a ?? $b) === null`, with the comparison in
 * parentheses too where the code around it needs them.
 *
 * The parent puts the comparison in parentheses beside some operators, but not all, so it fixes `'x' . is_null($a)` to
 * `'x' . $a === null`, which compares the whole string. This sniff does it beside any operator that binds as tightly as
 * `===` or more.
 *
 * It leaves a first-class callable, `is_null(...)`, alone. And it reports without a fix a named argument, a spread, and
 * a trailing comma, as the parent's fix leaves them in place, which PHP rejects; a comment before the argument, which
 * the fix would delete; and a `!` before a call that `**` or `instanceof` follows, as `!` negates the whole of that.
 *
 * Everything else is left to the parent.
 */
class NoIsNullSniff extends PhpCollectiveSniff
{
    /**
     * Tokens other than binary operators whose operand runs on to the right, past a `=== null` added after it.
     *
     * @var list<int|string>
     */
    private const array LOOSE_TOKENS = [
        T_INLINE_THEN,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_LOGICAL_XOR,
        T_FN,
        T_YIELD,
        T_YIELD_FROM,
        T_PRINT,
        T_THROW,
        T_INCLUDE,
        T_INCLUDE_ONCE,
        T_REQUIRE,
        T_REQUIRE_ONCE,
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function name.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent has no type, so int is a fatal.
    public function process(File $phpcsFile, $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = SlevomatTokenHelper::findNextEffective($phpcsFile, $stackPtr + 1);
        $before = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $stackPtr - 1);
        $notCalls = [T_FUNCTION, T_OBJECT_OPERATOR, T_NEW, T_DOUBLE_COLON];
        $isCall = $this->getGlobalFunctionName($phpcsFile, $stackPtr) === 'is_null' && $opener !== null
            && $tokens[$opener]['code'] === T_OPEN_PARENTHESIS && $before !== null
            && !in_array($tokens[$before]['code'], $notCalls, true);
        if (!$isCall) {
            parent::process($phpcsFile, $stackPtr);

            return;
        }

        $closer = (int) $tokens[$opener]['parenthesis_closer'];
        $first = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $opener + 1);
        $last = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $closer - 1);
        $negated = $tokens[$before]['code'] === T_BOOLEAN_NOT;
        $start = $negated ? $before : $stackPtr;
        $error = "{$tokens[$stackPtr]['content']}() found, should be strict === null check.";
        if (
            $tokens[$first]['code'] === T_ELLIPSIS
            && SlevomatTokenHelper::findNextEffective($phpcsFile, $first + 1) === $closer
        ) {
            return;
        }

        // `!` binds less tightly than these, so it negates the whole of `is_null($a) ** 2`.
        $after = SlevomatTokenHelper::findNextEffective($phpcsFile, $closer + 1);
        $isOperand = $negated && $after !== null && in_array($tokens[$after]['code'], [T_POW, T_INSTANCEOF], true);
        $comment = SlevomatTokenHelper::findNext($phpcsFile, Tokens::COMMENT_TOKENS, $start, $first);
        if (
            in_array($tokens[$first]['code'], [T_PARAM_NAME, T_ELLIPSIS], true) || $tokens[$last]['code'] === T_COMMA
            || $comment !== null || $isOperand
        ) {
            $phpcsFile->addError($error, $stackPtr, 'NoIsNull');

            return;
        }

        $beforeStart = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $start - 1);
        $isDoubleNot = $negated && $beforeStart !== null && $tokens[$beforeStart]['code'] === T_BOOLEAN_NOT;
        $isLoose = self::hasLooseOperator($phpcsFile, $opener, $closer);
        $isWrapped = self::bindsTightly($phpcsFile, $beforeStart, true)
            || self::bindsTightly($phpcsFile, $after, false);
        if (
            $isDoubleNot || self::hasAssignment($phpcsFile, $opener, $closer)
            || (!$isLoose
                && (!$isWrapped || self::isEquality($phpcsFile, $beforeStart) || self::isEquality($phpcsFile, $after)))
        ) {
            // The parent fixes an argument with nothing looser than ===, beside nothing tighter, and one compared with
            // a bool. It reports a double ! or an = without a fix.
            parent::process($phpcsFile, $stackPtr);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, 'NoIsNull')) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $start; $i < $opener; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $comparison = ' ' . ($negated ? '!' : '=') . '== null' . ($isWrapped ? ')' : '');
        $phpcsFile->fixer->replaceToken($opener, ($isWrapped ? '(' : '') . ($isLoose ? '(' : ''));
        $phpcsFile->fixer->replaceToken($closer, ($isLoose ? ')' : '') . $comparison);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether a call's argument has an `=` outside any brackets, which the parent reports without a fix.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the call's opening parenthesis.
     * @param int $closer The position of its closing parenthesis.
     * @return bool True if it has.
     */
    private static function hasAssignment(File $phpcsFile, int $opener, int $closer): bool
    {
        $equal = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $opener + 1,
            $closer,
            static fn(array $token): bool => $token['code'] === T_EQUAL,
        );

        return $equal !== null;
    }

    /**
     * Check whether the token next to a call compares it for equality.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ?int $ptr The position of the token before the call, or after it.
     * @return bool True if it does.
     */
    private static function isEquality(File $phpcsFile, ?int $ptr): bool
    {
        $equality = [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_EQUAL, T_IS_NOT_EQUAL];

        return $ptr !== null && in_array($phpcsFile->getTokens()[$ptr]['code'], $equality, true);
    }

    /**
     * Check whether a call's argument has, outside any brackets, an operator that binds as loosely as `===` or more.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the call's opening parenthesis.
     * @param int $closer The position of its closing parenthesis.
     * @return bool True if it has.
     */
    private static function hasLooseOperator(File $phpcsFile, int $opener, int $closer): bool
    {
        $precedences = ExpressionHelper::precedences();
        $limit = $precedences[T_IS_IDENTICAL];
        $loose = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $opener + 1,
            $closer,
            static fn(array $token): bool
                => (is_int($token['code']) || is_string($token['code']))
                    && (isset(Tokens::ASSIGNMENT_TOKENS[$token['code']])
                        || in_array($token['code'], self::LOOSE_TOKENS, true)
                        || ($precedences[$token['code']] ?? $limit + 1) <= $limit),
        );

        return $loose !== null;
    }

    /**
     * Check whether the token next to a call binds more tightly than `===`, or as tightly, so that the comparison put
     * in the call's place needs parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ?int $ptr The position of the token before the call, or after it.
     * @param bool $isBefore Whether the token is before the call.
     * @return bool True if it does.
     */
    private static function bindsTightly(File $phpcsFile, ?int $ptr, bool $isBefore): bool
    {
        if ($ptr === null) {
            return false;
        }

        $code = $phpcsFile->getTokens()[$ptr]['code'];
        if (!is_int($code) && !is_string($code)) {
            return false;
        }

        $precedences = ExpressionHelper::precedences();
        if (isset($precedences[$code])) {
            return $precedences[$code] >= $precedences[T_IS_IDENTICAL];
        }

        return $isBefore && (isset(Tokens::CAST_TOKENS[$code]) || in_array($code, [T_ASPERAND, T_BITWISE_NOT], true));
    }
}
