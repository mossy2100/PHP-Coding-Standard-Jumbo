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
 * `/*` or the `*\/`. Where the `/*` itself goes is checked by Jumbo.WhiteSpace.ScopeIndent, as for a statement. The fix
 * moves every line by the number of columns that the furthest out needs, so the text keeps its own layout.
 *
 * In a comment with a `*` starting each line, the stars and the `*\/` line up under the `*` of the `/*`, as in a
 * docblock. Where one star is two or more columns further in than another, they're the bullets of a list, so it's
 * checked as any other text.
 *
 * A block comment on one line has one space after `/*` and one before `*\/`, as in `/* Text *\/`. One at the end of a
 * line of code has at least one space before it, as for a `//` comment. The space between a comment and code after it
 * on its line isn't checked.
 */
class BlockCommentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_CLOSER_NOT_ALIGNED = 'CloserNotAligned';
    public const string CODE_CONTENT_INDENT = 'ContentIndent';
    public const string CODE_NO_SPACE_BEFORE = 'NoSpaceBefore';
    public const string CODE_STAR_NOT_ALIGNED = 'StarNotAligned';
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
            self::checkSpaceBefore($phpcsFile, $stackPtr);

            return;
        }

        // Each line of a comment over several lines is a token of its own.
        $last = $stackPtr;
        while (
            isset($tokens[$last + 1]) && $tokens[$last + 1]['code'] === T_COMMENT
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

        // The indent of each line with text after the first.
        $column = $tokens[$lineStart]['column'];
        $isCloserAlone = trim($tokens[$last]['content']) === '*/';
        $end = $isCloserAlone ? $last : $last + 1;
        $indents = [];
        $hasStars = true;
        for ($i = $first + 1; $i < $end; $i++) {
            $text = trim($tokens[$i]['content']);
            if ($text !== '') {
                $indents[$i] = self::findIndent($tokens[$i]['content']);
                $hasStars = $hasStars && $text[0] === '*';
            }
        }

        $hasStars = $hasStars && $indents !== [];
        if ($hasStars && $lineStart === $first && max($indents) - min($indents) < 2) {
            self::checkStars($phpcsFile, $indents, $isCloserAlone ? $last : null, $column);

            return;
        }

        self::checkIndents($phpcsFile, $indents, $column - 1);
        if (!$isCloserAlone) {
            return;
        }

        // The closer may be under the stars, one column further in.
        $indent = self::findIndent($tokens[$last]['content']);
        if ($indent !== $column - 1 && (!$hasStars || $indent !== $column)) {
            $error = 'The */ of a block comment must line up with its /*; expected an indent of %s, found %s';
            $data = [$column - 1, $indent];
            if ($phpcsFile->addFixableError($error, $last, self::CODE_CLOSER_NOT_ALIGNED, $data)) {
                self::setIndent($phpcsFile, $last, $column - 1);
            }
        }
    }

    /**
     * Check that the lines of a block comment are indented far enough, and move them together if one isn't.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array<int, int> $indents The indent of each line with text after the first, by the line's position.
     * @param int $expected The least indent a line may have.
     */
    private static function checkIndents(File $phpcsFile, array $indents, int $expected): void
    {
        $isFix = false;
        foreach ($indents as $line => $indent) {
            if ($indent < $expected) {
                $error = 'Block comment line indented incorrectly; expected at least %s spaces, found %s';
                $data = [$expected, $indent];
                $isFix = $phpcsFile->addFixableError($error, $line, self::CODE_CONTENT_INDENT, $data) || $isFix;
            }
        }

        if (!$isFix) {
            return;
        }

        $shift = $expected - min($indents);
        $phpcsFile->fixer->beginChangeset();
        foreach ($indents as $line => $indent) {
            self::setIndent($phpcsFile, $line, $indent + $shift);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check that the stars of a block comment with one on each line, and its `*\/`, line up.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array<int, int> $indents The indent of each line with a star after the first, by the line's position.
     * @param ?int $closer The position of the line with the `*\/`, if it's on a line of its own.
     * @param int $expected The indent they must have.
     */
    private static function checkStars(File $phpcsFile, array $indents, ?int $closer, int $expected): void
    {
        $error = 'The stars of a block comment must line up; expected an indent of %s, found %s';
        foreach ($indents as $line => $indent) {
            if (
                $indent !== $expected
                && $phpcsFile->addFixableError($error, $line, self::CODE_STAR_NOT_ALIGNED, [$expected, $indent])
            ) {
                self::setIndent($phpcsFile, $line, $expected);
            }
        }

        $indent = $closer === null ? $expected : self::findIndent($phpcsFile->getTokens()[$closer]['content']);
        $error = 'The */ of a block comment must line up with its stars; expected an indent of %s, found %s';
        if (
            $closer !== null && $indent !== $expected
            && $phpcsFile->addFixableError($error, $closer, self::CODE_CLOSER_NOT_ALIGNED, [$expected, $indent])
        ) {
            self::setIndent($phpcsFile, $closer, $expected);
        }
    }

    /**
     * Find the number of spaces at the start of a comment's line.
     *
     * @param string $line The line.
     * @return int The number of spaces.
     */
    private static function findIndent(string $line): int
    {
        return strlen($line) - strlen(ltrim($line, ' '));
    }

    /**
     * Set the number of spaces at the start of a comment's line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $line The position of the line.
     * @param int $indent The number of spaces.
     */
    private static function setIndent(File $phpcsFile, int $line, int $indent): void
    {
        $content = ltrim($phpcsFile->getTokens()[$line]['content'], ' ');
        $phpcsFile->fixer->replaceToken($line, str_repeat(' ', $indent) . $content);
    }

    /**
     * Check that a block comment at the end of a line of code has a space before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private static function checkSpaceBefore(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$stackPtr]['line'];
        $next = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        $previous = $tokens[$stackPtr - 1];

        // Universal.WhiteSpace.CommaSpacing adds the space after a comma.
        if (
            ($next !== false && $tokens[$next]['line'] === $line) || $previous['line'] !== $line
            || in_array($previous['code'], [T_WHITESPACE, T_OPEN_TAG, T_COMMA], true)
        ) {
            return;
        }

        $error = 'Expected a space before a comment after code; found none';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_NO_SPACE_BEFORE)) {
            $phpcsFile->fixer->addContentBefore($stackPtr, ' ');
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
