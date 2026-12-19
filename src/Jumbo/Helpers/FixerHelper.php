<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for common fixes.
 */
class FixerHelper
{
    /**
     * Report an error that can be fixed unless something is in the way, such as a comment that the fix would lose.
     *
     * @param File $phpcsFile The file being scanned.
     * @param bool $isFixable Whether the error can be fixed.
     * @param string $error The error message.
     * @param int $stackPtr The position of the token the error is on.
     * @param string $code The error's code.
     * @param array<int|string, mixed> $data The values for the message's placeholders.
     * @return bool True if the error is to be fixed now.
     */
    public static function addFixableErrorIf(
        File $phpcsFile,
        bool $isFixable,
        string $error,
        int $stackPtr,
        string $code,
        array $data = [],
    ): bool {
        if (!$isFixable) {
            $phpcsFile->addError($error, $stackPtr, $code, $data);

            return false;
        }

        return $phpcsFile->addFixableError($error, $stackPtr, $code, $data);
    }

    /**
     * Report anything but a single space between two tokens, and fix it to one, unless a comment is between them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of the token before the gap.
     * @param int $to The position of the token after the gap.
     * @param string $error The error message.
     * @param string $code The error's code.
     * @param ?int $reportPtr The position of the token the error is on, or null for the token after the gap.
     * @param bool $reportIfComment Whether a gap with a comment in it is reported, as an error with no fix. If not,
     *     it's left alone.
     * @param array<int|string, mixed> $data The values for the message's placeholders.
     */
    public static function requireSingleSpace(
        File $phpcsFile,
        int $from,
        int $to,
        string $error,
        string $code,
        ?int $reportPtr = null,
        bool $reportIfComment = true,
        array $data = [],
    ): void {
        if ($phpcsFile->getTokensAsString($from + 1, $to - $from - 1) === ' ') {
            return;
        }

        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $from + 1, $to) !== false;
        if ($hasComment && !$reportIfComment) {
            return;
        }

