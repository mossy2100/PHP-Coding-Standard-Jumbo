<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PERCS31\Helpers\OperatorHelper;
use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireShortTernaryOperatorSniff as SlevomatSniff;

/**
 * Requires `$a ?: $b` instead of `$a ? $a : $b`, without crashing on a `?` that isn't a ternary's.
 *
 * PHP_CodeSniffer reads two other `?`s as a ternary's: the nullable type in a `set` hook's parameter, as in
 * `set(?int $value)`, as it doesn't know about hooks, and a partial function application's placeholder, as in
 * `foo(1, ?)` (PHP 8.6). The parent then looks for a `:` that isn't there, and the error stops the file being checked.
 * This sniff skips those `?`s, and leaves everything else to the parent.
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

        parent::process($phpcsFile, $inlineThenPointer);
    }
}
