<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for collapsing a multi-line bracketed construct, such as an array or a control structure header, onto
 * one line.
 *
 * The collapsed text has single spaces between tokens, no space inside brackets or parentheses or around `->`, `?->`
 * and `::`, and no trailing commas.
 *
 * A construct is never collapsed if it contains:
 * - A comment, which would be lost or would comment out the rest of the line.
 * - A heredoc, nowdoc, or multi-line string, whose line breaks are part of the value.
 * - A brace body, such as a closure, anonymous class or match expression, which is harder to read on one line.
 * - An attribute block on a closure or an arrow function, which goes on a line of its own.
 */
class SingleLineHelper
{
    /**
     * Tokens that open a bracketed group, so no space follows them.
     *
     * @var list<int|string>
     */
    private const array OPENERS = [T_OPEN_SHORT_ARRAY, T_OPEN_SQUARE_BRACKET, T_OPEN_PARENTHESIS, T_ATTRIBUTE];

    /**
     * Tokens that close a bracketed group, so no space or trailing comma comes before them.
     *
     * @var list<int|string>
     */
    private const array CLOSERS = [T_CLOSE_SHORT_ARRAY, T_CLOSE_SQUARE_BRACKET, T_CLOSE_PARENTHESIS];

    /**
     * Tokens with no space on either side: object operators, and the symbols of a compound type.
     *
     * @var list<int|string>
     */
    private const array OBJECT_OPERATORS = [
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
        T_TYPE_UNION,
        T_TYPE_INTERSECTION,
    ];

    /**
     * Tokens that stop a construct from being collapsed.
     *
     * @var list<int|string>
     */
    private const array BLOCKERS = [
        T_COMMENT,
        T_DOC_COMMENT_OPEN_TAG,
        T_PHPCS_DISABLE,
        T_PHPCS_ENABLE,
        T_PHPCS_IGNORE,
        T_PHPCS_IGNORE_FILE,
        T_PHPCS_SET,
        T_START_HEREDOC,
        T_START_NOWDOC,
        T_OPEN_CURLY_BRACKET,
    ];

    /**
     * Get the tokens from an opening to a closing bracket written on one line, if they can be collapsed and the
     * resulting line fits.
     *
     * The whole resulting line must fit: the text before the opening bracket, the collapsed text, and the text after
     * the closing bracket on its line, or as much of it as $afterLength says must stay there. This means a fix can
     * never create a line-length error.
     *
     * If the line starts with the closer of an earlier multi-line array that will also be collapsed, this one is left
     * for the next fixer pass. Both would be fixed in the same pass, and the joined line could be too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openPtr The position of the opening bracket.
     * @param int $closePtr The position of the closing bracket.
     * @param int $maxLineLength The maximum line length.
     * @param ?int $afterLength The length of the text that must stay after the closing bracket on its line, or null for
     * all the text there now.
     * @return ?string The collapsed text, or null if it can't be collapsed or doesn't fit.
     */
    public static function collapse(
        File $phpcsFile,
        int $openPtr,
        int $closePtr,
        int $maxLineLength,
        ?int $afterLength = null,
    ): ?string {
        $tokens = $phpcsFile->getTokens();

        // Defer to the next pass if an earlier array on this line will be collapsed in this one.
        $firstPtr = $phpcsFile->findFirstOnLine(T_WHITESPACE, $openPtr, true);
        if ($firstPtr !== false && $firstPtr !== $openPtr && $tokens[$firstPtr]['code'] === T_CLOSE_SHORT_ARRAY) {
            $prevOpenPtr = $tokens[$firstPtr]['bracket_opener'];
            if (
                $tokens[$prevOpenPtr]['line'] !== $tokens[$firstPtr]['line']
                && self::collapse($phpcsFile, $prevOpenPtr, $firstPtr, $maxLineLength) !== null
            ) {
                return null;
            }
        }

        if (self::hasBlocker($phpcsFile, $openPtr, $closePtr)) {
            return null;
        }

        $result = '';
        $lineLength = $tokens[$openPtr]['column'] - 1;
        $pendingSpace = false;
        for ($i = $openPtr; $i <= $closePtr; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_WHITESPACE) {
                $pendingSpace = true;
                continue;
            }

            // Drop trailing commas.
            if ($code === T_COMMA) {
                $nextPtr = $phpcsFile->findNext(T_WHITESPACE, $i + 1, $closePtr + 1, true);
                if ($nextPtr !== false && in_array($tokens[$nextPtr]['code'], self::CLOSERS, true)) {
                    continue;
                }
            }

            // One space between tokens, but none just inside brackets and parentheses or around object operators.
            if ($pendingSpace && $result !== '') {
                $prevCode = $tokens[$phpcsFile->findPrevious(T_WHITESPACE, $i - 1, $openPtr, true)]['code'];
                $noSpaceAfter = in_array($prevCode, [...self::OPENERS, ...self::OBJECT_OPERATORS], true);
                $noSpaceBefore = in_array($code, [...self::CLOSERS, ...self::OBJECT_OPERATORS], true);
                if (!$noSpaceAfter && !$noSpaceBefore) {
                    $result .= ' ';
                    $lineLength++;
                }
            }
            $pendingSpace = false;
            $result .= $tokens[$i]['content'];
            $lineLength += mb_strlen($tokens[$i]['content']);

            // Stop as soon as it can't fit. An enclosing array is usually far too long, and building all of it for each
            // nested array would be quadratic.
            if ($lineLength > $maxLineLength) {
                return null;
            }
        }

