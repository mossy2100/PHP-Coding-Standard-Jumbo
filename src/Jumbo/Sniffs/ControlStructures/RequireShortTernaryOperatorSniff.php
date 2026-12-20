<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TernaryHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\TernaryOperatorHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireShortTernaryOperatorSniff as SlevomatSniff;

/**
 * Requires `$a ?: $b` instead of `$a ? $a : $b`, without crashing on a `?` that isn't a ternary's, or a fix that
 * changes what the code does.
 *
 * PHP_CodeSniffer reads two other `?`s as a ternary's: the nullable type in a `set` hook's parameter, as in
 * `set(?int $value)`, as it doesn't know about hooks, and a partial function application's placeholder, as in
 * `foo(1, ?)` (PHP 8.6). The parent then looks for a `:` that isn't there, and the error stops the file being checked.
 * This sniff skips those `?`s.
 *
 * It reports these without a fix:
 * - A condition with a call, `new`, `++`, or the like, as in `foo() ? foo() : 1`, as `foo() ?: 1` runs it once, not
 *   twice, and only a person knows whether that's the same.
 * - A ternary with a comment after its `?`, which the fix could delete, or leave the code after it commented out.
 *
 * Everything else is left to the parent.
 */
class RequireShortTernaryOperatorSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $inlineThenPointer The position of the `?`.
     */
    public function process(File $phpcsFile, int $inlineThenPointer): void
    {
        if (
            PropertyHookHelper::isHookParameterType($phpcsFile, $inlineThenPointer)
            || OperatorHelper::isPlaceholder($phpcsFile, $inlineThenPointer)
        ) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $start = TernaryHelper::findStart($phpcsFile, $inlineThenPointer);
        $inlineElse = TernaryOperatorHelper::getElsePointer($phpcsFile, $inlineThenPointer);
        $end = TernaryOperatorHelper::getEndPointer($phpcsFile, $inlineThenPointer, $inlineElse);
        $isSafe = !TernaryHelper::hasSideEffect($phpcsFile, $start, $inlineThenPointer)
            && !TernaryHelper::hasComment($phpcsFile, $inlineThenPointer, $end);
        if ($isSafe) {
            parent::process($phpcsFile, $inlineThenPointer);

            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            fn(File $file) => parent::process($file, $inlineThenPointer),
            [$tokens[$inlineThenPointer]['line']],
            self::CODE_REQUIRED_SHORT_TERNARY_OPERATOR,
        );
    }
}
