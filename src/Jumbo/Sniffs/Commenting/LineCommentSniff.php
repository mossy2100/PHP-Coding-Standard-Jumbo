<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Requires a space on each side of a comment's `//`: one between it and code before it on the line, and one between it
 * and its text.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule.
 *
 * - NoSpaceBefore: `$a = 1;// Text` is fixed to `$a = 1; // Text`. More than one space is allowed, so comments after
 *   lines of different lengths can be lined up in a column. In Jumbo, Jumbo.WhiteSpace.DuplicateSpaces leaves those
 *   spaces alone, with `ignoreSpacesBeforeComment`. A `#` comment is checked too. A comment straight after a comma is
 *   left to Universal.WhiteSpace.CommaSpacing, which adds the space.
 * - NoSpaceAfter: `//Text` is fixed to `// Text`, and `///Text` to `// /Text`, so no slash is lost. More than one space
 *   is allowed, for an indented list or other layout. A line of slashes, which divides one part of a file from the
 *   next, is left alone. So is a `#` comment, which Jumbo.Commenting.DisallowHashComments makes a `//` one.
 *
 * This replaces Squiz.Commenting.InlineComment, whose fix deletes every slash from a line of them, and which skips a
 * comment after a `}`.
 *
 * Where a comment on a line of its own goes is checked by Jumbo.WhiteSpace.ScopeIndent, and a block comment's layout by
 * Jumbo.Commenting.BlockComment. The space after a PHP open tag isn't checked.
 */
class LineCommentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NO_SPACE_BEFORE = 'NoSpaceBefore';
    public const string CODE_NO_SPACE_AFTER = 'NoSpaceAfter';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_COMMENT];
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

        // The original content, as the tab width setting replaces a tab in the comment's text with spaces.
        $content = $tokens[$stackPtr]['orig_content'] ?? $tokens[$stackPtr]['content'];
        $isSlashes = str_starts_with($content, '//');
        if (!$isSlashes && !str_starts_with($content, '#')) {
            return;
        }

        $previous = $tokens[$stackPtr - 1];
        if (
            !in_array($previous['code'], [T_WHITESPACE, T_OPEN_TAG, T_COMMA], true)
            && $previous['line'] === $tokens[$stackPtr]['line']
        ) {
            $error = 'Expected a space before a comment after code; found none';
            if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_NO_SPACE_BEFORE)) {
                $phpcsFile->fixer->addContentBefore($stackPtr, ' ');
            }
        }

        $text = substr($content, 2);
        if ($isSlashes && preg_match('~^(?:\s|/*\s*$)~', $text) !== 1) {
            $error = 'Expected a space between // and the comment\'s text; found none';
            if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_NO_SPACE_AFTER)) {
                $phpcsFile->fixer->replaceToken($stackPtr, "// {$text}");
            }
        }
    }
}
