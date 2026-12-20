<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\DocBlockHelper;
use PHP_CodeSniffer\Files\File;
use PhpCollective\Sniffs\WhiteSpace\DocBlockSpacingSniff as PhpCollectiveSniff;
use PHPCSUtils\Utils\Scopes;

/**
 * Disallows a blank line between a doc comment and the declaration it's for, including a property, a constant, an enum
 * and an enum case.
 *
 * PER Coding Style 3.1 has no rule for doc comments, so this is an extra rule. This extends
 * PhpCollective.WhiteSpace.DocBlockSpacing, which only checks a class, interface, trait or function. Its token list is
 * hard-coded in `register()`, which a ruleset can't change, so this only registers more tokens: a constant (`const`, in
 * a class or at file scope), an enum and an enum case, and a variable that's a property, promoted or not, so a local
 * variable's inline `@var` is left alone. The check itself is the parent's: from the start of the declaration's line,
 * the doc comment's end must be on the line before.
 *
 * A blank line between a doc comment and an attribute is Jumbo.Attributes.AttributeLayout's, so a declaration whose
 * line starts with an attribute is skipped. A heading that starts with `/***` isn't a doc comment, so it's left alone.
 */
class DocBlockSpacingSniff extends PhpCollectiveSniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_CONST, T_ENUM, T_ENUM_CASE, T_VARIABLE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent's $stackPtr has no type.
    public function process(File $phpcsFile, $stackPtr): void
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_VARIABLE && !self::isProperty($phpcsFile, $stackPtr)) {
            return;
        }

        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
        if ($first !== false && $phpcsFile->getTokens()[$first]['code'] === T_ATTRIBUTE) {
            return;
        }

        $closer = $phpcsFile->findPrevious(T_DOC_COMMENT_CLOSE_TAG, $stackPtr - 1);
        if (
            $closer !== false
            && DocBlockHelper::isHeading($phpcsFile, $phpcsFile->getTokens()[$closer]['comment_opener'])
        ) {
            return;
        }

        parent::process($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a variable is a property, or the first promoted one on a line of its own. The doc comment above a
     * line that also has the `function` keyword or another parameter on it is checked from there.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $varPtr The position of the variable.
     * @return bool True if it is.
     */
    private static function isProperty(File $phpcsFile, int $varPtr): bool
    {
        if (Scopes::isOOProperty($phpcsFile, $varPtr)) {
            return true;
        }

        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious([T_VARIABLE, T_FUNCTION], $varPtr - 1);

        return $previous !== false && $tokens[$previous]['line'] !== $tokens[$varPtr]['line']
            && ClassMembersHelper::isPromotedParameter($phpcsFile, $varPtr);
    }
}
