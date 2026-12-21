<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks a single-line comment's marker: `//`, not `#`, with a space on each side of it.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule. Each check has its own code:
 * - HashComment: `# Text` is fixed to `// Text`. Only the marker changes, never the comment's text; a space is added
 *   after `//` when the text starts straight after the `#`. The words in `exceptions`, such as `#region`, are allowed.
 *   An exception is a whole word after the `#` and any spaces, matched in any case, then a space or the end of the
 *   line. With the default, `#region Constants`, `#endregion`, `#Region` and `# region` are allowed, as editors fold
 *   code on them, and Jumbo.Commenting.Region fixes their form. `#regional` isn't one. An attribute (`#[...]`) isn't a
 *   comment, and a shebang line comes before `<?php`, so neither is checked.
 * - NoSpaceBefore: `$a = 1;// Text` is fixed to `$a = 1; // Text`. More than one space is allowed, so comments after
 *   lines of different lengths can be lined up in a column. In Jumbo, Jumbo.WhiteSpace.DuplicateSpaces leaves those
 *   spaces alone, with `ignoreSpacesBeforeComment`. A `#` comment is checked too. A comment straight after a comma is
 *   left to Universal.WhiteSpace.CommaSpacing, which adds the space.
 * - NoSpaceAfter: `//Text` is fixed to `// Text`, and `///Text` to `// /Text`, so no slash is lost. More than one space
 *   is allowed, for an indented list or other layout. A line of slashes, which divides one part of a file from the
 *   next, is left alone. So is a `#` comment, which HashComment makes a `//` one, with the space.
 *
 * This replaces Squiz.Commenting.InlineComment, whose fix deletes every slash from a line of them, and which skips a
 * comment after a `}`.
 *
 * Where a comment on a line of its own goes is checked by Jumbo.WhiteSpace.ScopeIndent, and a block comment's layout by
 * Jumbo.Commenting.BlockComment. The space after a PHP open tag isn't checked.
 */
class SingleLineCommentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_HASH_COMMENT = 'HashComment';
    public const string CODE_NO_SPACE_BEFORE = 'NoSpaceBefore';
    public const string CODE_NO_SPACE_AFTER = 'NoSpaceAfter';

    /**
     * The words allowed straight after `#`, as a comma-separated list. It's null if a `phpcs:set` comment clears it.
     */
    public ?string $exceptions = 'region,endregion';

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
        $this->checkHash($phpcsFile, $stackPtr);
        self::checkSpaces($phpcsFile, $stackPtr);
    }

    /**
     * Report a `#` comment, unless its first word is an exception, and fix it to `//`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private function checkHash(File $phpcsFile, int $stackPtr): void
    {
        // The original content, as the tab width setting replaces a tab in the comment's text with spaces.
        $token = $phpcsFile->getTokens()[$stackPtr];
        $content = $token['orig_content'] ?? $token['content'];
        if (!str_starts_with($content, '#')) {
            return;
        }

        $text = substr($content, 1);
        $firstWord = strtolower(preg_split('/[ \t\r\n]/', ltrim($text, " \t"), 2)[0] ?? '');
        if ($firstWord !== '' && in_array($firstWord, $this->exceptionList(), true)) {
            return;
        }

        $error = 'Use // for a comment, not #';
        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_HASH_COMMENT)) {
            return;
        }

        $separator = $text === '' || in_array($text[0], [' ', "\t", "\r", "\n"], true) ? '' : ' ';
        $phpcsFile->fixer->replaceToken($stackPtr, "//{$separator}{$text}");
    }

    /**
     * Report a missing space between code and a comment after it, and between `//` and the comment's text.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private static function checkSpaces(File $phpcsFile, int $stackPtr): void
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

    /**
     * Get the exception words from the comma-separated property.
     *
     * @return list<string> The words in lower case, with empty items dropped.
     */
    private function exceptionList(): array
    {
        $words = array_map(
            static fn(string $word): string => strtolower(trim($word)),
            explode(',', $this->exceptions ?? ''),
        );

        return array_values(array_filter($words, static fn(string $word): bool => $word !== ''));
    }
}
