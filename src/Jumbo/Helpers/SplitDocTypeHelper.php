<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Helper class for a doc type split across lines, read from its tag's text, as the doc parser can't read every split.
 */
class SplitDocTypeHelper
{
    /**
     * A quoted string, or a comment, which goes on to the end of its line.
     */
    private const string QUOTED_OR_COMMENT = '/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|\/\/.*$/';

    /**
     * Find the lines a doc type goes on to, when its tag's line ends inside it: after a `|`, `&` or `,`, or with a
     * bracket open.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $string The position of the tag's value on its line.
     * @return ?list<int> The positions of the values of the lines it goes on to, or null if it isn't split there.
     */
    public static function findLines(File $phpcsFile, int $string): ?array
    {
        $tokens = $phpcsFile->getTokens();
        [$depth, $isOpen] = self::scan((string) $tokens[$string]['content'], 0);
        $lines = [];
        for ($i = $string + 1; isset($tokens[$i]) && $isOpen; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_DOC_COMMENT_CLOSE_TAG || $code === T_DOC_COMMENT_TAG) {
                return null;
            }

            if ($code === T_DOC_COMMENT_STRING) {
                $lines[] = $i;
                [$depth, $isOpen] = self::scan((string) $tokens[$i]['content'], $depth);
            }
        }

        return $lines === [] || $isOpen ? null : $lines;
    }

    /**
     * Join the lines of a doc type, with a space after each comma, and no comma before a closing bracket.
     *
     * @param list<string> $lines The text of each line.
     * @return string The type on one line.
     */
    public static function join(array $lines): string
    {
        $joined = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^[>)}\]]/', $line) === 1) {
                $joined = rtrim($joined, ',');
            }

            $isTight = $joined === '' || preg_match('/[|&<({\[]$/', $joined) === 1
                || preg_match('/^[|&>)}\]]/', $line) === 1;
            $joined .= ($isTight ? '' : ' ') . $line;
        }

        return $joined;
    }

    /**
     * Check whether a line of a doc type ends with a comment, which would hide what's joined after it.
     *
     * @param string $line The line's text.
     * @return bool True if it does.
     */
    public static function hasComment(string $line): bool
    {
        return str_contains(self::mask($line), '//');
    }

    /**
     * Get the `|` or `&` a line of a doc type ends with, before any comment.
     *
     * @param string $line The line's text.
     * @return ?string The symbol, or null if it ends with anything else.
     */
    public static function findLastSymbol(string $line): ?string
    {
        return preg_match('~([|&])\s*(?://|$)~', self::mask($line), $matches) === 1 ? $matches[1] : null;
    }

    /**
     * Scan the text of a doc type's line, to find whether the type goes on past its end.
     *
     * @param string $text The line's text.
     * @param int $depth How many brackets are open at its start.
     * @return array{int, bool} How many brackets are open at its end, and whether the type goes on: a bracket open, or
     *     a `|`, `&` or `,` last.
     */
    private static function scan(string $text, int $depth): array
    {
        $text = (string) preg_replace('~\s*//$~', '', self::mask($text));
        $isOpenEnded = preg_match('/[|&,]$/', rtrim($text)) === 1;
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            if (str_contains('<({[', $char)) {
                $depth++;
            } elseif (str_contains('>)}]', $char) && ($char !== '>' || ($text[$i - 1] ?? '') !== '-')) {
                $depth--;
            } elseif ($depth === 0 && ctype_space($char)) {
                // The type ends at a space outside brackets, unless the line ends there after an operator.
                return [0, trim(substr($text, $i)) === '' && $isOpenEnded];
            }
        }

        return [$depth, $depth > 0 || $isOpenEnded];
    }

    /**
     * Hide what's in a line's quoted strings and comment, whose brackets and symbols aren't the type's.
     *
     * @param string $line The line's text.
     * @return string The line, with each string replaced with `_`s, and the text of its comment removed.
     */
    private static function mask(string $line): string
    {
        return (string) preg_replace_callback(
            self::QUOTED_OR_COMMENT,
            static fn(array $matches): string
                => str_starts_with($matches[0], '//') ? '//' : str_repeat('_', strlen($matches[0])),
            $line,
        );
    }
}
