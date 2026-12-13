<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Helper class for rewriting characters in a string literal without changing its value, shared by
 * Jumbo.Files.LineEndings, for carriage returns, and Jumbo.PHP.DisallowInvisibleCharacters, for invisible characters.
 *
 * A literal is read as parts of three kinds, and a character found in one is rewritten by the kind:
 * - VALUE: text in the string's value. The character becomes an escape. A single-quoted string or a nowdoc can't hold
 *   an escape, so it becomes a double-quoted string or a heredoc, with its other characters escaped to keep their
 *   meaning.
 * - CODE: the quotes or markers, a heredoc's indent, which PHP strips from each line of its value, and the whitespace,
 *   comments and punctuation of an interpolated expression. The character is fixed as code, by the caller.
 * - NAME: any other token of an interpolated variable or expression, such as a variable, a property or a number. The
 *   character is part of the name, so it's left as it is.
 *
 * A quoted string inside an interpolated expression, as in `"{$a['key']}"`, is a literal of its own, and is read the
 * same way.
 */
class StringLiteralHelper
{
    /**
     * A part of a literal that's text in its value.
     */
    public const int VALUE = 0;

    /**
     * A part of a literal that's code: its quotes or markers, a heredoc's indent, or whitespace, a comment or
     * punctuation in an interpolated expression.
     */
    public const int CODE = 1;

    /**
     * A part of a literal that's a name in an interpolated variable or expression.
     */
    public const int NAME = 2;

    /**
     * A heredoc's indent on one line, which is code. It's reported as CODE.
     */
    private const int INDENT = 3;

    /**
     * A quoted string inside an interpolated expression, which is a literal of its own.
     */
    private const int NESTED = 4;

    /**
     * A single-quoted string, which can't hold an escape.
     */
    private const string SINGLE = 'single';

    /**
     * A double-quoted string, with or without interpolation.
     */
    private const string DOUBLE = 'double';

    /**
     * A nowdoc, which can't hold an escape.
     */
    private const string NOWDOC = 'nowdoc';

    /**
     * A heredoc.
     */
    private const string HEREDOC = 'heredoc';

