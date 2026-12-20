<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\TernaryHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TernaryOperatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireNullSafeObjectOperatorSniff as SlevomatSniff;

/**
 * Requires `?->` where possible, without the parent's fixes that PHP rejects, or that change what the code does.
 *
 * It skips:
 * - A comparison whose statement has a method call that makes a closure: a first-class callable, as in `$a->b(...)`,
 *   or a partial function application, as in `$a->b(?)` (PHP 8.6). PHP doesn't allow a nullsafe call like that.
 * - A tested expression with a call, as in `$c->find() !== null ? $c->find()->id : null`. The fix, `$c->find()?->id`,
 *   calls it once, not twice.
 * - A ternary whose default isn't `null`, as in `$a !== null ? $a->name : 'none'`. The fix, `$a?->name ?? 'none'`,
 *   gives `'none'` where `$a->name` is `null`, and hides the warning for an undefined property.
 *
 * A ternary or condition with a comment in it is reported without a fix, as the parent's would delete the comment.
 * Everything else is left to the parent.
 */
class RequireNullSafeObjectOperatorSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $identicalPointer The position of the `===` or `!==`.
     * @return int The position to carry on from.
     */
    public function process(File $phpcsFile, int $identicalPointer): int
    {
        if (
            self::hasClosureMethodCall($phpcsFile, $identicalPointer)
            || self::testsCallOrNonNullDefault($phpcsFile, $identicalPointer)
        ) {
            return $identicalPointer + 1;
        }

        $start = TernaryHelper::findStart($phpcsFile, $identicalPointer);
        $end = TernaryHelper::findEnd($phpcsFile, $identicalPointer);
        if (!TernaryHelper::hasComment($phpcsFile, $start, $end)) {
            return parent::process($phpcsFile, $identicalPointer);
        }

        $tokens = $phpcsFile->getTokens();
        $next = $identicalPointer + 1;
        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            function (File $file) use ($identicalPointer, &$next): void {
                $next = parent::process($file, $identicalPointer);
            },
            range($tokens[$start]['line'], $tokens[$end]['line']),
            self::CODE_REQUIRED_NULL_SAFE_OBJECT_OPERATOR,
        );

        return $next;
    }

    /**
     * Check whether a comparison with `null` tests an expression with a call, or starts a ternary whose default, after
     * the `:` of a `!==` test, isn't `null`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $identicalPointer The position of the `===` or `!==`.
     * @return bool True if it does either.
     */
    private static function testsCallOrNonNullDefault(File $phpcsFile, int $identicalPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $before = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $identicalPointer - 1);
        $after = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $identicalPointer + 1);
        if ($tokens[$after]['code'] === T_NULL) {
            [$hasCall] = self::readChain($phpcsFile, $before, -1);
            $next = SlevomatTokenHelper::findNextEffective($phpcsFile, $after + 1);
        } elseif ($tokens[$before]['code'] === T_NULL) {
            [$hasCall, $end] = self::readChain($phpcsFile, $after, 1);
            $next = SlevomatTokenHelper::findNextEffective($phpcsFile, $end + 1);
        } else {
            return false;
        }

        if ($hasCall) {
            return true;
        }

        $isNotNullTernary = $next !== null && $tokens[$next]['code'] === T_INLINE_THEN
            && $tokens[$identicalPointer]['code'] === T_IS_NOT_IDENTICAL;
        if (!$isNotNullTernary) {
            return false;
        }

        $inlineElse = TernaryOperatorHelper::getElsePointer($phpcsFile, $next);
        $default = SlevomatTokenHelper::findNextEffective($phpcsFile, $inlineElse + 1);

        return $default === null || $tokens[$default]['code'] !== T_NULL
            || $default !== TernaryOperatorHelper::getEndPointer($phpcsFile, $next, $inlineElse);
    }

    /**
     * Read the variable, property, or call chain tested against `null`, from its end back, or from its start on.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of its token next to the `===` or `!==`.
     * @param int $step -1 to read back, or 1 to read on.
     * @return array{bool, int} Whether it has a parenthesis, as a call does, and the position of its far end.
     */
    private static function readChain(File $phpcsFile, int $from, int $step): array
    {
        $tokens = $phpcsFile->getTokens();
        $parts = [
            T_VARIABLE,
            T_STRING,
            T_NAME_QUALIFIED,
            T_NAME_FULLY_QUALIFIED,
            T_NAME_RELATIVE,
            T_SELF,
            T_STATIC,
            T_PARENT,
            T_DOLLAR,
            T_OBJECT_OPERATOR,
            T_NULLSAFE_OBJECT_OPERATOR,
            T_DOUBLE_COLON,
        ];
        $hasCall = false;
        $end = $from;
        for ($i = $from; $i >= 0 && $i < $phpcsFile->numTokens; $i += $step) {
            $code = $tokens[$i]['code'];
            $jump = $step < 0 ? TokenHelper::findOpener($tokens[$i]) : TokenHelper::findCloser($tokens[$i]);
            $isBracket = in_array(
                $code,
                [
                    T_OPEN_PARENTHESIS,
                    T_CLOSE_PARENTHESIS,
                    T_OPEN_SQUARE_BRACKET,
                    T_CLOSE_SQUARE_BRACKET,
                    T_OPEN_CURLY_BRACKET,
                    T_CLOSE_CURLY_BRACKET,
                ],
                true,
            );
            if ($isBracket && $jump !== null) {
                $hasCall = $hasCall || $code === T_OPEN_PARENTHESIS || $code === T_CLOSE_PARENTHESIS;
                $i = $jump;
                $end = $i;

                continue;
            }

            if (!in_array($code, $parts, true)) {
                break;
            }

            $end = $i;
        }

        return [$hasCall, $end];
    }

    /**
     * Check whether the statement after a comparison has a method call that makes a closure, as in `$a->b(...)` or
     * `$a->b(?)`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $identicalPointer The position of the `===` or `!==`.
     * @return bool True if it has.
     */
    private static function hasClosureMethodCall(File $phpcsFile, int $identicalPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findEndOfStatement($identicalPointer);
        for ($i = $identicalPointer + 1; $i <= $end; $i++) {
            $closer = $tokens[$i]['parenthesis_closer'] ?? null;
            if ($tokens[$i]['code'] !== T_OPEN_PARENTHESIS || !is_int($closer)) {
                continue;
            }

            $name = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
            $operator = $name === false ? false : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $name - 1, null, true);
            $isMethodCall = $name !== false && $operator !== false && $tokens[$name]['code'] === T_STRING
                && in_array($tokens[$operator]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true);
            if (!$isMethodCall) {
                continue;
            }

            // A first-class callable is `...` alone, not `...$arguments`, which unpacks them.
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, $closer, true);
            $isFirstClass = $first !== false && $tokens[$first]['code'] === T_ELLIPSIS
                && $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $first + 1, null, true) === $closer;
            if ($isFirstClass) {
                return true;
            }

            for ($j = $i + 1; $j < $closer; $j++) {
                if (OperatorHelper::isPlaceholder($phpcsFile, $j)) {
                    return true;
                }
            }
        }

        return false;
    }
}