        // Add the text after the closing bracket on its line.
        if ($afterLength === null) {
            $after = '';
            for ($i = $closePtr + 1; isset($tokens[$i]) && !str_contains($tokens[$i]['content'], "\n"); $i++) {
                $after .= $tokens[$i]['content'];
            }
            $afterLength = mb_strlen(rtrim($after));
        }
        $lineLength += $afterLength;

        return $lineLength <= $maxLineLength ? $result : null;
    }

    /**
     * Check whether any token in a span stops it from being collapsed: a comment, a heredoc or nowdoc, a `{`, as of a
     * closure or property hook, an attribute block on a closure or an arrow function, or a token with a line break in
     * it, such as a multi-line string, whose line break is part of its value.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the span's first token.
     * @param int $end The position of its last token.
     * @return bool True if any does.
     */
    public static function hasBlocker(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            if (
                in_array($code, self::BLOCKERS, true)
                || ($code !== T_WHITESPACE && str_contains($tokens[$i]['content'], "\n"))
                || ($code === T_ATTRIBUTE && self::isOnClosure($phpcsFile, $i))
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether an attribute block is on a closure or an arrow function: it comes straight before one, or before
     * the other blocks that do.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of the attribute block's opener.
     * @return bool True if it is.
     */
    public static function isOnClosure(File $phpcsFile, int $attributePtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $attributePtr;
        while ($next !== false && $tokens[$next]['code'] === T_ATTRIBUTE) {
            $closer = $tokens[$next]['attribute_closer'] ?? null;
            if (!is_int($closer)) {
                return false;
            }

            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        }

        return $next !== false && TokenHelper::findClosureKeyword($phpcsFile, $next) !== null;
    }

    /**
     * Replace the tokens from an opening to a closing bracket with collapsed text.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $openPtr The position of the opening bracket.
     * @param int $closePtr The position of the closing bracket.
     * @param string $collapsed The collapsed text, from collapse().
     */
    public static function replace(File $phpcsFile, int $openPtr, int $closePtr, string $collapsed): void
    {
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($openPtr, $collapsed);
        for ($i = $openPtr + 1; $i <= $closePtr; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
        $phpcsFile->fixer->endChangeset();
    }
}
