<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks the layout of a block comment, `/* ... *\/`.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule. A docblock, `/** ... *\/`, isn't checked.
 *
 * In a block comment over several lines, each line after the first is indented at least as far as the line the `/*`
 * is on. A blank line is allowed. A `*\/` on a line by itself lines up with the `/*`. Text may share a line with the
 * `/*` or the `*\/`. Where the `/*` itself goes is checked by Jumbo.WhiteSpace.ScopeIndent, as for a statement. A
 * comment with a `*` starting each line is allowed, and its `*\/` may be one column to the right, under the stars.
 *
 * A block comment on one line has one space after `/*` and one before `*\/`, as in `/* Text *\/`. The space between the
 * comment and the code beside it on its line isn't checked.
 *
 * The fix corrects the spaces and the indents.
 */
class BlockCommentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_CLOSER_NOT_ALIGNED = 'CloserNotAligned';
    public const string CODE_CONTENT_INDENT = 'ContentIndent';
    public const string CODE_SPACING_INSIDE = 'SpacingInside';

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
        $content = $tokens[$stackPtr]['content'];
        if (!str_starts_with($content, '/*') || str_starts_with($content, '/**')) {
            return;
        }

        if (str_contains($content, '*/')) {
            self::checkOneLine($phpcsFile, $stackPtr);

            return;
        }

        // Each line of a comment over several lines is a token of its own.
        $last = $stackPtr;
        while (
            isset($tokens[($last + 1)]) && $tokens[($last + 1)]['code'] === T_COMMENT
            && !str_contains($tokens[$last]['content'], '*/')
        ) {
            $last++;
        }

        if (str_contains($tokens[$last]['content'], '*/')) {
            self::checkLines($phpcsFile, $stackPtr, $last);
        }
    }

    /**
     * Check a block comment over several lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the comment's first line.
     * @param int $last The position of the comment's last line.
     */
    private static function checkLines(File $phpcsFile, int $first, int $last): void
    {
        $tokens = $phpcsFile->getTokens();
        $lineStart = $phpcsFile->findFirstOnLine(T_WHITESPACE, $first, true);
        assert(is_int($lineStart));

        // The stars of a comment with one on each line are a column to the right of the /*, and its closer may be too.
        $column = $tokens[$lineStart]['column'];
        $hasStars = true;
        for ($i = ($first + 1); $i < $last; $i++) {
            $text = trim($tokens[$i]['content']);
            $hasStars = $hasStars && ($text === '' || $text[0] === '*');
        }

        $isCloserAlone = trim($tokens[$last]['content']) === '*/';
        $end = $isCloserAlone ? $last : ($last + 1);
        for ($i = ($first + 1); $i < $end; $i++) {
            $line = $tokens[$i]['content'];
            $indent = strlen($line) - strlen(ltrim($line, ' '));
            if (trim($line) === '' || $indent >= ($column - 1)) {
                continue;
            }

            $error = 'Block comment line indented incorrectly; expected at least %s spaces, found %s';
            $data = [($column - 1), $indent];
            if ($phpcsFile->addFixableError($error, $i, self::CODE_CONTENT_INDENT, $data)) {
                $phpcsFile->fixer->replaceToken($i, str_repeat(' ', ($column - 1)) . ltrim($line, ' '));
            }
        }

        if (!$isCloserAlone) {
            return;
        }

        $closer = $tokens[$last]['content'];
        $indent = strlen($closer) - strlen(ltrim($closer, ' '));
        $expected = $column - 1;
        if ($indent === $expected || ($hasStars && $last > ($first + 1) && $indent === $column)) {
            return;
        }

        $error = 'The */ of a block comment must line up with its /*; expected %s spaces, found %s';
        if ($phpcsFile->addFixableError($error, $last, self::CODE_CLOSER_NOT_ALIGNED, [$expected, $indent])) {
            $phpcsFile->fixer->replaceToken($last, str_repeat(' ', $expected) . ltrim($closer, ' '));
        }
    }

    /**
     * Check a block comment on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private static function checkOneLine(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $content = rtrim($tokens[$stackPtr]['content']);
        $text = trim(substr($content, 2, -2));
        if ($text === '' || $content === "/* {$text} */") {
            return;
        }

        $error = 'A block comment on one line must have one space after /* and one before */';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_SPACING_INSIDE)) {
            $rest = substr($tokens[$stackPtr]['content'], strlen($content));
            $phpcsFile->fixer->replaceToken($stackPtr, "/* {$text} */{$rest}");
        }
    }
}
