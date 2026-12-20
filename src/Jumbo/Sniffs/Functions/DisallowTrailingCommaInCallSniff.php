<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\FunctionSignatureHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\Functions\DisallowTrailingCommaInCallSniff as SlevomatSniff;

/**
 * Disallows a trailing comma after the last argument of a call, unless the argument list is split across lines.
 *
 * PER Coding Style 3.1, section 2.6, says the last item of a list MUST NOT have a trailing comma unless the list is
 * split across lines. Section 4.7 says a single argument split across lines, such as an array or a closure, doesn't
 * split the argument list. So in `foo([` ... `],);` the list isn't split, and the comma isn't allowed.
 *
 * This extends SlevomatCodingStandard.Functions.DisallowTrailingCommaInCall, and changes three things:
 * - Which lists are checked. The parent checks every call, or with its onlySingleLine property, only one whose
 *   parentheses are on the same line, which misses `],);`. This sniff skips a split list, where the first argument
 *   starts a line, the closing parenthesis does, or an argument starts on a later line than the one before it ends,
 *   and leaves the rest to the parent, with onlySingleLine off.
 * - The fix when a comment follows the comma, as in `foo($a,` then a block comment then `);`. The parent's fix removes
 *   everything from the comma to the closing parenthesis, comment and all. This sniff reports that comma itself, and
 *   removes only the comma.
 * - A parameter list is skipped. The parent takes one for a call's arguments when the function returns by reference, as
 *   in `function &foo(`, and a `set` hook's.
 */
class DisallowTrailingCommaInCallSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $parenthesisOpenerPointer The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $parenthesisOpenerPointer): void
    {
        $closer = $phpcsFile->getTokens()[$parenthesisOpenerPointer]['parenthesis_closer'] ?? null;
        if (
            !is_int($closer) || LayoutHelper::isSplitList($phpcsFile, $parenthesisOpenerPointer, $closer)
            || FunctionSignatureHelper::isParameterList($phpcsFile, $parenthesisOpenerPointer)
        ) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $comma = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, null, true);
        if (
            $comma === false || $tokens[$comma]['code'] !== T_COMMA
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $comma + 1, $closer) === false
        ) {
            parent::process($phpcsFile, $parenthesisOpenerPointer);
            return;
        }

        if (!self::isCall($phpcsFile, $parenthesisOpenerPointer)) {
            return;
        }

        $error = 'The last item in a function call argument list that isn\'t split over lines must not have a trailing '
            . 'comma';
        if ($phpcsFile->addFixableError($error, $comma, self::CODE_DISALLOWED_TRAILING_COMMA)) {
            $phpcsFile->fixer->replaceToken($comma, '');
        }
    }

    /**
     * Check whether parentheses are a call's, as the parent decides it: after a name, a variable, `isset`, `unset`, a
     * closing parenthesis or a class keyword, and not in a function's declaration.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     * @return bool True if the parent would check them.
     */
    private static function isCall(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $callCodes = [
            ...SlevomatTokenHelper::NAME_TOKEN_CODES,
            T_STRING,
            T_VARIABLE,
            T_ISSET,
            T_UNSET,
            T_CLOSE_PARENTHESIS,
            ...SlevomatTokenHelper::CLASS_KEYWORD_CODES,
        ];
        $before = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $opener - 1);
        if ($before === null || !in_array($tokens[$before]['code'], $callCodes, true)) {
            return false;
        }

        $function = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $before - 1);

        return $function === null
            || !in_array($tokens[$function]['code'], SlevomatTokenHelper::FUNCTION_TOKEN_CODES, true);
    }
}
