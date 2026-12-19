<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks whether a condition can be rewritten as the boolean it tests, for the Jumbo subclasses of Slevomat's
 * UselessTernaryOperator and UselessIfConditionWithReturn.
 *
 * Their fixes turn `$a > 1 ? true : false`, or an `if` that returns `true` or `false`, into the condition itself, or
 * its negation from Slevomat's ConditionHelper. That helper takes any condition with a comparison in it for a boolean,
 * and negates one that starts with `!` by removing the `!`, whatever follows its operand. So these go wrong:
 * - `!$a === $b`, which means `(!$a) === $b`: removing the `!` gives `$a === $b`, which isn't its negation.
 * - `$a ?? $b > 1`, which means `$a ?? ($b > 1)`, and so may be `$a`, which isn't a boolean.
 * - A ternary, an assignment, or a word operator such as `and`, which bind more loosely than a comparison, so the
 *   result isn't the comparison's.
 */
final class BooleanConditionHelper
{
    /**
     * The tokens outside brackets that stop a condition being rewritten: `??`, a ternary, and the operators that bind
     * more loosely than a comparison or take the rest of the expression. Assignment operators are added to these.
     *
     * @var list<int|string>
     */
    private const array UNSAFE_TOKENS = [
        T_COALESCE,
        T_INLINE_THEN,
        T_INLINE_ELSE,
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
     * Check whether a condition can be rewritten as the boolean it tests, or negated.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the condition's first token.
     * @param int $end The position of its last token.
     * @return bool True if it can.
     */
    public static function canRewrite(File $phpcsFile, int $start, int $end): bool
    {
        $unsafe = Tokens::ASSIGNMENT_TOKENS + array_fill_keys(self::UNSAFE_TOKENS, true);
        $found = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $start,
            $end + 1,
            static fn(array $token): bool
                => (is_int($token['code']) || is_string($token['code'])) && isset($unsafe[$token['code']]),
        );
        if ($found !== null) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            if ($tokens[$i]['code'] === T_BOOLEAN_NOT && self::isNotFollowedByOperator($phpcsFile, $i, $end)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check whether a `!`'s operand is followed by a binary operator, at the `!`'s level, before the next `&&`, `||` or
     * comma, as in `!$a === $b`. The `!` then applies to the operand alone, not to the comparison. `instanceof` binds
     * more tightly than `!`, so `!$a instanceof B` is the negation of `$a instanceof B`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $notPtr The position of the `!`.
     * @param int $end The position of the condition's last token.
     * @return bool True if it is.
     */
    private static function isNotFollowedByOperator(File $phpcsFile, int $notPtr, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $precedences = ExpressionHelper::precedences();
        for ($i = $notPtr + 1; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            $opener = TokenHelper::findOpener($tokens[$i]);
            $isEnd = in_array($code, [T_BOOLEAN_AND, T_BOOLEAN_OR, T_COMMA], true);
            if ($isEnd || ($opener !== null && $opener < $notPtr)) {
                return false;
            }

            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $i) {
                $i = $closer;

                continue;
            }

            if (isset($precedences[$code]) && $code !== T_INSTANCEOF && ExpressionHelper::isBinary($phpcsFile, $i)) {
                return true;
            }
        }

        return false;
    }
}
