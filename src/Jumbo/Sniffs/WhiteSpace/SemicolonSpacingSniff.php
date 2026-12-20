<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\WhiteSpace\SemicolonSpacingSniff as SquizSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows white space before a semicolon.
 *
 * The parent's fix puts the semicolon straight after the code, so it moves a comment between the two to after the
 * statement. This sniff reports that one without a fix. In a `for` header, a semicolon may follow a block comment, and
 * the parent moves one that follows a `//` comment up to the code.
 */
class SemicolonSpacingSniff extends SquizSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the semicolon.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $code = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $opener = array_key_last($tokens[$stackPtr]['nested_parenthesis'] ?? []);
        $owner = $opener === null ? null : $tokens[$opener]['parenthesis_owner'] ?? null;
        $isInForHeader = is_int($owner) && $tokens[$owner]['code'] === T_FOR;
        $isAfterComment = isset(Tokens::COMMENT_TOKENS[$tokens[$stackPtr - 1]['code']]);
        if ($isInForHeader && $isAfterComment && $tokens[$stackPtr - 1]['line'] === $tokens[$stackPtr]['line']) {
            return;
        }

        if (
            $code === false || $isInForHeader
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $code + 1, $stackPtr) === false
        ) {
            parent::process($phpcsFile, $stackPtr);

            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            fn(File $file) => parent::process($file, $stackPtr),
            [$tokens[$stackPtr]['line']],
            'Incorrect',
        );
    }
}
