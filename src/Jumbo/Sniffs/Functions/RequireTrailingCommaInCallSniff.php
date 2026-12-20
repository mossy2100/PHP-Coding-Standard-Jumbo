<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\FunctionSignatureHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Functions\RequireTrailingCommaInCallSniff as SlevomatSniff;

/**
 * Requires a trailing comma after the last argument of a call split across lines, but not after the `...` of a
 * first-class callable.
 *
 * PER Coding Style 3.1, section 2.6, says the last item of a list split across lines MUST have a trailing comma. This
 * extends SlevomatCodingStandard.Functions.RequireTrailingCommaInCall, and skips two things the parent takes for a
 * call's arguments:
 * - The parameter list of a function that returns by reference, as in `function &foo(`, or of a `set` hook.
 * - A first-class callable, as in `foo(...)`. The parent reads the `...` as the last argument, so when one is split
 *   over lines, its fix adds a comma after it, giving `...,`, which is a parse error.
 *   Universal.WhiteSpace.FirstClassCallableSpacing reports the split, and fixes it to `foo(...)`.
 */
class RequireTrailingCommaInCallSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $parenthesisOpenerPointer The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $parenthesisOpenerPointer): void
    {
        if (
            TokenHelper::findCallableEllipsis($phpcsFile, $parenthesisOpenerPointer) !== null
            || FunctionSignatureHelper::isParameterList($phpcsFile, $parenthesisOpenerPointer)
        ) {
            return;
        }

        parent::process($phpcsFile, $parenthesisOpenerPointer);
    }
}
