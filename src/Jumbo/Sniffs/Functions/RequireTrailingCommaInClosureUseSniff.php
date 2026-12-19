<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires a trailing comma after the last variable in a closure's `use` list split over lines.
 *
 * PER Coding Style 3.1, section 2.6, says the last item of a list split across lines MUST have a trailing comma.
 *
 * SlevomatCodingStandard.Functions.RequireTrailingCommaInClosureUse makes this check too, but it takes a comment after
 * the last variable for the last item. So it reports `$b, // Why.`, and its fix adds a second comma, which is a parse
 * error.
 */
class RequireTrailingCommaInClosureUseSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_MISSING_TRAILING_COMMA = 'MissingTrailingComma';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLOSURE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $parametersCloser = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        if (!is_int($parametersCloser)) {
            return;
        }

        $use = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $parametersCloser + 1, null, true);
        if ($use === false || $tokens[$use]['code'] !== T_USE) {
            return;
        }

        $opener = $tokens[$use]['parenthesis_opener'] ?? null;
        $closer = $tokens[$use]['parenthesis_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['line'] === $tokens[$closer]['line']) {
            return;
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, $opener, true);
        if ($last === false || $tokens[$last]['code'] !== T_VARIABLE) {
            return;
        }

        $error = 'A closure\'s use list split over lines must have a trailing comma after its last variable';
        if ($phpcsFile->addFixableError($error, $last, self::CODE_MISSING_TRAILING_COMMA)) {
            $phpcsFile->fixer->addContent($last, ',');
        }
    }
}
