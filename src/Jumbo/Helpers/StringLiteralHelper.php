<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Helper class for rewriting a string literal's characters as escapes, without changing its value.
 *
 * A single-quoted string or a nowdoc can't hold an escape, so it becomes a double-quoted string or a heredoc when one
 * is needed, with its other characters escaped to keep their meaning.
 */
class StringLiteralHelper
{
    /**
     * The invisible characters: control, format and separator characters, except a line feed, a carriage return and a
     * space.
     */
    public const string INVISIBLE_PATTERN = '/(?![\r\n ])[\p{Cc}\p{Cf}\p{Z}]/u';

    /**
     * The invisible control characters, for text that isn't valid UTF-8.
     */
    public const string INVISIBLE_BYTE_PATTERN = '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/';

    /**
     * The escapes for control characters that have a letter.
     *
     * @var array<string, string>
     */
    private const array LETTER_ESCAPES
        = ["\t" => '\t', "\n" => '\n', "\r" => '\r', "\v" => '\v', "\f" => '\f', "\e" => '\e'];

    /**
     * Find the first and last tokens of the string literal a token is part of: a quoted string, which PHP_CodeSniffer
     * splits into one token per line, or a heredoc or nowdoc, from its opening marker to its closing one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return array{int, int}|null The positions, or null if the token isn't part of a string literal.
     */
    public static function findLiteral(File $phpcsFile, int $ptr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$ptr]['code'];
        if ($code === T_CONSTANT_ENCAPSED_STRING || $code === T_DOUBLE_QUOTED_STRING) {
            $start = $ptr;
            while (StringHelper::isLiteralContinuation($phpcsFile, $start)) {
                $start--;
            }

            return [$start, StringHelper::findLiteralEnd($phpcsFile, $start)];
        }

        $isStart = $code === T_START_HEREDOC || $code === T_START_NOWDOC;
        if (!$isStart && !in_array($code, [T_HEREDOC, T_NOWDOC, T_END_HEREDOC, T_END_NOWDOC], true)) {
            return null;
        }

        $start = $isStart ? $ptr : $phpcsFile->findPrevious([T_START_HEREDOC, T_START_NOWDOC], $ptr);
        $end = $phpcsFile->findNext([T_END_HEREDOC, T_END_NOWDOC], $ptr);

