<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\ControlStructures\LanguageConstructWithParenthesesSniff as SlevomatSniff;

/**
 * Disallows parentheses around the argument of a language construct, such as `echo('x')`, except `exit` and `die`.
 *
 * SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses reports `die()` and fixes it to `die`.
 * PER Coding Style 3.1, section 4.7, says `exit()` and `die()` SHOULD always have parentheses, which
 * Universal.PHP.RequireExitDieParentheses checks, so the two sniffs would undo each other's fixes. This sniff registers
 * every token the parent does except `exit` and `die`.
 *
 * It also allows the parentheses around a closure with attributes, as in `return (` then `#[Pure]`. Section 12.2 puts
 * the attribute on its own line, and a line break after `return` isn't allowed, so Jumbo.Attributes.AttributeLayout
 * adds those parentheses. Everything else is left to the parent.
 */
class LanguageConstructWithParenthesesSniff extends SlevomatSniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int, int|string>
     */
    public function register(): array
    {
        return array_values(array_filter(parent::register(), static fn(int|string $token): bool => $token !== T_EXIT));
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $languageConstructPointer The position of the language construct.
     */
    public function process(File $phpcsFile, int $languageConstructPointer): void
    {
        // The parentheses around a closure with attributes start with an attribute block.
        $tokens = $phpcsFile->getTokens();
        $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($languageConstructPointer + 1), null, true);
        if ($opener !== false && $tokens[$opener]['code'] === T_OPEN_PARENTHESIS) {
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($opener + 1), null, true);
            if ($first !== false && $tokens[$first]['code'] === T_ATTRIBUTE) {
                return;
            }
        }

        parent::process($phpcsFile, $languageConstructPointer);
    }
}
