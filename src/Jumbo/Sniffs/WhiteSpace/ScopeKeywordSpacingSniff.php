<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\WhiteSpace\ScopeKeywordSpacingSniff as SquizSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks that a modifier, such as `public` or `static`, is followed by a single space.
 *
 * PER Coding Style 3.1, section 4.6, says all of a declaration's keywords MUST be on a single line. The parent only
 * measures the white space straight after a modifier, so it passes `public // Why.` with `static` on the next line.
 * This sniff reports what follows a modifier on a later line with a comment between them, without a fix, as that would
 * have to move the comment.
 */
class ScopeKeywordSpacingSniff extends SquizSniff
{
    /**
     * The tokens before a `static` that's a type or a class name, not a modifier.
     *
     * @var list<int|string>
     */
    private const array BEFORE_STATIC_TYPE = [T_NEW, T_INSTANCEOF, T_TYPE_UNION, T_NULLABLE, T_COLON];

    /**
     * The tokens after a `static` that's a type or a class name.
     *
     * @var list<int|string>
     */
    private const array AFTER_STATIC_TYPE = [T_DOUBLE_COLON, T_TYPE_UNION, T_OPEN_CURLY_BRACKET, T_SEMICOLON];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the modifier.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if (
            $next === false || $tokens[$next]['line'] === $tokens[$stackPtr]['line']
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $stackPtr + 1, $next) === false
            || !self::isModifier($phpcsFile, $stackPtr, $next)
        ) {
            parent::process($phpcsFile, $stackPtr);
            return;
        }

        $error = 'Scope keyword "%s" must be followed by a single space; found a comment and a new line';
        $phpcsFile->addError($error, $stackPtr, 'Incorrect', [$tokens[$stackPtr]['content']]);
    }

    /**
     * Check whether a keyword is a declaration's modifier, not a `static` that's a type or a class name, or the
     * visibility a trait's `as` clause sets.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @param int $next The position of the code after it.
     * @return bool True if it is.
     */
    private static function isModifier(File $phpcsFile, int $stackPtr, int $next): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $previousCode = $previous === false ? null : $tokens[$previous]['code'];
        if ($previousCode === T_AS) {
            return false;
        }

        return $tokens[$stackPtr]['code'] !== T_STATIC
            || (!in_array($previousCode, self::BEFORE_STATIC_TYPE, true)
                && !in_array($tokens[$next]['code'], self::AFTER_STATIC_TYPE, true));
    }
}