    /**
     * The tokens in an interpolated expression that are code, where a character can be fixed without changing what's
     * interpolated.
     *
     * @var list<int>
     */
    private const array CODE_TOKENS
        = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES];

    /**
     * The invisible characters: control, format and separator characters, except a line feed, a carriage return and a
     * space.
     */
    private const string INVISIBLE_PATTERN = '/(?![\r\n ])[\p{Cc}\p{Cf}\p{Z}]/u';

    /**
     * The invisible control characters, for text that isn't valid UTF-8.
     */
    private const string INVISIBLE_BYTE_PATTERN = '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/';

    /**
     * The escapes for control characters that have a letter.
     *
     * @var array<string, string>
     */
    private const array LETTER_ESCAPES = ["\t" => '\t', "\r" => '\r', "\v" => '\v', "\f" => '\f', "\e" => '\e'];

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
     * Find the invisible characters in text: control characters (`Cc`) except a line feed or a carriage return, such as
     * a tab or NUL; format characters (`Cf`), such as a zero-width space or a bidirectional control; and separators
     * (`Zs`, `Zl`, `Zp`) except a space, such as a no-break space. In text that isn't valid UTF-8, only the control
     * characters are found.
     *
     * @param string $text The text.
     * @return array<int, string> Each character, by its byte offset.
     */
    public static function findInvisible(string $text): array
    {
        return self::findMatches($text, self::INVISIBLE_PATTERN)
            ?? self::findMatches($text, self::INVISIBLE_BYTE_PATTERN) ?? [];
    }

    /**
     * Find the characters a pattern matches in text.
     *
     * @param string $text The text.
     * @param string $pattern The pattern, which matches one character.
     * @return ?array<int, string> Each character, by its byte offset, or null if the pattern fails, as a UTF-8 pattern
     * does on text that isn't valid UTF-8.
     */
    public static function findMatches(string $text, string $pattern): ?array
    {
        if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) === false) {
            return null;
        }

        $characters = [];
        foreach ($matches[0] as [$character, $offset]) {
            $characters[$offset] = $character;
        }

        return $characters;
    }

    /**
     * Rewrite characters in a string literal without changing its value: each one in its value as an escape, and each
     * one in its code by a fix the caller gives. One in a name is left as it is.
     *
     * A single-quoted string becomes double-quoted, and a nowdoc a heredoc, only if a character is found in its value.
     * A line break in a heredoc's value that becomes an escape takes the next line's indent with it, as there's no
     * longer a line for PHP to strip it from.
     *
     * @param string $code The literal's code.
     * @param callable(string): array<int, string> $find Finds the characters to rewrite in a part: each one, by its
     * byte offset.
     * @param callable(string, int): string $fixCode Fixes the characters found in a part that's code, given its text
     * and the column it starts at.
     * @param int $column The column the literal starts at.
     * @return ?array{string, array<int, int>} The rewritten code, and the kind of part each character found is in
     * (VALUE, CODE or NAME), by its byte offset in the code. Or null if the literal can't be read, as for a string with
     * interpolation inside an interpolated expression.
     */
    public static function rewriteLiteral(string $code, callable $find, callable $fixCode, int $column = 1): ?array
    {
        $literal = self::readParts($code);
        if ($literal === null) {
            return null;
        }

        [$type, $parts] = $literal;
        $canEscape = $type === self::DOUBLE || $type === self::HEREDOC;
        $convert = !$canEscape
            && array_any($parts, static fn(array $part): bool => $part[0] === self::VALUE && $find($part[1]) !== []);

        $rewritten = '';
        $kinds = [];
        $offset = 0;
        $last = count($parts) - 1;
        $hasEscapedLineBreak = false;
        foreach ($parts as $index => [$kind, $text]) {
            $partColumn = self::nextColumn($column, $rewritten);
            $partOffset = $offset;
            $offset += strlen($text);
            if ($kind === self::NESTED) {
                $nested = self::rewriteLiteral($text, $find, $fixCode, $partColumn);
                if ($nested === null) {
                    return null;
                }

                [$piece, $nestedKinds] = $nested;
                foreach ($nestedKinds as $at => $nestedKind) {
                    $kinds[$partOffset + $at] = $nestedKind;
                }
            } else {
                $found = $find($text);
                foreach (array_keys($found) as $at) {
                    $kinds[$partOffset + $at] = $kind === self::INDENT ? self::CODE : $kind;
                }

                if ($convert && ($index === 0 || $index === $last)) {
                    $text = self::convertMarker($text, $type, $index === 0);
                }

                $piece = match (true) {
                    $kind === self::VALUE && ($canEscape || $convert)
                        => self::escapeValue($convert ? self::convertValue($text, $type) : $text, $find),
                    $kind === self::INDENT && $hasEscapedLineBreak => '',
                    $kind === self::NAME || $kind === self::VALUE || $found === [] => $text,
                    default => $fixCode($text, $partColumn),
                };
            }

            $hasEscapedLineBreak = $kind === self::VALUE && self::endsLine($text) && !self::endsLine($piece);
            $rewritten .= $piece;
        }

        return [$rewritten, $kinds];
    }

    /**
     * Read a string literal's parts.
     *
     * @param string $code The literal's code.
     * @return ?array{string, list<array{int, string}>} The kind of literal, and its parts, each as its kind and text.
     * Or null if it can't be read.
     */
    private static function readParts(string $code): ?array
    {
        $tokens = array_map(self::token(...), token_get_all("<?php {$code};"));
        $tokens = array_slice($tokens, 1, -1);
        if ($tokens === [] || implode('', array_column($tokens, 1)) !== $code) {
            return null;
        }

        // A quoted string with no interpolation is one token: its quotes, with any `b` prefix, around its value.
        if (count($tokens) === 1 && $tokens[0][0] === T_CONSTANT_ENCAPSED_STRING) {
            $quote = strspn($code, 'bB');
            $parts = [[self::CODE, substr($code, 0, $quote + 1)], [self::VALUE, substr($code, $quote + 1, -1)]];

            return [$code[$quote] === "'" ? self::SINGLE : self::DOUBLE, [...$parts, [self::CODE, substr($code, -1)]]];
        }

        $opening = array_shift($tokens);
        $closing = array_pop($tokens);
        if ($closing === null) {
            return null;
        }

        [$openId, $openText] = $opening;
        $closeText = $closing[1];
        if ($openId === T_START_HEREDOC) {
            $type = str_contains($openText, "'") ? self::NOWDOC : self::HEREDOC;
        } elseif (str_ends_with($openText, '"')) {
            $type = self::DOUBLE;
        } else {
            return null;
        }

        // A heredoc's closing marker is indented, and PHP strips that indent from each line of its value. The line
        // break before the marker isn't part of the value.
        $isHeredoc = $type !== self::DOUBLE;
        $indent = $isHeredoc ? substr($closeText, 0, strspn($closeText, " \t")) : '';
        $boundary = '';
        $lastIndex = count($tokens) - 1;
        if ($isHeredoc && $lastIndex >= 0 && $tokens[$lastIndex][0] === T_ENCAPSED_AND_WHITESPACE) {
            $text = $tokens[$lastIndex][1];
            $boundary = preg_match('/(?:\r\n|\n|\r)\z/', $text, $match) === 1 ? $match[0] : '';
            $tokens[$lastIndex][1] = substr($text, 0, strlen($text) - strlen($boundary));
        }

        $parts = [[self::CODE, $openText]];
        $depth = 0;
        foreach ($tokens as [$id, $text]) {
            if ($depth === 0 && $id === T_ENCAPSED_AND_WHITESPACE) {
                $atLineStart = self::endsLine($parts[count($parts) - 1][1]);
                $parts = [...$parts, ...self::splitIndents($text, strlen($indent), $atLineStart)];
                continue;
            }

            // A string with interpolation inside an interpolated expression can't be read.
            $isNested = $id === T_ENCAPSED_AND_WHITESPACE || $id === T_START_HEREDOC || str_ends_with($text, '"');
            if ($depth > 0 && $isNested && $id !== T_CONSTANT_ENCAPSED_STRING) {
                return null;
            }

            $parts[] = [self::kindOf($id), $text];
            $depth += match (true) {
                $id === T_CURLY_OPEN, $id === T_DOLLAR_OPEN_CURLY_BRACES, $text === '{' => 1,
                $text === '}' => -1,
                default => 0,
            };
        }

        if ($boundary !== '') {
            $parts[] = [self::CODE, $boundary];
        }

        if ($indent !== '') {
            $parts[] = [self::INDENT, $indent];
        }

        $parts[] = [self::CODE, substr($closeText, strlen($indent))];

        return [$type, $parts];
    }

    /**
     * Get the kind of part a token in an interpolated variable or expression is.
     *
     * @param ?int $id The token's ID, or null for a character.
     * @return int The kind: NESTED for a quoted string, CODE for whitespace, a comment or punctuation, and NAME for any
     * other token, such as a variable, a property or a number.
     */
    private static function kindOf(?int $id): int
    {
        return match (true) {
            $id === T_CONSTANT_ENCAPSED_STRING => self::NESTED,
            $id === null || in_array($id, self::CODE_TOKENS, true) => self::CODE,
            default => self::NAME,
        };
    }

    /**
     * Split text in a heredoc's value into the indent PHP strips from the start of each line, and the value.
     *
     * @param string $text The text.
     * @param int $indentLength The length of the closing marker's indent.
     * @param bool $atLineStart Whether the text starts a line.
     * @return list<array{int, string}> The parts, each as its kind and text.
     */
    private static function splitIndents(string $text, int $indentLength, bool $atLineStart): array
    {
        if ($indentLength === 0) {
            return [[self::VALUE, $text]];
        }

        $parts = [];
        $value = '';
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            // A line may be indented less than the marker if it's blank.
            $indent = $atLineStart ? min($indentLength, strspn($text, " \t", $i)) : 0;
            if ($indent > 0) {
                if ($value !== '') {
                    $parts[] = [self::VALUE, $value];
                    $value = '';
                }

                $parts[] = [self::INDENT, substr($text, $i, $indent)];
                $i += $indent;
                if ($i === $length) {
                    break;
                }
            }

            $value .= $text[$i];
            $atLineStart = self::endsLine($value) && !($text[$i] === "\r" && ($text[$i + 1] ?? '') === "\n");
        }

        if ($value !== '') {
            $parts[] = [self::VALUE, $value];
        }

        return $parts;
    }

    /**
     * Rewrite a single-quoted string's or a nowdoc's opening or closing as a double-quoted string's or a heredoc's.
     *
     * @param string $text The opening or closing.
     * @param string $type The kind of literal.
     * @param bool $isOpening Whether it's the opening.
     * @return string The rewritten text.
     */
    private static function convertMarker(string $text, string $type, bool $isOpening): string
    {
        if ($type === self::SINGLE) {
            return substr($text, 0, -1) . '"';
        }

        return $isOpening ? str_replace("'", '', $text) : $text;
    }

    /**
     * Rewrite text in a single-quoted string's or a nowdoc's value as it's written in a double-quoted string's or a
     * heredoc's: each backslash and `$` is escaped, and in a single-quoted string, each `"`.
     *
     * @param string $text The text.
     * @param string $type The kind of literal.
     * @return string The rewritten text.
     */
    private static function convertValue(string $text, string $type): string
    {
        if ($type === self::NOWDOC) {
            return strtr($text, ['\\' => '\\\\', '$' => '\$']);
        }

        $value = (string) preg_replace('/\\\\([\\\\\'])/', '$1', $text);

        return strtr($value, ['\\' => '\\\\', '"' => '\"', '$' => '\$']);
    }

    /**
     * Rewrite the characters found in text in a double-quoted string's or a heredoc's value as escapes.
     *
     * @param string $text The text.
     * @param callable(string): array<int, string> $find Finds the characters.
     * @return string The text with escapes.
     */
    private static function escapeValue(string $text, callable $find): string
    {
        $offsets = array_keys($find($text));
        rsort($offsets);
        foreach ($offsets as $offset) {
            $character = (string) mb_substr(substr($text, $offset), 0, 1);
            $escape = self::escapeFor($character, $text[$offset + strlen($character)] ?? '');

            // A backslash before the character is written as it is, so it's escaped too, as `\` and a tab is a
            // backslash and a tab, but `\` and `\t` would be a tab.
            if ((strspn(strrev(substr($text, 0, $offset)), '\\') % 2) === 1) {
                $escape = "\\{$escape}";
            }

            $text = substr($text, 0, $offset) . $escape . substr($text, $offset + strlen($character));
        }

        return $text;
    }

    /**
     * Get the escape for a character in a double-quoted string.
     *
     * @param string $character The character.
     * @param string $next The byte after it, as `\0` before an octal digit would read it.
     * @return string The escape.
     */
    private static function escapeFor(string $character, string $next): string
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
     * Get the column that text written after other text starts at.
     *
     * @param int $column The column the other text starts at.
     * @param string $text The other text.
     * @return int The column.
     */
    private static function nextColumn(int $column, string $text): int
    {
        $lineStart = max((int) strrpos("\n{$text}", "\n"), (int) strrpos("\r{$text}", "\r"));

        return $lineStart > 0 ? mb_strlen(substr($text, $lineStart)) + 1 : $column + mb_strlen($text);
    }

    /**
     * Check whether text ends with a line break.
     *
     * @param string $text The text.
     * @return bool True if it does.
     */
    private static function endsLine(string $text): bool
    {
        return str_ends_with($text, "\n") || str_ends_with($text, "\r");
    }

    /**
     * Get a token from token_get_all() as its ID and text.
     *
     * @param array{int, string, int}|string $token The token.
     * @return array{?int, string} Its ID, or null for a character, and its text.
     */
    private static function token(array|string $token): array
    {
        return is_array($token) ? [$token[0], $token[1]] : [null, $token];
    }
}
