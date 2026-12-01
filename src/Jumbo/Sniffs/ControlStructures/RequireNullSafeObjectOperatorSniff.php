<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PERCS31\Helpers\OperatorHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireNullSafeObjectOperatorSniff as SlevomatSniff;

/**
 * Requires `?->` where possible, without making a closure from a nullsafe call, which PHP rejects.
 *
 * The parent fixes `$a !== null ? $a->b(...) : null` to `$a?->b(...)`, but PHP doesn't allow a nullsafe call that makes
 * a closure: a first-class callable, as in `$a?->b(...)`, or a partial function application, as in `$a?->b(?)`
 * (PHP 8.6). So this sniff skips a comparison whose statement has a method call like that, and leaves everything else
 * to the parent.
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
        if (self::hasClosureMethodCall($phpcsFile, $identicalPointer)) {
            return $identicalPointer + 1;
        }

        return parent::process($phpcsFile, $identicalPointer);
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
        for ($i = ($identicalPointer + 1); $i <= $end; $i++) {
            $closer = $tokens[$i]['parenthesis_closer'] ?? null;
            if ($tokens[$i]['code'] !== T_OPEN_PARENTHESIS || !is_int($closer)) {
                continue;
            }

            $name = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($i - 1), null, true);
            $operator
                = $name === false ? false : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($name - 1), null, true);
            $isMethodCall = $name !== false && $operator !== false && $tokens[$name]['code'] === T_STRING
                && in_array($tokens[$operator]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true);
            if (!$isMethodCall) {
                continue;
            }

            // A first-class callable is `...` alone, not `...$arguments`, which unpacks them.
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($i + 1), $closer, true);
            $isFirstClass = $first !== false && $tokens[$first]['code'] === T_ELLIPSIS
                && $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($first + 1), null, true) === $closer;
            if ($isFirstClass) {
                return true;
            }

            for ($j = ($i + 1); $j < $closer; $j++) {
                if (OperatorHelper::isPlaceholder($phpcsFile, $j)) {
                    return true;
                }
            }
        }

        return false;
    }
}
