<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks `#region` and `#endregion` comments, which mark code that editors can fold.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule, in a sniff of its own so it can be turned
 * off. A marker is a comment on a line of its own:
 *
 * - After `#`, with or without spaces, `region` or `endregion` in any case, then a space or the end of the line.
 * - After `//`, the same words in lower case only, and only where it has a match, so `// Region lookups`,
 *   `// regional prices` and `// region names are in the settings.` are ordinary comments.
 *
 * Its form is `#region`, then a space and a description or the end of the line, or `#endregion`. Every `#region` has an
 * `#endregion` after it, and each `#endregion` closes the last `#region` still open. Both are directly in the file, a
 * namespace, or the body of a named class, interface, trait or enum, and in the same one. Exactly one blank line comes
 * before and after each, except next to an opening brace before it or a closing brace after it, and after one that ends
 * the file, where none does. A marker can't come before a trait use statement, as PER wants the first on the line after
 * the opening brace. The blank lines around a marker in the wrong place aren't checked.
 *
 * Its indent is checked by Jumbo.WhiteSpace.ConsistentIndent, with `checkComments` on in Jumbo.
 *
 * @phpstan-type Marker array{int, bool, bool}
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
     * Processes this test, when one of its tokens is encountered. The whole file is checked from its first opening tag,
     * as each `#region` is matched to its `#endregion` in one pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        [$pairs, $unmatched] = self::pairMarkers(self::findMarkers($phpcsFile, $stackPtr));
        foreach ($pairs as [$region, $endregion]) {
            $block = self::checkPlacement($phpcsFile, $region);
            $endBlock = self::checkPlacement($phpcsFile, $endregion);
            if ($block !== false && $endBlock !== false && $block !== $endBlock) {
                $error = 'An #endregion must be in the same block as its #region';
                $phpcsFile->addError($error, $endregion, self::CODE_PLACEMENT);
            }
        }

        foreach ($unmatched as [$marker, $isEnd]) {
            self::checkPlacement($phpcsFile, $marker);
            $error = $isEnd
                ? 'An #endregion must close a #region before it'
                : 'A #region must have an #endregion after it';
            $phpcsFile->addError($error, $marker, self::CODE_UNMATCHED);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Find the comments that may be markers.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position to start at.
     * @return list<Marker> The markers: the position of each, whether it's an `#endregion`, and whether it starts with
     *     `//`.
     */
    private static function findMarkers(File $phpcsFile, int $start): array
    {
        $tokens = $phpcsFile->getTokens();
        $markers = [];
        $comment = $phpcsFile->findNext(T_COMMENT, $start);
        while ($comment !== false) {
            $marker = self::readMarker($phpcsFile, $comment);
            if ($marker !== null) {
                $markers[] = [$comment, $marker[0], str_starts_with($tokens[$comment]['content'], '//')];
            }

            $comment = $phpcsFile->findNext(T_COMMENT, $comment + 1);
        }

        return $markers;
    }

    /**
     * Match each `#region` to its `#endregion`. A `//` comment with no match is an ordinary comment, such as
     * `// region names are in the settings.`, so it's left out.
     *
     * @param list<Marker> $markers The markers.
     * @return array{list<array{int, int}>, list<Marker>} The positions of each pair, and the `#` markers with no match.
     */
    private static function pairMarkers(array $markers): array
    {
        $open = [];
        $pairs = [];
        $unmatched = [];
        foreach ($markers as $marker) {
            if (!$marker[1]) {
                $open[] = $marker;
            } elseif ($open !== []) {
                $pairs[] = [array_pop($open), $marker];
            } elseif (!$marker[2]) {
                $unmatched[] = $marker;
            }
        }

        // An ordinary comment in a region took the region's #endregion.
        foreach (array_reverse($open) as $region) {
            $isTaken = static fn(array $pair): bool => $pair[0][2] && $pair[0][0] > $region[0];
            $index = $region[2] ? null : array_find_key($pairs, $isTaken);
            if ($index !== null) {
                $pairs[$index] = [$region, $pairs[$index][1]];
            } elseif (!$region[2]) {
                $unmatched[] = $region;
            }
        }

        return [array_map(static fn(array $pair): array => [$pair[0][0], $pair[1][0]], $pairs), $unmatched];
    }

    /**
     * Check a marker's form, its place, and the blank lines around it, which are only checked where it's allowed, as
     * other sniffs remove the blank lines in an array or a call.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the marker.
     * @return false|int|null The block it's directly in, as for findBlock().
     */
    private static function checkPlacement(File $phpcsFile, int $comment): false|int|null
    {
        self::checkMarker($phpcsFile, $comment);
        $block = self::findBlock($phpcsFile, $comment);
        if ($block === false) {
            $error = 'A region marker must be directly in the file, a namespace, or a class, interface, trait or enum';
            $phpcsFile->addError($error, $comment, self::CODE_PLACEMENT);

            return false;
        }

        // PER wants a class's first trait use statement on the line after its opening brace.
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $comment + 1, null, true);
        $isInNamespace = $block === null || $tokens[$tokens[$block]['scope_condition']]['code'] === T_NAMESPACE;
        if ($next !== false && $tokens[$next]['code'] === T_USE && !$isInNamespace) {
            $error = 'A region marker can\'t come before a trait use statement, which starts on the line after the '
                . 'opening brace';
            $phpcsFile->addError($error, $comment, self::CODE_PLACEMENT);

            return $block;
        }

        self::checkBlankLines($phpcsFile, $comment);

        return $block;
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
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $comment - 1, null, true);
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
     */
    private static function checkMarker(File $phpcsFile, int $comment): void
    {
        $canonical = self::readMarker($phpcsFile, $comment)[1] ?? '';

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
        for ($i = $position - 1; $i >= 0; $i--) {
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
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $comment - 1, null, true);
        if ($previous !== false) {
            $isOpener = $tokens[$previous]['code'] === T_OPEN_CURLY_BRACKET;
            self::checkGap($phpcsFile, $comment, $previous, $comment, $isOpener ? 0 : 1);
        }

        $next = $phpcsFile->findNext(T_WHITESPACE, $comment + 1, null, true);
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
            for ($i = $earlier + 1; $i < ($later ?? $phpcsFile->numTokens); $i++) {
                if ($tokens[$i]['line'] >= $firstRemoved && $tokens[$i]['line'] < $toLine) {
                    $phpcsFile->fixer->replaceToken($i, '');
                }
            }
        }

        $phpcsFile->fixer->endChangeset();
    }
}