        return $start === false || $end === false ? null : [$start, $end];
    }

    /**
     * Rewrite the carriage returns in a string literal. Each one in its value becomes a `\r` escape, and any other, as
     * in the line break after a heredoc's opening marker or inside an interpolated expression, becomes a line feed, or
     * is removed before one. A single-quoted string becomes double-quoted, and a nowdoc a heredoc, if its value has
     * one.
     *
     * @param string $code The literal's code.
     * @return ?string The rewritten code, or null if it can't be rewritten, as for a string nested in an interpolated
     * string's expression.
     */
    public static function rewriteCarriageReturns(string $code): ?string
    {
        $tokens = token_get_all("<?php {$code};");
        array_shift($tokens);
        array_pop($tokens);
        $texts = array_map(static fn(array|string $token): string => is_array($token) ? $token[1] : $token, $tokens);
        if (implode('', $texts) !== $code || $tokens === []) {
            return null;
        }

        if (count($tokens) === 1 && is_array($tokens[0]) && $tokens[0][0] === T_CONSTANT_ENCAPSED_STRING) {
            return self::rewriteQuoted($code);
        }

        return self::rewriteParts($tokens);
    }

    /**
     * Rewrite characters as escapes.
     *
     * @param string $text The text.
     * @param list<int> $offsets The byte offsets of the characters to rewrite.
     * @param bool $checkBackslashes Whether a backslash before a character may be written as one, so it needs escaping
     * too: in a double-quoted string or a heredoc, `\` then a tab is a backslash and a tab.
     * @return string The text with escapes.
     */
    public static function escapeCharacters(string $text, array $offsets, bool $checkBackslashes): string
    {
        rsort($offsets);
        foreach ($offsets as $offset) {
            $character = (string) mb_substr(substr($text, $offset), 0, 1);
            $escape = self::escapeFor($character, $text[$offset + strlen($character)] ?? '');
            if ($checkBackslashes && (strspn(strrev(substr($text, 0, $offset)), '\\') % 2) === 1) {
                $escape = "\\{$escape}";
            }

            $text = substr($text, 0, $offset) . $escape . substr($text, $offset + strlen($character));
        }

        return $text;
    }

    /**
     * Get the escape for a character a string shouldn't hold as it is: a line break, or an invisible character, which
     * is any whitespace but a space, and any other control, format or separator character.
     *
     * @param string $character The character.
     * @param string $next The byte after it, as `\0` before an octal digit would read it.
     * @return ?string The escape, or null if the character can be written as it is.
     */
    public static function findEscape(string $character, string $next): ?string
    {
        $match = preg_match(self::INVISIBLE_PATTERN, $character);
        if ($match === false) {
            $match = preg_match(self::INVISIBLE_BYTE_PATTERN, $character);
        }

        return $match === 1 || $character === "\n" || $character === "\r" ? self::escapeFor($character, $next) : null;
    }

    /**
     * Get the escape for a character in a double-quoted string.
     *
     * @param string $character The character.
     * @param string $next The byte after it, as `\0` before an octal digit would read it.
     * @return string The escape.
     */
    public static function escapeFor(string $character, string $next): string
    {
        if (isset(self::LETTER_ESCAPES[$character])) {
            return self::LETTER_ESCAPES[$character];
        }

        if ($character === "\0") {
            return preg_match('/[0-7]/', $next) === 1 ? '\x00' : '\0';
        }

        if (strlen($character) === 1) {
            return sprintf('\x%02X', ord($character));
        }

        return sprintf('\u{%04X}', mb_ord($character));
    }

    /**
     * Rewrite the carriage returns in a quoted string with no interpolation.
     *
     * @param string $code The string's code.
     * @return string The rewritten code.
     */
    private static function rewriteQuoted(string $code): string
    {
        $prefixLength = strspn($code, 'bB');
        $prefix = substr($code, 0, $prefixLength);
        $body = substr($code, $prefixLength + 1, -1);
        if (!str_contains($body, "\r")) {
            return $code;
        }

        if ($code[$prefixLength] === '"') {
            return "{$prefix}\"" . self::escapeCarriageReturns($body) . '"';
        }

        // A single-quoted string's value, written as a double-quoted string's.
        $value = (string) preg_replace('/\\\\([\\\\\'])/', '$1', $body);
        $body = strtr($value, ['\\' => '\\\\', '"' => '\"', '$' => '\$']);

        return "{$prefix}\"" . self::escapeCarriageReturns($body) . '"';
    }

    /**
     * Rewrite the carriage returns in a double-quoted string with interpolation, a heredoc or a nowdoc, from its
     * tokens.
     *
     * @param list<array{int, string, int}|string> $tokens PHP's tokens for the literal.
     * @return ?string The rewritten code, or null if it can't be rewritten.
     */
    private static function rewriteParts(array $tokens): ?string
    {
        $first = $tokens[0];
        $isHeredoc = is_array($first) && $first[0] === T_START_HEREDOC;
        $isNowdoc = $isHeredoc && str_contains($first[1], "'");

        // The line break before a heredoc's closing marker isn't part of its value.
        $last = count($tokens) - 1;
        $boundary = '';
        $beforeEnd = $tokens[$last - 1] ?? null;
        if ($isHeredoc && is_array($beforeEnd) && $beforeEnd[0] === T_ENCAPSED_AND_WHITESPACE) {
            preg_match('/(\r\n|\n|\r)$/', $beforeEnd[1], $match);
            $boundary = $match[1] ?? '';
            $tokens[$last - 1] = [T_ENCAPSED_AND_WHITESPACE, substr($beforeEnd[1], 0, -strlen($boundary)), 0];
        }

        $valueHasCarriageReturn = false;
        foreach ($tokens as $token) {
            $valueHasCarriageReturn = $valueHasCarriageReturn
                || (is_array($token) && $token[0] === T_ENCAPSED_AND_WHITESPACE && str_contains($token[1], "\r"));
        }

        $convert = $isNowdoc && $valueHasCarriageReturn;
        $code = '';
        $depth = 0;
        foreach ($tokens as $index => $token) {
            [$id, $text] = is_array($token) ? [$token[0], $token[1]] : [null, $token];

            // A string inside an interpolated expression is a value again, and one with interpolation can't be read.
            $isNested = $depth > 0 && ($text === '"' || $id === T_START_HEREDOC || $id === T_ENCAPSED_AND_WHITESPACE);
            if ($isNested) {
                return null;
            }

            $isEdge = $index === 0 || $index === $last;
            $isValue = !$isEdge && $depth === 0 && $id === T_ENCAPSED_AND_WHITESPACE;
            $code .= match (true) {
                $isEdge => self::fixLineBreaks($convert && $index === 0 ? str_replace("'", '', $text) : $text),
                $isValue && $isNowdoc && !$convert => $text,
                $isValue && $convert => self::escapeCarriageReturns(strtr($text, ['\\' => '\\\\', '$' => '\$'])),
                $isValue => self::escapeCarriageReturns($text),
                $id === T_CONSTANT_ENCAPSED_STRING => self::rewriteQuoted($text),
                default => self::fixLineBreaks($text),
            };

            if ($boundary !== '' && $index === ($last - 1)) {
                $code .= "\n";
            }

            $depth += match (true) {
                $isEdge => 0,
                $id === T_CURLY_OPEN, $id === T_DOLLAR_OPEN_CURLY_BRACES, $text === '{' => 1,
                $text === '}' => -1,
                default => 0,
            };
        }

        return $code;
    }

    /**
     * Rewrite each carriage return in a value as a `\r` escape. A CRLF keeps its line feed, so the line break stays.
     *
     * @param string $text The value's text, as written in a double-quoted string or a heredoc.
     * @return string The rewritten text.
     */
    private static function escapeCarriageReturns(string $text): string
    {
        $offsets = [];
        for ($offset = strpos($text, "\r"); $offset !== false; $offset = strpos($text, "\r", $offset + 1)) {
            $offsets[] = $offset;
        }

        return self::escapeCharacters($text, $offsets, true);
    }

    /**
     * Rewrite the carriage returns in code: a CRLF becomes a line feed, and so does a carriage return alone.
     *
     * @param string $text The code.
     * @return string The rewritten code.
     */
    private static function fixLineBreaks(string $text): string
    {
        return (string) preg_replace('/\r\n?/', "\n", $text);
    }
}
