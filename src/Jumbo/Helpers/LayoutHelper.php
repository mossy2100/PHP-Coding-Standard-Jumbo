<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for indentation and line layout.
 */
class LayoutHelper
{
    /**
     * Find the indentation of the line a token is on.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return int The number of spaces before the line's first code.
     */
    public static function lineIndent(File $phpcsFile, int $ptr): int
    {
        $firstOnLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $ptr, true);

        return ($firstOnLine === false ? 1 : $phpcsFile->getTokens()[$firstOnLine]['column']) - 1;
    }

    /**
     * Check whether a token is the first code on its line, with only whitespace before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it is.
     */
    public static function startsLine(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $ptr - 1, null, true);

        return $previous === false || $tokens[$previous]['line'] !== $tokens[$ptr]['line'];
    }

    /**
     * Find the array a `foreach` or `match` header hugs: one that starts the header's first expression, and is split
     * over lines because it doesn't fit on a line of its own, as in `foreach ([` ... `] as $value) {`.
     *
     * PER Coding Style 3.1 gives `foreach` and `match` no rule for a split header, and section 11 says a split array's
     * opening bracket MUST NOT be placed on its own line. So such an array stays on the `(` line, and the rest of the
     * header follows its `]`, as a split array argument does in an argument list (section 4.7). An array that fits on a
     * line of its own, indented once past the keyword's line, goes there instead, in the split layout the other control
     * structures have.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $keyword The position of the `foreach` or `match`.
     * @param int $maxLineLength The maximum line length.
     * @param int $indent The number of spaces in one indent.
     * @return ?int The position of the array's opening bracket, or null if the header doesn't hug one.
     */
    public static function findHuggedArray(File $phpcsFile, int $keyword, int $maxLineLength, int $indent): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$keyword]['parenthesis_opener'] ?? null;
        $closer = $tokens[$keyword]['parenthesis_closer'] ?? null;
        if (!in_array($tokens[$keyword]['code'], [T_FOREACH, T_MATCH], true) || !is_int($opener) || !is_int($closer)) {
            return null;
        }

        $first = $phpcsFile->findNext(T_WHITESPACE, $opener + 1, $closer, true);
        if ($first === false || $tokens[$first]['code'] !== T_OPEN_SHORT_ARRAY) {
            return null;
        }

        // The array on one line, wherever it is now. It can't be, if it holds a comment, a heredoc or a closure.
        $collapsed = SingleLineHelper::collapse($phpcsFile, $first, $tokens[$first]['bracket_closer'], PHP_INT_MAX, 0);
        if ($collapsed === null) {
            return $first;
        }

        $width = self::lineIndent($phpcsFile, $keyword) + $indent + mb_strlen($collapsed);

        return $width > $maxLineLength ? $first : null;
    }

    /**
     * Get the length of the code straight after a span on its line, up to the first whitespace or comment: the
     * punctuation that can't move to another line without the span, such as the `,` after an array value or the `);`
     * after a call's last argument.
     *
     * A span fits on its line if its own text and this fit within the line length. Anything after that, such as a
     * `=> value` after an array key, or a comment, has a place of its own to break at, so it's left out.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the span's last token.
     * @return int The number of characters.
     */
    public static function attachedLength(File $phpcsFile, int $end): int
    {
        $tokens = $phpcsFile->getTokens();
        $length = 0;
        for ($i = $end + 1; isset($tokens[$i]); $i++) {
            $code = $tokens[$i]['code'];
            if (
                $code === T_WHITESPACE || isset(Tokens::COMMENT_TOKENS[$code])
                || str_contains($tokens[$i]['content'], "\n")
            ) {
                break;
            }

            $length += mb_strlen($tokens[$i]['content']);
        }

        return $length;
    }

    /**
     * Count the blank lines between two tokens. A line with a comment on it isn't blank.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of the first token.
     * @param int $to The position of the second token.
     * @return int The number of lines between them with only whitespace on.
     */
    public static function countBlankLinesBetween(File $phpcsFile, int $from, int $to): int
    {
        $tokens = $phpcsFile->getTokens();
        $usedLines = [];
        for ($i = $from + 1; $i < $to; $i++) {
            if ($tokens[$i]['code'] !== T_WHITESPACE && $tokens[$i]['line'] > $tokens[$from]['line']) {
                $usedLines[$tokens[$i]['line']] = true;
            }
        }

        // Tokens on the same line have no lines between them.
        $fromLine = $tokens[$from]['line'];
        $toLine = $tokens[$to]['line'];
        assert(is_int($fromLine) && is_int($toLine));

        return max(0, $toLine - $fromLine - 1 - count($usedLines));
    }

    /**
     * Check whether a list in brackets is split across lines: its first item starts on a line after the opening
     * bracket, its closing bracket is on a line after the last item, or an item starts on a later line than the one
     * before it ends.
     *
     * A list on one line isn't split. Nor is one whose only line breaks are inside an item, as in `foo([` ... `]);`, as
     * PER Coding Style 3.1, section 4.7, says a single argument split across lines doesn't split the argument list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening bracket.
     * @param int $closer The position of the closing bracket.
     * @return bool True if the list is split.
     */
    public static function isSplitList(File $phpcsFile, int $opener, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true);
        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, $opener, true);
        if ($first === false || $last === false) {
            return false;
        }

        return $tokens[$first]['line'] !== $tokens[$opener]['line']
            || $tokens[$last]['line'] !== $tokens[$closer]['line']
            || self::hasItemOnLaterLine($phpcsFile, $opener, $closer);
    }

    /**
     * Check whether an item in a list in brackets starts on a later line than the one before it ends, as in `foo($a,`
     * then `$b);`, or a closure's closing brace, then `$b` on the next line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening bracket.
     * @param int $closer The position of the closing bracket.
     * @return bool True if an item does.
     */
    public static function hasItemOnLaterLine(File $phpcsFile, int $opener, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = null;
        $afterComma = false;
        for ($i = $opener + 1; $i < $closer; $i++) {
            if (isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                continue;
            }

            if ($afterComma && $previous !== null && $tokens[$i]['line'] !== $tokens[$previous]['line']) {
                return true;
            }

            $afterComma = $tokens[$i]['code'] === T_COMMA;
            if (!$afterComma) {
                // Skip what's nested, such as a closure's parameters and body, or an array.
                $i = TokenHelper::findCloser($tokens[$i]) ?? $i;
                $previous = $i;
            }
        }

        return false;
    }

    /**
     * Check whether a token is a blank line: whitespace that starts a line and ends it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if the token is a line with nothing on it.
     */
    public static function isBlankLine(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();

        return $tokens[$ptr]['code'] === T_WHITESPACE && $tokens[$ptr]['column'] === 1 && isset($tokens[$ptr + 1])
            && $tokens[$ptr]['line'] !== $tokens[$ptr + 1]['line'];
    }

    /**
     * Find the blank lines straight before a token, with only whitespace between them and the token.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return list<int> The position of each blank line's whitespace token, nearest first.
     */
    public static function findBlankLinesBefore(File $phpcsFile, int $ptr): array
    {
        $tokens = $phpcsFile->getTokens();
        $blankLines = [];
        for ($i = $ptr - 1; $i >= 0 && $tokens[$i]['code'] === T_WHITESPACE; $i--) {
            if (self::isBlankLine($phpcsFile, $i)) {
                $blankLines[] = $i;
            }
        }

        return $blankLines;
    }

    /**
     * Find the blank lines straight after a token, with only whitespace between the token and them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return list<int> The position of each blank line's whitespace token, nearest first.
     */
    public static function findBlankLinesAfter(File $phpcsFile, int $ptr): array
    {
        $tokens = $phpcsFile->getTokens();
        $blankLines = [];
        for ($i = $ptr + 1; isset($tokens[$i]) && $tokens[$i]['code'] === T_WHITESPACE; $i++) {
            if (self::isBlankLine($phpcsFile, $i)) {
                $blankLines[] = $i;
            }
        }

        return $blankLines;
    }

    /**
     * Find the comment that ends a token's line, as in `foo( // Why.`, with only whitespace and other comments between
     * the two.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return ?int The position of the last comment token on the line, or null if the line has none after the token, or
     * has code after it.
     */
    public static function findTrailingComment(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $comment = null;
        for ($i = $ptr + 1; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$ptr]['line']; $i++) {
            if (!isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                return null;
            }

            if ($tokens[$i]['code'] !== T_WHITESPACE) {
                $comment = $i;
            }
        }

        return $comment;
    }

    /**
     * Find the last token of a statement: its end, or that of a comment at the end of its last line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the statement's semicolon or closing brace.
     * @return int The position of the last token.
     */
    public static function findLineEnd(File $phpcsFile, int $end): int
    {
        $tokens = $phpcsFile->getTokens();
        $last = self::findTrailingComment($phpcsFile, $end) ?? $end;

        // A block comment may go on over the next lines, each of which is a token.
        $isBlock = $tokens[$last]['code'] === T_COMMENT && preg_match('/^(#|\/\/)/', $tokens[$last]['content']) !== 1;
        while (
            $isBlock && !str_ends_with($tokens[$last]['content'], '*/') && $tokens[$last + 1]['code'] === T_COMMENT
        ) {
            $last++;
        }

        return $last;
    }

    /**
     * Find the blank lines at the start and the end of a list: straight after its opening bracket, and straight before
     * its closing one.
     *
     * PER Coding Style 3.1, section 2.3, allows blank lines "except where explicitly forbidden", so one between two
     * items of a list is fine, and isn't looked for. But the first item goes on the line after the opening bracket, and
     * the closing bracket on the line after the last, so a blank line at either end is reported.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening bracket.
     * @param int $closer The position of the closing bracket.
     * @param bool $isAfterComment Whether a comment that ends the opening bracket's line is part of that line, so a
     * blank line after it is at the start of the list.
     * @return list<int> The position of each blank line's whitespace token, in order.
     */
    public static function findBlankLinesAtStartAndEnd(
        File $phpcsFile,
        int $opener,
        int $closer,
        bool $isAfterComment = false,
    ): array {
        $tokens = $phpcsFile->getTokens();
        $blankLines = [];
        $start = $isAfterComment ? (self::findTrailingComment($phpcsFile, $opener) ?? $opener) : $opener;
        for ($i = $start + 1; $i < $closer && $tokens[$i]['code'] === T_WHITESPACE; $i++) {
            if (self::isBlankLine($phpcsFile, $i)) {
                $blankLines[$i] = $i;
            }
        }

        for ($i = $closer - 1; $i > $opener && $tokens[$i]['code'] === T_WHITESPACE; $i--) {
            if (self::isBlankLine($phpcsFile, $i)) {
                $blankLines[$i] = $i;
            }
        }

        sort($blankLines);

        return $blankLines;
    }

    /**
     * Find the fewest line breaks in a chain of pieces joined by ` => `, such as nested arrow functions, that let every
     * line fit, breaking before the earliest arrows first on a tie. Each arrow that breaks starts a line indented once
     * past the line before it, with `=> ` and the piece after it.
     *
     * @param list<int> $lengths The length of the piece after each arrow.
     * @param int $start The number of characters before the first arrow, and the space before it, on its line.
     * @param int $indent The indent for the first new line.
     * @param int $trailing The number of characters straight after the last piece.
     * @param int $maxLineLength The line length.
     * @param int $indentSize The number of spaces in one indent.
     * @return array{list<int>, int}|null The indexes of the arrows to break before, and the number of characters before
     * the end on the last line, or null if no layout fits.
     */
    public static function findChainBreaks(
        array $lengths,
        int $start,
        int $indent,
        int $trailing,
        int $maxLineLength,
        int $indentSize,
    ): ?array {
        $count = count($lengths);
        for ($size = 1; $size <= $count; $size++) {
            foreach (self::combinations(range(0, $count - 1), $size) as $broken) {
                $end = $start;
                $lineIndent = $indent - $indentSize;
                $fits = true;
                foreach ($lengths as $index => $length) {
                    if (!in_array($index, $broken, true)) {
                        $end += 4 + $length;
                        continue;
                    }

                    $fits = $fits && $end <= $maxLineLength;
                    $lineIndent += $indentSize;
                    $end = $lineIndent + 3 + $length;
                }

                if ($fits && $end + $trailing <= $maxLineLength) {
                    return [$broken, $end];
                }
            }
        }

        return null;
    }

    /**
     * Get every combination of a given size of a list's items, in order, the earliest items first.
     *
     * @param list<int> $items The items.
     * @param int $size The size.
     * @return list<list<int>> The combinations.
     */
    private static function combinations(array $items, int $size): array
    {
        if ($size === 0) {
            return [[]];
        }

        $result = [];
        foreach ($items as $index => $item) {
            foreach (self::combinations(array_slice($items, $index + 1), $size - 1) as $rest) {
                $result[] = [$item, ...$rest];
            }
        }

        return $result;
    }

    /**
     * Check whether Jumbo.WhiteSpace.ScopeIndent checks the indent of a line's first token exactly, so it reports too
     * much indent as well as too little: a keyword with a body, such as `if` or `function`, its closing brace, or a
     * declaration's modifier, as in `public const` or `private function`, but not one before a variable, a closure, an
     * arrow function, `::`, or in a parameter list. Inside parentheses or an array it may not be, but a statement there
     * doesn't start a line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it does.
     */
    public static function hasExactIndent(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (isset(Tokens::SCOPE_OPENERS[$tokens[$ptr]['code']])) {
            return isset($tokens[$ptr]['scope_opener']);
        }

        if ($tokens[$ptr]['code'] === T_CLOSE_CURLY_BRACKET) {
            return isset($tokens[$ptr]['scope_condition']);
        }

        if (!isset(Tokens::METHOD_MODIFIERS[$tokens[$ptr]['code']]) || $tokens[$ptr + 1]['code'] === T_DOUBLE_COLON) {
            return false;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $ptr + 1, null, true);
        if ($next !== false && in_array($tokens[$next]['code'], [T_CLOSURE, T_VARIABLE, T_FN], true)) {
            return false;
        }

        $parenthesis = array_key_last($tokens[$ptr]['nested_parenthesis'] ?? []);

        return $parenthesis === null || !isset($tokens[$parenthesis]['parenthesis_owner'])
            || $tokens[$tokens[$parenthesis]['parenthesis_owner']]['code'] !== T_FUNCTION;
    }

    /**
     * Find the multi-line array a comment on its own line sits in, between its elements: after the opening bracket or a
     * comma, directly inside the array.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the comment.
     * @return ?int The position of the array's opening bracket, or `(` for `array()`, or null if it isn't in one.
     */
    public static function findArrayOfComment(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $ptr - 1, null, true);
        if (
            $previous === false || ($tokens[$previous]['code'] !== T_COMMA && !self::opensArray($phpcsFile, $previous))
        ) {
            return null;
        }

        $opener = $tokens[$previous]['code'] === T_COMMA ? self::findBracketAround($phpcsFile, $previous) : $previous;

        return $opener !== null && self::opensArray($phpcsFile, $opener)
            && $tokens[$opener]['line'] < $tokens[$ptr]['line']
            ? $opener
            : null;
    }

    /**
     * Find the innermost bracket, parenthesis, brace, or attribute a token is directly inside, stepping back over each
     * bracketed part before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return ?int The position of the opening token, or null if there isn't one.
     */
    private static function findBracketAround(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closers = [
            T_CLOSE_SHORT_ARRAY,
            T_CLOSE_SQUARE_BRACKET,
            T_CLOSE_PARENTHESIS,
            T_CLOSE_CURLY_BRACKET,
            T_ATTRIBUTE_END,
        ];
        $openers = [T_OPEN_SHORT_ARRAY, T_OPEN_SQUARE_BRACKET, T_OPEN_PARENTHESIS, T_OPEN_CURLY_BRACKET, T_ATTRIBUTE];
        for ($i = $ptr - 1; $i >= 0; $i--) {
            if (in_array($tokens[$i]['code'], $openers, true)) {
                return $i;
            }

            if (in_array($tokens[$i]['code'], $closers, true)) {
                $opener = $tokens[$i]['bracket_opener'] ?? $tokens[$i]['parenthesis_opener']
                    ?? $tokens[$i]['attribute_opener'] ?? null;
                if (!is_int($opener)) {
                    return null;
                }

                $i = $opener;
            }
        }

        return null;
    }

    /**
     * Check whether a token opens an array: a short array's `[`, or the `(` of `array()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it does.
     */
    private static function opensArray(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$ptr]['code'] === T_OPEN_SHORT_ARRAY) {
            return true;
        }

        $owner = $tokens[$ptr]['parenthesis_owner'] ?? null;

        return $tokens[$ptr]['code'] === T_OPEN_PARENTHESIS && is_int($owner) && $tokens[$owner]['code'] === T_ARRAY;
    }
}