        if (self::addFixableErrorIf($phpcsFile, !$hasComment, $error, $reportPtr ?? $to, $code, $data)) {
            self::replaceBetween($phpcsFile, $from, $to, ' ');
        }
    }

    /**
     * Report anything but a single space between two tokens, where a comment may come between them on the same line.
     *
     * With a comment there, each gap beside it must be a single space too. A line break is fixed by joining the lines,
     * unless there's a comment, as that could comment out the code after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of the token before the gap.
     * @param int $to The position of the token after the gap.
     * @param string $error The error message.
     * @param int $reportPtr The position of the token the error is on.
     * @param string $code The error's code.
     * @param array<int|string, mixed> $data The values for the message's placeholders.
     */
    public static function requireSingleSpaces(
        File $phpcsFile,
        int $from,
        int $to,
        string $error,
        int $reportPtr,
        string $code,
        array $data = [],
    ): void {
        $tokens = $phpcsFile->getTokens();
        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $from + 1, $to) !== false;
        if ($hasComment && $tokens[$from]['line'] !== $tokens[$to]['line']) {
            $phpcsFile->addError($error, $reportPtr, $code, $data);
            return;
        }

        $gaps = [];
        $before = $from;
        while ($before < $to) {
            $after = (int) $phpcsFile->findNext(T_WHITESPACE, $before + 1, null, true);
            if ($phpcsFile->getTokensAsString($before + 1, $after - $before - 1) !== ' ') {
                $gaps[$before] = $after;
            }

            $before = $tokens[$after]['comment_closer'] ?? $after;
        }

        if ($gaps === [] || !$phpcsFile->addFixableError($error, $reportPtr, $code, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($gaps as $before => $after) {
            self::setBetween($phpcsFile, $before, $after, ' ');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether a token has a single space on one side, or a line break there.
     *
     * Indentation at the start of the next line is a separate token, so whitespace in column 1 follows a line break.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @param bool $isBefore Whether to check the side before the token, not the side after it.
     * @return bool True if a single space, or a line break, is there.
     */
    public static function hasSingleSpaceBeside(File $phpcsFile, int $ptr, bool $isBefore): bool
    {
        $side = $phpcsFile->getTokens()[$isBefore ? ($ptr - 1) : ($ptr + 1)] ?? null;

        if ($side === null || $side['code'] !== T_WHITESPACE) {
            return false;
        }

        return $side['content'] === ' ' || $side['column'] === 1 || str_contains($side['content'], $phpcsFile->eolChar);
    }

    /**
     * Put a single space on one side of a token, replacing the whitespace there or adding some.
     *
     * It doesn't start a changeset, so it can be used inside one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @param bool $isBefore Whether to set the side before the token, not the side after it.
     */
    public static function setSingleSpaceBeside(File $phpcsFile, int $ptr, bool $isBefore): void
    {
        $sidePtr = $isBefore ? ($ptr - 1) : ($ptr + 1);
        if (($phpcsFile->getTokens()[$sidePtr]['code'] ?? null) === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($sidePtr, ' ');
        } elseif ($isBefore) {
            $phpcsFile->fixer->addContentBefore($ptr, ' ');
        } else {
            $phpcsFile->fixer->addContent($ptr, ' ');
        }
    }

    /**
     * Empty every token between two tokens, not including them.
     *
     * It doesn't start a changeset, so it can be used inside one. PHP_CodeSniffer's beginChangeset() drops the changes
     * of a changeset that's already open.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     */
    public static function blankBetween(File $phpcsFile, int $from, int $to): void
    {
        for ($i = $from + 1; $i < $to; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
    }

    /**
     * Empty each of the given tokens, such as blank lines, in a changeset of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<int> $ptrs The positions of the tokens.
     */
    public static function removeTokens(File $phpcsFile, array $ptrs): void
    {
        $phpcsFile->fixer->beginChangeset();
        foreach ($ptrs as $ptr) {
            $phpcsFile->fixer->replaceToken($ptr, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Replace everything between two tokens with the given content.
     *
     * Like blankBetween(), it doesn't start a changeset, so several gaps can be set in one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     * @param string $content The content for the gap, such as whitespace.
     */
    public static function setBetween(File $phpcsFile, int $from, int $to, string $content): void
    {
        self::blankBetween($phpcsFile, $from, $to);
        $phpcsFile->fixer->addContent($from, $content);
    }

    /**
     * Replace everything between two tokens with the given content, in a changeset of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     * @param string $content The content for the gap, such as whitespace.
     */
    public static function replaceBetween(File $phpcsFile, int $from, int $to, string $content): void
    {
        $phpcsFile->fixer->beginChangeset();
        self::setBetween($phpcsFile, $from, $to, $content);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Replace a range of tokens with the given content, in a changeset of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the first token.
     * @param int $last The position of the last token.
     * @param string $content The new content.
     */
    public static function replaceRange(File $phpcsFile, int $first, int $last, string $content): void
    {
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($first, $content);
        self::blankBetween($phpcsFile, $first, $last + 1);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Break the line before a token, replacing the whitespace before it or adding some.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @param int $spaces The number of spaces to indent the token by, on its new line.
     */
    public static function breakLineBefore(File $phpcsFile, int $ptr, int $spaces = 0): void
    {
        $break = $phpcsFile->eolChar . str_repeat(' ', $spaces);
        if ($phpcsFile->getTokens()[$ptr - 1]['code'] === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($ptr - 1, $break);
        } else {
            $phpcsFile->fixer->addContentBefore($ptr, $break);
        }
    }

    /**
     * Report a token that starts its line with the wrong indent, and fix it by setting the indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token, which the error is on.
     * @param int $expected The number of spaces it should be indented by.
     * @param string $error The error message.
     * @param string $code The error's code.
     * @param array<int|string, mixed> $data The values for the message's placeholders.
     */
    public static function reportIndent(
        File $phpcsFile,
        int $ptr,
        int $expected,
        string $error,
        string $code,
        array $data,
    ): void {
        if ($phpcsFile->addFixableError($error, $ptr, $code, $data)) {
            self::setIndent($phpcsFile, $ptr, $expected);
        }
    }

    /**
     * Report each blank line in a list's parentheses, and fix it by removing it.
     *
     * One after the list's last item, straight before the closing parenthesis, gets its own message and code, as a
     * standard may allow it. Any other gets the first message and code.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     * @param int $closer The position of the closing parenthesis.
     * @param list<int> $blankLines The positions of the blank lines, each a whitespace token that starts its line.
     * @param array{string, string} $report The message and code for a blank line before the last item.
     * @param array{string, string} $endReport The message and code for one after the last item.
     */
    public static function reportBlankLinesInList(
        File $phpcsFile,
        int $opener,
        int $closer,
        array $blankLines,
        array $report,
        array $endReport,
    ): void {
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        foreach ($blankLines as $blankLine) {
            $isAtEnd = $last !== false && $last !== $opener && $blankLine > $last;
            [$error, $code] = $isAtEnd ? $endReport : $report;
            if ($phpcsFile->addFixableError($error, $blankLine, $code)) {
                $phpcsFile->fixer->replaceToken($blankLine, '');
            }
        }
    }

    /**
     * Set the indent of a token that starts its line, replacing the whitespace before it or adding some.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @param int $spaces The number of spaces to indent it by.
     */
    public static function setIndent(File $phpcsFile, int $ptr, int $spaces): void
    {
        $tokens = $phpcsFile->getTokens();
        $before = $ptr - 1;
        if ($tokens[$before]['code'] === T_WHITESPACE && $tokens[$before]['line'] === $tokens[$ptr]['line']) {
            $phpcsFile->fixer->replaceToken($before, str_repeat(' ', $spaces));
        } else {
            $phpcsFile->fixer->addContentBefore($ptr, str_repeat(' ', $spaces));
        }
    }

    /**
     * Remove a token in a fix, with its line if it's alone on it, or else with the whitespace beside it.
     *
     * It doesn't start a changeset, so it can be used inside one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     */
    public static function removeWithLine(File $phpcsFile, int $ptr): void
    {
        $tokens = $phpcsFile->getTokens();
        $before = $ptr - 1;
        $after = $ptr + 1;
        $hasIndent = $tokens[$before]['code'] === T_WHITESPACE && $tokens[$before]['line'] === $tokens[$ptr]['line']
            && $tokens[$before]['column'] === 1;
        $isLineStart = $tokens[$ptr]['column'] === 1 || $hasIndent;
        $isLineEnd = isset($tokens[$after]) && $tokens[$after]['code'] === T_WHITESPACE
            && str_starts_with($tokens[$after]['content'], $phpcsFile->eolChar);

        $phpcsFile->fixer->replaceToken($ptr, '');
        if ($isLineStart && $isLineEnd) {
            $phpcsFile->fixer->replaceToken($after, substr($tokens[$after]['content'], strlen($phpcsFile->eolChar)));
            if ($hasIndent) {
                $phpcsFile->fixer->replaceToken($before, '');
            }
        } elseif ($isLineEnd && $tokens[$before]['code'] === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($before, '');
        } elseif (!$isLineEnd && isset($tokens[$after]) && $tokens[$after]['code'] === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($after, '');
        }
    }
}
