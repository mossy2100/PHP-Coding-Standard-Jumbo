<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PhpCollective\Sniffs\WhiteSpace\EmptyLinesSniff as PhpCollectiveSniff;

/**
 * Disallows more than one blank line in a row, after a comment too.
 *
 * The parent looks for three line breaks in a row, each a white space token of its own. PHP_CodeSniffer keeps the line
 * break after a `//` or `#` comment in the comment's token, so the parent missed two blank lines after one. This sniff
 * checks those, and leaves everything else to the parent.
 *
 * The blank lines in an empty body in braces aren't reported, as Jumbo.WhiteSpace.BlockBody reports the body, however
 * many it has, and its fix removes them.
 */
class EmptyLinesSniff extends PhpCollectiveSniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_WHITESPACE, T_COMMENT, ...array_values(Tokens::PHPCS_ANNOTATION_TOKENS)];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent has no type, so int is a fatal.
    public function process(File $phpcsFile, $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_WHITESPACE) {
            if (!self::isInEmptyBody($phpcsFile, $stackPtr)) {
                parent::process($phpcsFile, $stackPtr);
            }

            return;
        }

        // A blank line inside a block comment is a comment token too, so only white space counts.
        $eol = $phpcsFile->eolChar;
        $isSurplus = str_ends_with($tokens[$stackPtr]['content'], $eol);
        foreach ([$stackPtr + 1, $stackPtr + 2] as $ptr) {
            $isSurplus
                = $isSurplus && ($tokens[$ptr]['code'] ?? null) === T_WHITESPACE && $tokens[$ptr]['content'] === $eol;
        }

        if ($isSurplus) {
            $error = 'Found more than a single empty line between content';
            if ($phpcsFile->addFixableError($error, $stackPtr + 2, 'EmptyLines')) {
                $phpcsFile->fixer->replaceToken($stackPtr + 2, '');
            }
        }
    }

    /**
     * Check whether a white space token is inside an empty body in braces, with only white space between them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the white space token.
     * @return bool True if it is.
     */
    private static function isInEmptyBody(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $phpcsFile->findPrevious(T_WHITESPACE, $stackPtr - 1, null, true);
        $closer = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);

        return $opener !== false && $closer !== false && $tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET
            && ($tokens[$opener]['bracket_closer'] ?? null) === $closer;
    }
}
