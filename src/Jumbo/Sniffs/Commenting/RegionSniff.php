<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks `#region` and `#endregion` comments, which mark code that editors can fold.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule, in a sniff of its own so it can be turned
 * off. A marker is a comment on a line of its own:
 *
 * - After `#`, with or without spaces, `region` or `endregion` in any case, then a space or the end of the line.
 * - After `//`, the same words in lower case only, so `// Region lookups` and `// regional prices` are ordinary
 *   comments.
 *
 * Its form is `#region`, then a space and a description or the end of the line, or `#endregion`. Every `#region` has
 * an `#endregion` after it, and each `#endregion` closes the last `#region` still open. Both are directly in the file,
 * a namespace, or the body of a named class, interface, trait or enum, and in the same one. Exactly one blank line
 * comes before and after each, except next to an opening brace before it or a closing brace after it, and after one
 * that ends the file, where none does.
 *
 * Its indent is checked by PERCS31.WhiteSpace.ConsistentIndent, with `checkComments` on in Jumbo.
 */
class RegionSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MARKER = 'Marker';
    public const string CODE_UNMATCHED = 'Unmatched';
    public const string CODE_PLACEMENT = 'Placement';
    public const string CODE_BLANK_LINES = 'BlankLines';

    /**
     * The scopes a marker may be directly in, besides the file.
     */
    private const array BLOCK_SCOPES = [T_NAMESPACE, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_OPEN_TAG];
    }

    /**
     * Processes this test, when one of its tokens is encountered. The whole file is checked from its first opening
     * tag, as each `#region` is matched to its `#endregion` in one pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{int, false|int|null}> $open */
        $open = [];
        $comment = $phpcsFile->findNext(T_COMMENT, $stackPtr);
        while ($comment !== false) {
            $marker = self::readMarker($phpcsFile, $comment);
            if ($marker !== null) {
                [$isEnd, $canonical] = $marker;
                self::checkMarker($phpcsFile, $comment, $canonical);
                $block = self::findBlock($phpcsFile, $comment);
                if ($block === false) {
                    $error = 'A %s must be directly in the file, a namespace, or a class, interface, trait or enum';
                    $phpcsFile->addError($error, $comment, self::CODE_PLACEMENT, [$isEnd ? '#endregion' : '#region']);
                }

                if (!$isEnd) {
                    $open[] = [$comment, $block];
                } elseif ($open === []) {
                    $error = 'An #endregion must close a #region before it';
                    $phpcsFile->addError($error, $comment, self::CODE_UNMATCHED);
                } else {
                    [, $regionBlock] = array_pop($open);
                    if ($block !== false && $regionBlock !== false && $regionBlock !== $block) {
                        $error = 'An #endregion must be in the same block as its #region';
                        $phpcsFile->addError($error, $comment, self::CODE_PLACEMENT);
                    }
                }

                self::checkBlankLines($phpcsFile, $comment);
            }

            $comment = $phpcsFile->findNext(T_COMMENT, ($comment + 1));
        }

        foreach ($open as [$region]) {
            $phpcsFile->addError('A #region must have an #endregion after it', $region, self::CODE_UNMATCHED);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Read a comment as a marker.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the comment.
     * @return array{bool, string}|null Whether it's an `#endregion`, and its canonical form, or null if it isn't a
     *     marker.
     */
    private static function readMarker(File $phpcsFile, int $comment): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $before = $phpcsFile->findPrevious(T_WHITESPACE, ($comment - 1), null, true);
        if ($before !== false && $tokens[$before]['line'] === $tokens[$comment]['line']) {
            return null;
        }

        $content = $tokens[$comment]['orig_content'] ?? $tokens[$comment]['content'];
        $pattern = str_starts_with($content, '#')
            ? '/^#[ \t]*(region|endregion)(?:[ \t]+(.*?))?[ \t]*(\r?\n)?$/is'
            : '/^\/\/[ \t]*(region|endregion)(?:[ \t]+(.*?))?[ \t]*(\r?\n)?$/s';
        if (preg_match($pattern, $content, $matches) !== 1) {
            return null;
        }

        $word = strtolower($matches[1]);
        $description = $matches[2] ?? '';
        $canonical = "#{$word}" . ($description === '' ? '' : " {$description}") . ($matches[3] ?? '');

        return [$word === 'endregion', $canonical];
    }

    /**
     * Report a marker that isn't in its canonical form, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the marker.
     * @param string $canonical Its canonical form.
     */
    private static function checkMarker(File $phpcsFile, int $comment, string $canonical): void
    {
        // The original content, as the tab width setting replaces a tab in the comment's text with spaces.
        $token = $phpcsFile->getTokens()[$comment];
        if (($token['orig_content'] ?? $token['content']) === $canonical) {
            return;
        }

        $error = 'Region marker must be written "%s"';
        $data = [rtrim($canonical)];
        if ($phpcsFile->addFixableError($error, $comment, self::CODE_MARKER, $data)) {
            $phpcsFile->fixer->replaceToken($comment, $canonical);
        }
    }

    /**
     * Find the block a marker is directly in: the opening brace of a namespace, class, interface, trait or enum, or
     * null for the file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the marker.
     * @return false|int|null The position of the block's opening brace, null for the file, or false if the marker is
     *     in anything else, at any depth, such as a function, a property hook or an array.
     */
    private static function findBlock(File $phpcsFile, int $comment): false|int|null
    {
        $tokens = $phpcsFile->getTokens();
        $block = null;
        $opener = self::findEnclosingOpener($phpcsFile, $comment);
        while ($opener !== null) {
            $condition = $tokens[$opener]['scope_condition'] ?? null;
            $isBlock = $tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET && is_int($condition)
                && in_array($tokens[$condition]['code'], self::BLOCK_SCOPES, true);
            if (!$isBlock) {
                return false;
            }

            $block ??= $opener;
            $opener = self::findEnclosingOpener($phpcsFile, $opener);
        }

        return $block;
    }

    /**
     * Find the innermost opening bracket or parenthesis around a position.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $position The position.
     * @return ?int The position of the opener, or null if there's none.
     */
    private static function findEnclosingOpener(File $phpcsFile, int $position): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = ($position - 1); $i >= 0; $i--) {
            $closer = $tokens[$i]['bracket_closer'] ?? $tokens[$i]['parenthesis_closer'] ?? null;
            if (is_int($closer) && $closer !== $i) {
                if ($closer > $position) {
                    return $i;
                }

                continue;
            }

            $opener = $tokens[$i]['bracket_opener'] ?? $tokens[$i]['parenthesis_opener'] ?? null;
            if (is_int($opener) && $opener < $i) {
                $i = $opener;
            }
        }

        return null;
    }

    /**
     * Report and fix the blank lines before and after a marker.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the marker.
     */
    private static function checkBlankLines(File $phpcsFile, int $comment): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($comment - 1), null, true);
        if ($previous !== false) {
            $isOpener = $tokens[$previous]['code'] === T_OPEN_CURLY_BRACKET;
            self::checkGap($phpcsFile, $comment, $previous, $comment, $isOpener ? 0 : 1);
        }

        $next = $phpcsFile->findNext(T_WHITESPACE, ($comment + 1), null, true);
        $isCloser = $next !== false && $tokens[$next]['code'] === T_CLOSE_CURLY_BRACKET;
        self::checkGap(
            $phpcsFile,
            $comment,
            $comment,
            $next === false ? null : $next,
            $next === false || $isCloser ? 0 : 1,
        );
    }

    /**
     * Report and fix the number of blank lines between two tokens, one of which is the marker.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the marker.
     * @param int $earlier The position of the token before the gap.
     * @param ?int $later The position of the token after the gap, or null for the end of the file.
     * @param int $expected The number of blank lines wanted.
     */
    private static function checkGap(File $phpcsFile, int $comment, int $earlier, ?int $later, int $expected): void
    {
        $tokens = $phpcsFile->getTokens();
        $fromLine = $tokens[$earlier]['line'];
        $toLine = $later === null ? $tokens[$phpcsFile->numTokens - 1]['line'] + 1 : $tokens[$later]['line'];
        $found = $toLine - $fromLine - 1;
        if ($found === $expected) {
            return;
        }

        $error = 'Expected %s blank line%s %s a region marker; found %s';
        $data = [$expected, $expected === 1 ? '' : 's', $earlier === $comment ? 'after' : 'before', $found];
        if (!$phpcsFile->addFixableError($error, $comment, self::CODE_BLANK_LINES, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        if ($found < $expected && $earlier === $comment) {
            $phpcsFile->fixer->addNewline($comment);
        } elseif ($found < $expected) {
            $lineStart = $comment;
            while ($tokens[$lineStart - 1]['line'] === $tokens[$comment]['line']) {
                $lineStart--;
            }

            $phpcsFile->fixer->addNewlineBefore($lineStart);
        } else {
            // Remove whole blank lines, keeping the ones expected next to the earlier token.
            $firstRemoved = $fromLine + 1 + $expected;
            for ($i = ($earlier + 1); $i < ($later ?? $phpcsFile->numTokens); $i++) {
                if ($tokens[$i]['line'] >= $firstRemoved && $tokens[$i]['line'] < $toLine) {
                    $phpcsFile->fixer->replaceToken($i, '');
                }
            }
        }

        $phpcsFile->fixer->endChangeset();
    }
}
