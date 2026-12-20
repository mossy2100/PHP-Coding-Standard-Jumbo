<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\BooleanConditionHelper;
use Jumbo\Helpers\ExpressionHelper;
use Jumbo\Helpers\TernaryHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\ConditionHelper;
use SlevomatCodingStandard\Helpers\TernaryOperatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\UselessTernaryOperatorSniff as SlevomatSniff;

/**
 * Reports a ternary that only gives `true` or `false`, as in `$a > 1 ? true : false`, without the parent's fixes that
 * change what the code does.
 *
 * The parent fixes it to the condition, or its negation. That goes wrong in these cases, which this sniff reports
 * without a fix:
 * - The parent finds where the condition starts by searching back for one of a short list of tokens, which has no `;`,
 *   `echo`, `yield`, or compound assignment. So after one of those, it took in the statement before, and negated its
 *   comparisons too. This sniff checks that nothing between the parent's start and the `?` ends an expression.
 * - A condition that can't be rewritten as the boolean it tests, such as `!$a === $c`, which means `(!$a) === $c`, or
 *   `$a ?? $c > 1`, which may be `$a`. See BooleanConditionHelper.
 * - A ternary followed by anything but the end of a statement, a list item, or a bracket, such as a `match` arm's `=>`,
 *   which the fix deleted, or an operator that the fix would leave applying to the condition.
 * - A comment after the condition, which the fix deleted.
 *
 * And it skips one whose values are the same, as in `? true : true`, or `?: true`, which is always `true`, so the
 * condition isn't the result.
 *
 * Everything else is left to the parent. This can be removed once Slevomat fixes these.
 */
class UselessTernaryOperatorSniff extends SlevomatSniff
{
    /**
     * The tokens that may follow a ternary that's fixed: the end of a statement or list item, a closing bracket, or an
     * array key's `=>`.
     *
     * @var list<int|string>
     */
    private const array SAFE_AFTER = [
        T_SEMICOLON,
        T_COMMA,
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_SHORT_ARRAY,
        T_CLOSE_TAG,
        T_DOUBLE_ARROW,
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $inlineThenPointer The position of the `?`.
     */
    public function process(File $phpcsFile, int $inlineThenPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $values = self::findValues($phpcsFile, $inlineThenPointer);
        if ($values === null) {
            parent::process($phpcsFile, $inlineThenPointer);

            return;
        }

        [$thenValue, $elseValue] = $values;
        $then = $thenValue === null ? 'true' : strtolower($tokens[$thenValue]['content']);
        if ($then === strtolower($tokens[$elseValue]['content'])) {
            // Always the same value, not the condition's.
            return;
        }

        $start = TernaryOperatorHelper::getStartPointer($phpcsFile, $inlineThenPointer);
        $end = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $inlineThenPointer - 1);
        $after = SlevomatTokenHelper::findNextEffective($phpcsFile, $elseValue + 1);
        $isSafe = self::isWholeCondition($phpcsFile, $start, $inlineThenPointer)
            && BooleanConditionHelper::canRewrite($phpcsFile, $start, $end) && $after !== null
            && in_array($tokens[$after]['code'], self::SAFE_AFTER, true)
            && !TernaryHelper::hasComment($phpcsFile, $end, $elseValue);
        $isBoolean = $this->assumeAllConditionExpressionsAreAlreadyBoolean
            || ConditionHelper::conditionReturnsBoolean($phpcsFile, $start, $end);
        if ($isSafe || !$isBoolean) {
            // The parent fixes a safe one, and reports one that may not be a boolean without a fix.
            parent::process($phpcsFile, $inlineThenPointer);

            return;
        }

        $phpcsFile->addError('Useless ternary operator.', $inlineThenPointer, self::CODE_USELESS_TERNARY_OPERATOR);
    }

    /**
     * Find the values of a ternary the parent reports: `true` or `false` after the `?`, or nothing for `?:`, and `true`
     * or `false` after the `:`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $inlineThenPointer The position of the `?`.
     * @return ?array{?int, int} The positions of the two values, with null for `?:`, or null if the parent doesn't
     *     report the ternary.
     */
    private static function findValues(File $phpcsFile, int $inlineThenPointer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $booleans = [T_TRUE, T_FALSE];
        $afterThen = SlevomatTokenHelper::findNextEffective($phpcsFile, $inlineThenPointer + 1);
        if ($afterThen === null) {
            return null;
        }

        $thenValue = null;
        $inlineElse = $afterThen;
        if ($tokens[$afterThen]['code'] !== T_INLINE_ELSE) {
            $thenValue = $afterThen;
            $inlineElse = SlevomatTokenHelper::findNextEffective($phpcsFile, $afterThen + 1);
            if (!in_array($tokens[$afterThen]['code'], $booleans, true)) {
                return null;
            }
        }

        $elseValue = $inlineElse === null || $tokens[$inlineElse]['code'] !== T_INLINE_ELSE
            ? null
            : SlevomatTokenHelper::findNextEffective($phpcsFile, $inlineElse + 1);

        return $elseValue === null || !in_array($tokens[$elseValue]['code'], $booleans, true)
            ? null
            : [$thenValue, $elseValue];
    }

    /**
     * Check that the parent's start of the condition is right: that nothing between it and the `?` ends an expression,
     * outside any brackets, such as a `;`, `echo`, or an assignment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position the parent gives for the condition's start.
     * @param int $inlineThenPointer The position of the `?`.
     * @return bool True if it's right.
     */
    private static function isWholeCondition(File $phpcsFile, int $start, int $inlineThenPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i < $inlineThenPointer; $i++) {
            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $i && $closer < $inlineThenPointer) {
                $i = $closer;

                continue;
            }

            if ($tokens[$i]['code'] === T_CLOSE_CURLY_BRACKET || ExpressionHelper::isBoundary($phpcsFile, $i)) {
                return false;
            }
        }

        return true;
    }
}
