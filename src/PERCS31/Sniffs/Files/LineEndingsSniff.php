<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Files;

use PERCS31\Helpers\LineEndingHelper;
use PERCS31\Helpers\StringLiteralHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\Files\LineEndingsSniff as GenericSniff;

/**
 * Ensures every line of a file ends in LF, not only the first, without changing a string's value.
 *
 * PER Coding Style 3.1, section 2.2, says "All PHP files MUST use the Unix LF (linefeed) line ending only".
 * Generic.Files.LineEndings only compares the line ending PHP_CodeSniffer found on the file's first line. If that one
 * is right, a CRLF on a later line passes, with only an internal warning that the file has mixed line endings.
 *
 * A file whose line endings are all CR, or all CRLF, was saved that way by an editor or a checkout, so a line ending in
 * one of its strings was never meant either. It's left to the parent, which reports it once, on line 1, and converts
 * every line ending, strings included.
 *
 * In a file with a mix, each CR is reported as InvalidEOLChar, wherever it is:
 * - In code or a comment, a CRLF loses its CR, and a CR alone becomes an LF, so the lines don't join. PHP reads a CR
 *   alone as a line break, so it ends a `//` comment.
 * - In a string's value, the CR may be meant, so it's rewritten as a `\r` escape, which keeps the value. A CRLF keeps
 *   its LF, so the line break stays. A single-quoted string becomes double-quoted, and a nowdoc a heredoc. The line
 *   break after a heredoc's opening marker, the one before its closing marker, and one inside an interpolated
 *   expression aren't part of the value, so they're fixed as code.
 * - In markup outside the PHP tags, the output may need CRLF, as CSV or an email does, so it isn't fixed.
 *
 * In a docblock, PHP_CodeSniffer puts the CR of a CRLF at the end of one token, and the LF in the next, so a CR is
 * read with the token after it.
 *
 * A project that sets eolChar to anything but `\n` gets the parent's check only.
 */
class LineEndingsSniff extends GenericSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $expected = str_replace(['\n', '\r'], ["\n", "\r"], $this->eolChar);
        if ($expected !== "\n" || LineEndingHelper::findKind($phpcsFile) !== LineEndingHelper::MIXED) {
            return parent::process($phpcsFile, $stackPtr);
        }

        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $literal = StringLiteralHelper::findLiteral($phpcsFile, $i);
            if ($literal === null) {
                $this->processToken($phpcsFile, $i);
                continue;
            }

            $this->processLiteral($phpcsFile, $literal[0], $literal[1]);
            $i = $literal[1];
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Report each CR in a token of code, a comment or markup, and fix it outside markup.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     */
    private function processToken(File $phpcsFile, int $stackPtr): void
    {
        $content = self::content($phpcsFile, $stackPtr);
        if (!str_contains($content, "\r")) {
            return;
        }

        $canFix = $phpcsFile->getTokens()[$stackPtr]['code'] !== T_INLINE_HTML;
        if (!$this->report($phpcsFile, $stackPtr, $canFix)) {
            return;
        }

        $fixed = str_replace("\r\n", "\n", $content);
        if (str_ends_with($fixed, "\r") && self::nextByte($phpcsFile, $stackPtr) === "\n") {
            $fixed = substr($fixed, 0, -1);
        }

        $phpcsFile->fixer->replaceToken($stackPtr, str_replace("\r", "\n", $fixed));
    }

    /**
     * Report each CR in a string literal, and fix them all, if the literal can be rewritten.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the literal's first token.
     * @param int $end The position of its last token.
     */
    private function processLiteral(File $phpcsFile, int $start, int $end): void
    {
        $code = $phpcsFile->getTokensAsString($start, ($end - $start + 1), true);
        if (!str_contains($code, "\r")) {
            return;
        }

        $rewritten = StringLiteralHelper::rewriteCarriageReturns($code);
        $fix = false;
        for ($i = $start; $i <= $end; $i++) {
            if (str_contains(self::content($phpcsFile, $i), "\r")) {
                $fix = $this->report($phpcsFile, $i, $rewritten !== null) || $fix;
            }
        }

        if (!$fix || $rewritten === null) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $rewritten);
        for ($i = ($start + 1); $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report each CR in a token.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param bool $canFix Whether they can be fixed.
     * @return bool True if they're to be fixed now.
     */
    private function report(File $phpcsFile, int $stackPtr, bool $canFix): bool
    {
        $content = self::content($phpcsFile, $stackPtr);
        $error = 'End of line character is invalid; expected "%s" but found "%s"';
        $fix = false;
        for ($offset = strpos($content, "\r"); $offset !== false; $offset = strpos($content, "\r", ($offset + 1))) {
            $next = $content[($offset + 1)] ?? self::nextByte($phpcsFile, $stackPtr);
            $data = [$this->eolChar, $next === "\n" ? '\r\n' : '\r'];
            if ($canFix) {
                $fix = $phpcsFile->addFixableError($error, $stackPtr, 'InvalidEOLChar', $data) || $fix;
            } else {
                $phpcsFile->addError($error, $stackPtr, 'InvalidEOLChar', $data);
            }
        }

        return $fix;
    }

    /**
     * Get a token's original content, as PHP_CodeSniffer replaces a tab at the start of a line with spaces.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return string The content.
     */
    private static function content(File $phpcsFile, int $stackPtr): string
    {
        $token = $phpcsFile->getTokens()[$stackPtr];

        return $token['orig_content'] ?? $token['content'];
    }

    /**
     * Get the first byte of the token after a token.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return string The byte, or an empty string at the end of the file.
     */
    private static function nextByte(File $phpcsFile, int $stackPtr): string
    {
        $next = ($stackPtr + 1) < $phpcsFile->numTokens ? self::content($phpcsFile, ($stackPtr + 1)) : '';

        return $next === '' ? '' : $next[0];
    }
}
