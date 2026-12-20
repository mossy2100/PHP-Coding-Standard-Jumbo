<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Finds a block or `//` comment straight before a declaration, which must be a docblock.
 *
 * Jumbo.Commenting.DocBlock reports the comment, and makes it a docblock, so Jumbo.Commenting.RequireDocBlock doesn't
 * report the declaration too.
 */
class DeclarationCommentHelper
{
    /**
     * Check whether a declaration has a comment straight before it that must be a docblock.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position to look from, after anything before the declaration and its comments.
     * @param int $start The position of the declaration's first token.
     * @return bool True if it has.
     */
    public static function isBefore(File $phpcsFile, int $from, int $start): bool
    {
        $comment = $phpcsFile->findNext(T_COMMENT, $from, $start);
        while ($comment !== false) {
            if (self::findParts($phpcsFile, $comment) !== null) {
                return true;
            }

            $comment = $phpcsFile->findNext(T_COMMENT, $comment + 1, $start);
        }

        return false;
    }

    /**
     * Find the tokens of a comment straight before a declaration: the lines of a block comment, or a run of `//` lines.
     *
     * Commented-out code, and a comment for a tool, stay as they are, as does a `//` comment between a declaration and
     * its docblock.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the comment's first token.
     * @return ?non-empty-list<int> The positions, or null if it isn't the start of such a comment.
     */
    public static function findParts(File $phpcsFile, int $comment): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $isLine = str_starts_with($tokens[$comment]['content'], '//');
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $comment - 1, null, true);
        if (!self::startsComment($phpcsFile, $comment, $before)) {
            return null;
        }

        // Jumbo.Attributes.AttributeLayout reports a comment between an attribute and its target.
        $codeBefore = $before === false ? null : $tokens[$before]['code'];
        if ($codeBefore === T_ATTRIBUTE_END || ($isLine && $codeBefore === T_DOC_COMMENT_CLOSE_TAG)) {
            return null;
        }

        $parts = $isLine
            ? self::findLineComments($phpcsFile, $comment)
            : self::findBlockCommentLines($phpcsFile, $comment);
        $end = $parts[count($parts) - 1];
        $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        $isStraightBefore = $next !== false && $tokens[$next]['line'] === $tokens[$end]['line'] + 1
            && in_array(DocBlockHelper::findKindAfter($phpcsFile, $end), DocBlockHelper::DECLARATIONS, true);
        $text = implode("\n", array_map(static fn(int $part): string => $tokens[$part]['content'], $parts));

        return $isStraightBefore && !self::isCodeOrAnnotation($text) ? $parts : null;
    }

    /**
     * Check whether a token starts a block comment or a run of `//` comments, on a line of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the token.
     * @param false|int $before The position of the token before it, past any white space, or false if there's none.
     * @return bool True if it does.
     */
    private static function startsComment(File $phpcsFile, int $comment, false|int $before): bool
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$comment]['line'];
        if ($before !== false && $tokens[$before]['line'] >= $line) {
            return false;
        }

        if (str_starts_with($tokens[$comment]['content'], '//')) {
            return $before === false || !self::isLineCommentAt($phpcsFile, $before, $line - 1);
        }

        return str_starts_with($tokens[$comment]['content'], '/*');
    }

    /**
     * Find a run of `//` comments, each on the line after the one before.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the first.
     * @return non-empty-list<int> The positions.
     */
    private static function findLineComments(File $phpcsFile, int $comment): array
    {
        $tokens = $phpcsFile->getTokens();
        $parts = [$comment];
        $end = $comment;
        $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        while ($next !== false && self::isLineCommentAt($phpcsFile, $next, $tokens[$end]['line'] + 1)) {
            $parts[] = $next;
            $end = $next;
            $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        }

        return $parts;
    }

    /**
     * Find the tokens of a block comment, one for each line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the first.
     * @return non-empty-list<int> The positions.
     */
    private static function findBlockCommentLines(File $phpcsFile, int $comment): array
    {
        $tokens = $phpcsFile->getTokens();
        $parts = [$comment];
        $end = self::findBlockCommentEnd($phpcsFile, $comment);
        for ($i = $comment + 1; $i <= $end; $i++) {
            if ($tokens[$i]['code'] === T_COMMENT) {
                $parts[] = $i;
            }
        }

        return $parts;
    }

    /**
     * Check whether a token is a `//` comment on a line, on its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the token.
     * @param int $line The line it should be on.
     * @return bool True if it is.
     */
    private static function isLineCommentAt(File $phpcsFile, int $pointer, int $line): bool
    {
        $token = $phpcsFile->getTokens()[$pointer];

        return $token['code'] === T_COMMENT && str_starts_with($token['content'], '//') && $token['line'] === $line;
    }

    /**
     * Find the last token of a block comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of its first token.
     * @return int The position of its last.
     */
    private static function findBlockCommentEnd(File $phpcsFile, int $comment): int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $comment;
        while (!str_contains($tokens[$end]['content'], '*/') && isset($tokens[$end + 1])) {
            $end = $phpcsFile->findNext(T_COMMENT, $end + 1) ?: $end;
            if ($tokens[$end]['code'] !== T_COMMENT) {
                break;
            }
        }

        return $end;
    }

    /**
     * Check whether a comment is commented-out code, or for a tool, which stay as they are.
     *
     * A comment for a tool is an annotation, which starts with `@` or `phpcs:`, or one that PhpStorm reads:
     * `language=SQL`, `noinspection`, a region, or an `<editor-fold>` tag.
     *
     * @param string $text The comment, with its markers.
     * @return bool True if it is.
     */
    private static function isCodeOrAnnotation(string $text): bool
    {
        $body = preg_replace(['~^\s*(?://|/\*+)[ \t]*~m', '~\*/\s*$~'], '', $text) ?? $text;
        $pattern = '~^\s*(?:@|phpcs:|#\[|language=|noinspection\b|(?:end)?region\b|</?editor-fold\b)~';
        if (preg_match($pattern, $body) === 1) {
            return true;
        }

        foreach (explode("\n", $body) as $line) {
            if (preg_match('/[;{}]\s*$/', rtrim($line)) === 1) {
                return true;
            }
        }

        return false;
    }
}
