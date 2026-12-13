<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use Jumbo\Helpers\LineEndingHelper;
use Jumbo\Helpers\StringLiteralHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Ensures every line of a file ends in LF, without changing a string's value.
 *
 * PER Coding Style 3.1, section 2.2, says "All PHP files MUST use the Unix LF (linefeed) line ending only". This
 * replaces Generic.Files.LineEndings, which only compares the line ending PHP_CodeSniffer found on the file's first
 * line, so a CRLF on a later line passed, with only an internal warning that the file has mixed line endings. Its
 * eolChar property is gone too, as LF is the only line ending the spec allows, so setting it in a ruleset is an error.
 * This sniff reads the whole file instead.
 *
 * A file whose line endings are all CR, or all CRLF, was saved that way by an editor or a checkout, so a line ending in
 * one of its strings was never meant either. It's reported once, on line 1, and every line ending is converted, strings
 * included.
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
 * In a docblock, PHP_CodeSniffer puts the CR of a CRLF at the end of one token, and the LF in the next, so a CR is read
 * with the token after it.
 */
class LineEndingsSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INVALID_EOL_CHAR = 'InvalidEOLChar';

    /**
     * The message for a line ending that isn't LF.
     */
    private const string ERROR = 'End of line character is invalid; expected "\\n" but found "%s"';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $kind = LineEndingHelper::findKind($phpcsFile);
        $metric = [LineEndingHelper::LF => '\n', LineEndingHelper::CR => '\r', LineEndingHelper::CRLF => '\r\n'];
        $phpcsFile->recordMetric($stackPtr, 'EOL char', $metric[$kind] ?? 'mixed');
        if ($kind === LineEndingHelper::LF) {
            return $phpcsFile->numTokens;
        }

        if ($kind !== LineEndingHelper::MIXED) {
            self::processWholeFile($phpcsFile, $metric[$kind]);
            return $phpcsFile->numTokens;
        }

        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $literal = StringLiteralHelper::findLiteral($phpcsFile, $i);
            if ($literal === null) {
                self::processToken($phpcsFile, $i);
                continue;
            }

            self::processLiteral($phpcsFile, $literal[0], $literal[1]);
            $i = $literal[1];
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Report a file whose line endings are all CR, or all CRLF, once, on line 1, and convert every line ending.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $found The file's line ending, as written in the message.
     */
    private static function processWholeFile(File $phpcsFile, string $found): void
    {
        if (!$phpcsFile->addFixableError(self::ERROR, 0, self::CODE_INVALID_EOL_CHAR, [$found])) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $content = self::content($phpcsFile, $i);
            if (str_contains($content, "\r")) {
                $phpcsFile->fixer->replaceToken($i, str_replace(["\r\n", "\r"], "\n", $content));
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report each CR in a token of code, a comment or markup, and fix it outside markup.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     */
    private static function processToken(File $phpcsFile, int $stackPtr): void
    {
        $content = self::content($phpcsFile, $stackPtr);
        if (!str_contains($content, "\r")) {
            return;
        }

        $canFix = $phpcsFile->getTokens()[$stackPtr]['code'] !== T_INLINE_HTML;
        if (!self::report($phpcsFile, $stackPtr, $canFix)) {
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
    private static function processLiteral(File $phpcsFile, int $start, int $end): void
    {
        $code = $phpcsFile->getTokensAsString($start, $end - $start + 1, true);
        if (!str_contains($code, "\r")) {
            return;
        }

        // A CR in the literal's value becomes `\r`. One in its code is a line break, so a CRLF loses its CR, and a CR
        // alone becomes a line feed.
        $rewritten = StringLiteralHelper::rewriteLiteral(
            $code,
            static fn(string $text): array => StringLiteralHelper::findMatches($text, '/\r/') ?? [],
            static fn(string $text): string => (string) preg_replace('/\r\n?/', "\n", $text),
        )[0] ?? null;
        $fix = false;
        for ($i = $start; $i <= $end; $i++) {
            if (str_contains(self::content($phpcsFile, $i), "\r")) {
                $fix = self::report($phpcsFile, $i, $rewritten !== null) || $fix;
            }
        }

        if (!$fix || $rewritten === null) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $rewritten);
        for ($i = $start + 1; $i <= $end; $i++) {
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
    private static function report(File $phpcsFile, int $stackPtr, bool $canFix): bool
    {
        $content = self::content($phpcsFile, $stackPtr);
        $fix = false;
        for ($offset = strpos($content, "\r"); $offset !== false; $offset = strpos($content, "\r", $offset + 1)) {
            $next = $content[$offset + 1] ?? self::nextByte($phpcsFile, $stackPtr);
            $data = [$next === "\n" ? '\r\n' : '\r'];
            if ($canFix) {
                $fix = $phpcsFile->addFixableError(self::ERROR, $stackPtr, self::CODE_INVALID_EOL_CHAR, $data) || $fix;
            } else {
                $phpcsFile->addError(self::ERROR, $stackPtr, self::CODE_INVALID_EOL_CHAR, $data);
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
        $next = ($stackPtr + 1) < $phpcsFile->numTokens ? self::content($phpcsFile, $stackPtr + 1) : '';

        return $next === '' ? '' : $next[0];
    }
}
