<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\BooleanConditionHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\ConditionHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\UselessIfConditionWithReturnSniff as SlevomatSniff;

/**
 * Reports an `if` that only returns `true` or `false`, followed by the opposite in an `else` or a `return`, without the
 * parent's fixes that change what the code does or delete code.
 *
 * The parent fixes it to `return` with the condition, or its negation. That goes wrong in these cases, which this sniff
 * reports without a fix:
 * - A condition that can't be rewritten as the boolean it tests, such as `!$a === $b`, which means `(!$a) === $b`, or
 *   `$a ?? $b > 1`, which may be `$a`. See BooleanConditionHelper.
 * - A branch with more after its `return`, which the fix deleted. Code after a `return` can't run, but may be there
 *   for a reason, such as a change part-way done.
 *
 * And it skips:
 * - One that returns the same value either way, as the condition isn't the result.
 * - An `if` straight after `else`, with no braces, as the `return` after it isn't part of the `else`. The fix put the
 *   new `return` in the `else`, so the `return` after it was lost.
 *
 * Everything else is left to the parent. This can be removed once Slevomat fixes these.
 */
class UselessIfConditionWithReturnSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     */
    public function process(File $phpcsFile, int $ifPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $returns = self::findReturns($phpcsFile, $ifPointer);
        if ($returns === null) {
            parent::process($phpcsFile, $ifPointer);

            return;
        }

        [$first, $second, $hasMore] = $returns;
        $before = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $ifPointer - 1);
        $isAfterElse = $before !== null && $tokens[$before]['code'] === T_ELSE;
        if ($isAfterElse || strtolower($tokens[$first]['content']) === strtolower($tokens[$second]['content'])) {
            return;
        }

        $opener = (int) $tokens[$ifPointer]['parenthesis_opener'];
        $closer = (int) $tokens[$ifPointer]['parenthesis_closer'];
        $isBoolean = $this->assumeAllConditionExpressionsAreAlreadyBoolean
            || ConditionHelper::conditionReturnsBoolean($phpcsFile, $opener + 1, $closer - 1);
        $isSafe = !$hasMore && BooleanConditionHelper::canRewrite($phpcsFile, $opener + 1, $closer - 1);
        if ($isSafe || !$isBoolean) {
            // The parent fixes a safe one, and reports one that may not be a boolean without a fix.
            parent::process($phpcsFile, $ifPointer);

            return;
        }

        $phpcsFile->addError('Useless condition.', $ifPointer, self::CODE_USELESS_IF_CONDITION);
    }

    /**
     * Find the two booleans returned, for an `if` the parent reports: the `if`'s, then the `else`'s or the one in the
     * `return` after the `if`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     * @return ?array{int, int, bool} The positions of the two booleans, and whether either branch has more after its
     *     `return`. Null if the parent doesn't report the `if`.
     */
    private static function findReturns(File $phpcsFile, int $ifPointer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $ifOpener = $tokens[$ifPointer]['scope_opener'] ?? null;
        $ifCloser = $tokens[$ifPointer]['scope_closer'] ?? null;
        $first = is_int($ifOpener) ? self::findBooleanReturn($phpcsFile, $ifOpener + 1) : null;
        if (!is_int($ifCloser) || $first === null) {
            return null;
        }

        $hasMore = self::hasMoreInScope($phpcsFile, $first, $ifCloser);
        $next = SlevomatTokenHelper::findNextEffective($phpcsFile, $ifCloser + 1);
        if ($next === null || $tokens[$next]['code'] !== T_ELSE) {
            $second = self::findBooleanReturn($phpcsFile, $ifCloser + 1);

            return $second === null ? null : [$first, $second, $hasMore];
        }

        $elseOpener = $tokens[$next]['scope_opener'] ?? null;
        $elseCloser = $tokens[$next]['scope_closer'] ?? null;
        $second = is_int($elseOpener) ? self::findBooleanReturn($phpcsFile, $elseOpener + 1) : null;
        if (!is_int($elseCloser) || $second === null) {
            return null;
        }

        return [$first, $second, $hasMore || self::hasMoreInScope($phpcsFile, $second, $elseCloser)];
    }

    /**
     * Find the boolean in a `return true;` or `return false;` that starts at a position.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position to look from.
     * @return ?int The position of `true` or `false`, or null if the next statement isn't one of those.
     */
    private static function findBooleanReturn(File $phpcsFile, int $from): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $return = SlevomatTokenHelper::findNextEffective($phpcsFile, $from);
        $boolean = $return === null || $tokens[$return]['code'] !== T_RETURN
            ? null
            : SlevomatTokenHelper::findNextEffective($phpcsFile, $return + 1);
        if ($boolean === null || !in_array($tokens[$boolean]['code'], [T_TRUE, T_FALSE], true)) {
            return null;
        }

        $semicolon = SlevomatTokenHelper::findNextEffective($phpcsFile, $boolean + 1);

        return $semicolon !== null && $tokens[$semicolon]['code'] === T_SEMICOLON ? $boolean : null;
    }

    /**
     * Check whether a branch has more after its `return true;` or `return false;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $boolean The position of the returned boolean.
     * @param int $closer The position of the branch's closing brace.
     * @return bool True if it has.
     */
    private static function hasMoreInScope(File $phpcsFile, int $boolean, int $closer): bool
    {
        $semicolon = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $boolean + 1);

        return SlevomatTokenHelper::findNextEffective($phpcsFile, $semicolon + 1) !== $closer;
    }
}
