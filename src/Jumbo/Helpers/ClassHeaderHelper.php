<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for a class's header, shared by the sniffs for a named class's and an anonymous class's.
 */
class ClassHeaderHelper
{
    /**
     * Report `extends` or `implements` with a line break before it, or with anything but one space. A comment before
     * the keyword may stay, on its line. A line break with a comment beside it isn't fixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class`, `interface`, or `enum` keyword.
     * @param string $code The error's code.
     */
    public static function checkKeywords(File $phpcsFile, int $class, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$class]['scope_opener'] ?? null;
        $start = $tokens[$class]['parenthesis_closer'] ?? $class;
        if (!is_int($opener) || !is_int($start)) {
            return;
        }

        for ($i = $start + 1; $i < $opener; $i++) {
            if ($tokens[$i]['code'] !== T_EXTENDS && $tokens[$i]['code'] !== T_IMPLEMENTS) {
                continue;
            }

            $before = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
            $error = 'The %s keyword must be on the line of what comes before it, after 1 space';
            $data = [strtolower($tokens[$i]['content'])];
            FixerHelper::requireSingleSpaces($phpcsFile, $before, $i, $error, $i, $code, $data);
        }
    }

    /**
     * Check whether a blank line comes straight before a class's closing brace.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class`, `interface`, `trait`, or `enum` keyword, or an anonymous class's.
     * @return bool True if one does.
     */
    public static function hasBlankLineBeforeCloser(File $phpcsFile, int $class): bool
    {
        $closer = $phpcsFile->getTokens()[$class]['scope_closer'] ?? null;

        return is_int($closer) && LayoutHelper::findBlankLinesBefore($phpcsFile, $closer) !== [];
    }

    /**
     * Report code or a comment after a class's opening brace, on its line. A comment isn't moved, as on the next line
     * it would describe the class's first member.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class`, `interface`, `trait`, or `enum` keyword.
     * @param string $code The error's code.
     */
    public static function checkContentAfterBrace(File $phpcsFile, int $class, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$class]['scope_opener'] ?? null;
        $next = is_int($opener) ? $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true) : false;
        if (
            !is_int($opener) || $next === false || $next === $tokens[$class]['scope_closer']
            || $tokens[$next]['line'] !== $tokens[$opener]['line']
        ) {
            return;
        }

        $isFixable = !isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']]);
        $error = 'The opening brace of a class must be the last thing on its line';
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $opener, $code)) {
            $phpcsFile->fixer->addNewline($opener);
        }
    }

    /**
     * Report a split header that fits on one line, or a header on one line that's too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait, enum, or anonymous class keyword.
     * @param int $maxLineLength The maximum line length.
     * @param int $indent The number of spaces in one indent level.
     * @param array{string, string} $codes The codes for a header to join and one to split.
     * @return bool True if the header is reported as one to join, so the other checks on it wait.
     */
    public static function checkLayout(
        File $phpcsFile,
        int $stackPtr,
        int $maxLineLength,
        int $indent,
        array $codes,
    ): bool {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $end = is_int($opener) ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true) : false;
        if (!is_int($opener) || $end === false) {
            return false;
        }

        $afterLength = self::findAfterLength($phpcsFile, $stackPtr);
        if ($tokens[$stackPtr]['line'] === $tokens[$end]['line']) {
            self::checkSplit($phpcsFile, [$stackPtr, $end, $afterLength], $maxLineLength, $indent, $codes[1]);

            return false;
        }

        $collapsed = SingleLineHelper::collapse($phpcsFile, $stackPtr, $end, $maxLineLength, $afterLength);
        if ($collapsed === null) {
            return false;
        }

        // The other checks wait only if the error is recorded, not if a ruleset excludes its code.
        $errorCount = $phpcsFile->getErrorCount();
        $fix = $phpcsFile->addFixableError(
            'A class header split across lines fits within %s characters, so it must be written on one line.',
            $stackPtr,
            $codes[0],
            [$maxLineLength],
        );
        if ($fix) {
            SingleLineHelper::replace($phpcsFile, $stackPtr, $end, $collapsed);
        }

        return $phpcsFile->getErrorCount() > $errorCount;
    }

    /**
     * Report a header on one line that's too long and has a list of interfaces, and fix it by putting each interface on
     * a line of its own, unless a comment is on the header's line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{int, int, int} $header The position of the class, interface, enum, or anonymous class keyword, of
     * the header's last token, and the length of what goes after the header on its line.
     * @param int $maxLineLength The maximum line length.
     * @param int $indent The number of spaces in one indent level.
     * @param string $code The warning's code.
     */
    private static function checkSplit(
        File $phpcsFile,
        array $header,
        int $maxLineLength,
        int $indent,
        string $code,
    ): void {
        [$stackPtr, $end, $afterLength] = $header;
        $tokens = $phpcsFile->getTokens();
        $keyword = self::findListKeyword($phpcsFile, $stackPtr);
        $length = $tokens[$end]['column'] - 1 + mb_strlen($tokens[$end]['content']) + $afterLength;
        if ($keyword === null || $keyword === $end || $length <= $maxLineLength) {
            return;
        }

        // One that fits with single spaces is left to the spacing checks, or the join would undo the split.
        if (SingleLineHelper::collapse($phpcsFile, $stackPtr, $end, $maxLineLength, $afterLength) !== null) {
            return;
        }

        $warning = 'A class header that doesn\'t fit within %s characters must be split over lines, one interface per '
            . 'line.';
        $data = [$maxLineLength];
        for ($i = $stackPtr; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$stackPtr]['line']; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']])) {
                $phpcsFile->addWarning($warning, $stackPtr, $code, $data);

                return;
            }
        }

        if (!$phpcsFile->addFixableWarning($warning, $stackPtr, $code, $data)) {
            return;
        }

        $eol = $phpcsFile->eolChar;
        $lineIndent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr));
        $itemBreak = "{$eol}{$lineIndent}" . str_repeat(' ', $indent);
        $phpcsFile->fixer->beginChangeset();
        $breaks = [$keyword];
        for ($comma = $phpcsFile->findNext(T_COMMA, $keyword + 1, $end); $comma !== false;) {
            $breaks[] = $comma;
            $comma = $phpcsFile->findNext(T_COMMA, $comma + 1, $end);
        }

        foreach ($breaks as $break) {
            $name = (int) $phpcsFile->findNext(T_WHITESPACE, $break + 1, null, true);
            FixerHelper::setBetween($phpcsFile, $break, $name, $itemBreak);
        }

        // Section 8: an anonymous class's brace goes on the line after a list that wraps.
        if ($tokens[$stackPtr]['code'] === T_ANON_CLASS) {
            FixerHelper::setBetween($phpcsFile, $end, (int) $tokens[$stackPtr]['scope_opener'], "{$eol}{$lineIndent}");
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the keyword that starts a header's list of interfaces: an interface's `extends`, or any other's
     * `implements`. An anonymous class's arguments are skipped, as they may hold another class.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait, enum, or anonymous class keyword.
     * @return ?int The keyword's position, or null if there's no list.
     */
    private static function findListKeyword(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $stackPtr + 1;
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start, null, true);
        if ($next !== false && isset($tokens[$next]['parenthesis_closer'])) {
            $start = $tokens[$next]['parenthesis_closer'] + 1;
        }

        $code = $tokens[$stackPtr]['code'] === T_INTERFACE ? T_EXTENDS : T_IMPLEMENTS;
        $keyword = $phpcsFile->findNext($code, $start, $tokens[$stackPtr]['scope_opener']);

        return $keyword === false ? null : $keyword;
    }

    /**
     * Find the length of what goes after a header on its line: ` {}` and the code after it for an empty body, and ` {`
     * for an anonymous class. Any other class's `{` goes on the next line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @return int The length.
     */
    private static function findAfterLength(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        if (!EmptyBodyHelper::isEmpty($phpcsFile, $stackPtr)) {
            return $tokens[$stackPtr]['code'] === T_ANON_CLASS ? strlen(' {') : 0;
        }

        $after = '';
        for ($i = $tokens[$stackPtr]['scope_closer'] + 1; isset($tokens[$i]); $i++) {
            $after .= $tokens[$i]['content'];
            if (str_contains($tokens[$i]['content'], "\n")) {
                break;
            }
        }

        return strlen(' {}') + mb_strlen(rtrim($after));
    }
}
