<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Requires a to-do note to be written `@todo`, and a note of something broken `@fixme`, with a note after it.
 *
 * PER Coding Style 3.1 has no rule for comments, so this is an extra rule, in a sniff of its own so it can be turned
 * off. It checks `//`, `#` and block comments, and docblocks.
 *
 * A marker is only read where it starts the comment's text, or a line of it, so `// Clear the todo list.` isn't one.
 * It's `TODO` or `FIXME` in upper case, either word in any case followed by a colon, as in `Todo:`, or the `@` form in
 * any case, as in `@TODO`. It's fixed to `@todo` or `@fixme`, and any spaces, colon or hyphen before the note become
 * one space. The note is kept as written.
 *
 * In a docblock, a marker in the summary or description is moved, with its note, to the start of the tags, as a tag
 * line there would end the description. It's only moved when the line after it is blank, a tag, or the end of the
 * docblock, so where the note ends is clear. A line in a fenced code block isn't read, nor is one in an indented code
 * block, as in Markdown: after a blank line, with four or more spaces after the star.
 */
class TodoSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_FORMAT = 'Format';
    public const string CODE_NOT_IN_TAGS = 'NotInTags';
    public const string CODE_MISSING_NOTE = 'MissingNote';

    /**
     * A marker at the start of a comment's text, with the spaces, colon or hyphen after it.
     */
    private const string MARKER = '/^(?:@((?i)todo|fixme)(?![\w-])|(TODO|FIXME)(?![\w-])|((?i)todo|fixme)(?=[ \t]*:))[ '
        . '\t:-]*/';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_COMMENT, T_DOC_COMMENT_OPEN_TAG];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_COMMENT) {
            self::processComment($phpcsFile, $stackPtr);

            return;
        }

        $closer = $tokens[$stackPtr]['comment_closer'] ?? null;
        if (is_int($closer)) {
            self::processDocBlock($phpcsFile, $stackPtr, $closer);
        }
    }

    /**
     * Check one line of a `//`, `#` or block comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private static function processComment(File $phpcsFile, int $stackPtr): void
    {
        // The original content, as the tab width setting replaces a tab in the comment's text with spaces.
        $token = $phpcsFile->getTokens()[$stackPtr];
        $content = $token['orig_content'] ?? $token['content'];
        $prefixPattern = match (true) {
            str_starts_with($content, '//') => '/^\/\/[ \t]*/',
            str_starts_with($content, '#') => '/^#[ \t]*/',
            str_starts_with($content, '/*') => '/^\/\*+[ \t]*/',
            default => '/^[ \t]*(?:\*(?!\/)[ \t]*)?/',
        };
        preg_match($prefixPattern, $content, $matches);
        $prefix = $matches[0] ?? '';
        $marker = self::readMarker(substr($content, strlen($prefix)));
        if ($marker === null) {
            return;
        }

        [$canonical, $hasNote] = $marker;
        $fixed = "{$prefix}{$canonical}";
        if ($fixed !== $content && self::reportFormat($phpcsFile, $stackPtr, $canonical)) {
            $phpcsFile->fixer->replaceToken($stackPtr, $fixed);
        }

        if (!$hasNote) {
            self::reportMissingNote($phpcsFile, $stackPtr);
        }
    }

    /**
     * Check the lines of a docblock, and move a marker out of its summary or description.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private static function processDocBlock(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $text = '';
        for ($i = $opener; $i <= $closer; $i++) {
            $text .= $tokens[$i]['orig_content'] ?? $tokens[$i]['content'];
        }

        $lines = explode("\n", $text);
        $lineTokens = self::findLineTokens($phpcsFile, $opener, $closer);
        $firstLine = $tokens[$opener]['line'];
        if (count($lines) === 1) {
            self::processOneLineDocBlock($phpcsFile, $opener, $closer, $text);

            return;
        }

        // Read each marker line, and the first tag that isn't a marker.
        $markers = [];
        $firstTag = null;
        $isInFence = false;
        $isInIndentedCode = false;
        $last = count($lines) - 1;
        for ($i = 1; $i < $last; $i++) {
            if (preg_match('/^[ \t]*\*?([ \t]*)(.*)$/', $lines[$i], $matches) !== 1) {
                continue;
            }

            [, $indent, $rest] = $matches;
            if (!self::isBlank($lines[$i])) {
                $isIndented = strlen(str_replace("\t", '    ', $indent)) >= 4;
                $isInIndentedCode = $isIndented && ($isInIndentedCode || self::isBlank($lines[$i - 1]));
            }

            if ($isInIndentedCode && !$isInFence) {
                continue;
            }

            if (str_starts_with($rest, '```')) {
                $isInFence = !$isInFence;

                continue;
            }

            $marker = $isInFence ? null : self::readMarker($rest);
            if ($marker !== null) {
                $markers[$i] = [substr($lines[$i], 0, strlen($lines[$i]) - strlen($rest)) . $marker[0], $marker[1]];
            } elseif (!$isInFence && $firstTag === null && preg_match('/^@[A-Za-z]/', $rest) === 1) {
                $firstTag = $i;
            }
        }

        if ($markers === []) {
            return;
        }

        $isFixing = false;
        $moves = [];
        foreach ($markers as $i => [$fixedLine, $hasNote]) {
            $token = $lineTokens[$firstLine + $i] ?? $opener;
            $isMisplaced = self::isBeforeText($lines, $i, $firstTag ?? $last, $markers);
            $isMovable = $isMisplaced && self::isLineBreak($lines, $i + 1, $markers);

            // A marker that can't be moved is left as it is, as a tag line there would end the description.
            $isStuck = $isMisplaced && !$isMovable;
            if ($isStuck) {
                unset($markers[$i]);
            }

            if ($fixedLine !== $lines[$i]) {
                $isFixing = self::reportFormat($phpcsFile, $token, ltrim($fixedLine, " \t*"), !$isStuck) || $isFixing;
            }

            if (!$hasNote) {
                self::reportMissingNote($phpcsFile, $token);
            }

            if (!$isMisplaced) {
                continue;
            }

            $error = 'An @todo or @fixme in a docblock\'s summary or description must be moved to the start of the '
                . 'tags';
            if ($isMovable) {
                $moves[] = $i;
                $isFixing = $phpcsFile->addFixableError($error, $token, self::CODE_NOT_IN_TAGS) || $isFixing;
            } else {
                $phpcsFile->addError($error, $token, self::CODE_NOT_IN_TAGS);
            }
        }

        if (!$isFixing) {
            return;
        }

        foreach ($markers as $i => [$fixedLine]) {
            $lines[$i] = $fixedLine;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($opener, implode("\n", self::moveLines(array_values($lines), $moves)));
        for ($i = $opener + 1; $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check a docblock on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param string $text The docblock.
     */
    private static function processOneLineDocBlock(File $phpcsFile, int $opener, int $closer, string $text): void
    {
        preg_match('/^\/\*\*[ \t]*/', $text, $matches);
        $prefix = $matches[0] ?? '/**';
        $marker = self::readMarker(substr($text, strlen($prefix)));
        if ($marker === null) {
            return;
        }

        [$canonical, $hasNote] = $marker;
        if ("{$prefix}{$canonical}" !== $text && self::reportFormat($phpcsFile, $opener, $canonical)) {
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($opener, "{$prefix}{$canonical}");
            for ($i = $opener + 1; $i <= $closer; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            $phpcsFile->fixer->endChangeset();
        }

        if (!$hasNote) {
            self::reportMissingNote($phpcsFile, $opener);
        }
    }

    /**
     * Read a marker at the start of a comment's text.
     *
     * @param string $text The text, from where a marker would start.
     * @return array{string, bool}|null The text with the marker in its canonical form, and whether it has a note, or
     *     null if it doesn't start with a marker.
     */
    private static function readMarker(string $text): ?array
    {
        if (preg_match(self::MARKER, $text, $matches) !== 1) {
            return null;
        }

        // Only one of the three groups matched.
        $word = strtolower($matches[1] . ($matches[2] ?? '') . ($matches[3] ?? ''));
        $rest = substr($text, strlen($matches[0]));
        $note = trim(preg_replace('/\*\/\s*$/', '', $rest) ?? $rest);
        $isLineEnd = $rest === '' || $rest[0] === "\n" || $rest[0] === "\r";

        return ["@{$word}" . ($isLineEnd ? '' : ' ') . $rest, $note !== ''];
    }

    /**
     * Report a marker that isn't in its canonical form.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position to report at.
     * @param string $canonical The marker and its note, in canonical form.
     * @param bool $isFixable Whether it can be fixed.
     * @return bool True if it's to be fixed now.
     */
    private static function reportFormat(
        File $phpcsFile,
        int $stackPtr,
        string $canonical,
        bool $isFixable = true,
    ): bool {
        $error = 'A to-do or fix-me note must be written "%s"';
        $data = [trim(preg_replace('/\*\/\s*$/', '', $canonical) ?? $canonical)];

        if (!$isFixable) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_FORMAT, $data);

            return false;
        }

        return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_FORMAT, $data);
    }

    /**
     * Report a marker with no note after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position to report at.
     */
    private static function reportMissingNote(File $phpcsFile, int $stackPtr): void
    {
        $error = 'An @todo or @fixme must have a note after it, even if it\'s only an issue number';
        $phpcsFile->addError($error, $stackPtr, self::CODE_MISSING_NOTE);
    }

    /**
     * Find the first token of each line of a docblock's text, to report at.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @return array<int, int> The line number => the position of its first string or tag.
     */
    private static function findLineTokens(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $lineTokens = [];
        for ($i = $opener; $i <= $closer; $i++) {
            if (in_array($tokens[$i]['code'], [T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], true)) {
                $lineTokens[$tokens[$i]['line']] ??= $i;
            }
        }

        return $lineTokens;
    }

    /**
     * Check whether a marker line has a line of text after it, before the tags or the end of the docblock.
     *
     * @param list<string> $lines The docblock's lines.
     * @param int $index The marker line's index.
     * @param int $end The index of the first tag, or of the last line.
     * @param array<int, array{string, bool}> $markers The marker lines, by index.
     * @return bool True if it has.
     */
    private static function isBeforeText(array $lines, int $index, int $end, array $markers): bool
    {
        for ($i = $index + 1; $i < $end; $i++) {
            if (!isset($markers[$i]) && !self::isBlank($lines[$i])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a line ends the paragraph before it: a blank line, a tag, a marker, or the end of the docblock.
     *
     * @param list<string> $lines The docblock's lines.
     * @param int $index The line's index.
     * @param array<int, array{string, bool}> $markers The marker lines, by index.
     * @return bool True if it does.
     */
    private static function isLineBreak(array $lines, int $index, array $markers): bool
    {
        return $index === count($lines) - 1 || isset($markers[$index]) || self::isBlank($lines[$index])
            || self::isTag($lines[$index]);
    }

    /**
     * Move marker lines to the start of the tags, keeping their order.
     *
     * @param list<string> $lines The docblock's lines, with the markers already in canonical form.
     * @param list<int> $moves The indexes of the lines to move.
     * @return list<string> The new lines.
     */
    private static function moveLines(array $lines, array $moves): array
    {
        $moved = [];
        foreach (array_reverse($moves) as $index) {
            array_unshift($moved, $lines[$index]);
            array_splice($lines, $index, 1);
            $previousIsBlank = $index === 1 || self::isBlank($lines[$index - 1] ?? '');
            if ($previousIsBlank && $index < count($lines) - 1 && self::isBlank($lines[$index])) {
                array_splice($lines, $index, 1);
            } elseif ($index > 1 && $previousIsBlank && $index === count($lines) - 1) {
                array_splice($lines, $index - 1, 1);
            }
        }

        if ($moved === []) {
            return $lines;
        }

        $last = count($lines) - 1;
        $insertAt = $last;
        for ($i = 1; $i < $last; $i++) {
            if (self::isTag($lines[$i])) {
                $insertAt = $i;

                break;
            }
        }

        preg_match('/^([ \t]*)\*\//', $lines[$last], $matches);
        $blank = ($matches[1] ?? ' ') . '*';
        if ($insertAt > 1 && !self::isBlank($lines[$insertAt - 1])) {
            array_unshift($moved, $blank);
        }

        if ($insertAt < $last) {
            $moved[] = $blank;
        }

        array_splice($lines, $insertAt, 0, $moved);

        return $lines;
    }

    /**
     * Check whether a docblock line is blank: only a `*`.
     *
     * @param string $line The line.
     * @return bool True if it is.
     */
    private static function isBlank(string $line): bool
    {
        return preg_match('/^[ \t]*\*?[ \t]*$/', $line) === 1;
    }

    /**
     * Check whether a docblock line starts with a tag.
     *
     * @param string $line The line.
     * @return bool True if it does.
     */
    private static function isTag(string $line): bool
    {
        return preg_match('/^[ \t]*\*[ \t]*@[A-Za-z]/', $line) === 1;
    }
}
