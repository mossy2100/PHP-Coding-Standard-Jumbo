<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

/**
 * Helper class to wrap and refill the text of a docblock over several lines, given its lines of content: each line's
 * text after its `*` and one space.
 *
 * - **Wrap:** a line of a tag's description too long for the line length is broken at its last space that leaves the
 *   line short enough, and the rest goes on the next line, not indented further. The tag, its type and name, and the
 *   description's first word stay on the tag's line. Summary and description text is never wrapped.
 * - **Refill:** where a line ends in a lower-case letter or `,`, and the next is `*`, one space and a letter, in either
 *   case, as many words move up as fit, and a line left empty is removed. This applies to the summary, the description
 *   and a tag's description. A line ending in `-` isn't joined, as it may split a hyphenated word.
 *
 * Words are split at spaces, and a backtick span such as `` `a b` `` is one word. A dash with a space on each side
 * stays with the words around it, and no line is made to start with a word that would begin a list item, a heading, a
 * quote or a tag there, such as `1.` or `@var`. Lines in a fenced code block or a `{ ... }` block, lines starting with
 * a space, and tags whose layout isn't known, such as `@method` or `@phpstan-type`, are left as they are.
 */
class DocBlockReflowHelper
{
    /**
     * The tags whose type and variable come before the description, by main name: without their `phpstan-` or
     * `psalm-` prefix. The variable is optional.
     */
    private const array TYPE_AND_NAME_TAGS = ['param', 'var', 'property', 'property-read', 'property-write'];

    /**
     * The tags whose type comes before the description, by main name.
     */
    private const array TYPE_TAGS = ['return', 'throws'];

    /**
     * The tags whose first word, a target or URL, comes before the description.
     */
    private const array TARGET_TAGS = ['see', 'link', 'uses', 'used-by'];

    /**
     * The tags whose version, when it starts with a digit, comes before the description.
     */
    private const array VERSION_TAGS = ['since', 'deprecated', 'version'];

    /**
     * The tags holding only a description.
     */
    private const array DESCRIPTION_TAGS = ['todo', 'fixme', 'internal'];

    /**
     * A pattern for a word that can't start a line, as it would begin a Markdown block, such as a list item, or a tag.
     */
    private const string BLOCK_START = '/\G *(?:(?:[-+*]|#{1,6}|\d{1,9}[.)])(?= |$)|[>@])/';

    /**
     * Find the lines to wrap and refill, and the content after wrapping and refilling.
     *
     * @param list<string> $content The lines of content.
     * @param int $width The longest a line of content may be, after the `* `.
     * @return array{wrap: list<int>, refill: list<int>, content: list<string>} The indexes of the lines too long, to
     * wrap, and of the lines that more words fit on, to refill, and the new lines of content.
     */
    public static function reflow(array $content, int $width): array
    {
        $kinds = self::classify($content);
        $wrap = [];
        $refill = [];
        foreach (array_keys($content) as $index) {
            if (self::findWrap($content, $kinds, $index, $width) !== null) {
                $wrap[] = $index;
            }

            if (self::canMoveUp($content, $kinds, $index, $width)) {
                $refill[] = $index;
            }
        }

        if ($wrap === [] && $refill === []) {
            return ['wrap' => [], 'refill' => [], 'content' => $content];
        }

        for ($index = 0; $index < count($content); $index++) {
            $break = self::findWrap($content, $kinds, $index, $width);
            if ($break !== null) {
                $rest = ltrim(substr($content[$index], $break + 1));
                $content[$index] = rtrim(substr($content[$index], 0, $break));
                array_splice($content, $index + 1, 0, [$rest]);
                array_splice($kinds, $index + 1, 0, [['start' => 0] + $kinds[$index]]);
            }

            while (self::canMoveUp($content, $kinds, $index, $width)) {
                $word = self::firstWord($content[$index + 1]);
                $content[$index] .= " {$word}";
                $content[$index + 1] = ltrim(substr($content[$index + 1], strlen($word)));
                if ($content[$index + 1] === '') {
                    array_splice($content, $index + 1, 1);
                    array_splice($kinds, $index + 1, 1);
                }
            }
        }

        return ['wrap' => $wrap, 'refill' => $refill, 'content' => array_values($content)];
    }

    /**
     * Sort the lines of content into items: a paragraph of text, or a tag with the lines after it. A line left as it is
     * is in no item.
     *
     * @param list<string> $content The lines of content.
     * @return array<int, array{item: ?int, isTag: bool, start: int}> For each line, its item's first line, or null if
     * it's left as it is, whether that item is a tag, and the offset of the space a wrap must break after, on a tag's
     * line.
     */
    private static function classify(array $content): array
    {
        $kinds = [];
        $item = null;
        $isTag = false;
        $isInFence = false;
        $braceLines = CodeBlockHelper::findBraceLines($content);
        foreach ($content as $index => $line) {
            $wasInFence = $isInFence;
            if (str_starts_with($line, '```')) {
                $isInFence = !$isInFence;
            }

            $start = 0;
            if (
                $wasInFence || $isInFence || isset($braceLines[$index]) || $line === ''
                || preg_match('/^\s/', $line) === 1
            ) {
                // A line left as it is ends the item; the line after it starts a new one.
                $item = null;
                $isTag = false;
                $kinds[$index] = ['item' => null, 'isTag' => false, 'start' => 0];
                continue;
            }

            if (str_starts_with($line, '@')) {
                // A tag whose layout isn't known, or with no description, is left as it is, with the lines after it.
                $found = self::findDescriptionStart($line);
                $item = $found === null ? -1 : $index;
                $isTag = true;
                $start = $found ?? 0;
            } elseif ($item === null) {
                $item = $index;
            }

            $kinds[$index] = ['item' => $item === -1 ? null : $item, 'isTag' => $isTag, 'start' => $start];
        }

        return $kinds;
    }

    /**
     * Find where a tag's description starts.
     *
     * @param string $line The tag's line.
     * @return ?int The offset of the space before the description's first word, 0 if there's no space to keep, or null
     * if the tag's layout isn't known or it has no description.
     */
    private static function findDescriptionStart(string $line): ?int
    {
        if (preg_match('/^@(?:phpstan-|psalm-)?([a-z-]+)(?=\s|$)/', $line, $match) !== 1) {
            return null;
        }

        $name = $match[1];
        $isPrefixed = strlen($match[0]) !== strlen($name) + 1;
        $parts = [];
        if (in_array($name, self::TYPE_AND_NAME_TAGS, true)) {
            $parts = ['type', 'name'];
        } elseif (in_array($name, self::TYPE_TAGS, true) && ($name === 'return' || !$isPrefixed)) {
            $parts = ['type'];
        } elseif (!$isPrefixed && in_array($name, self::TARGET_TAGS, true)) {
            $parts = ['word'];
        } elseif (!$isPrefixed && in_array($name, self::VERSION_TAGS, true)) {
            $parts = ['version'];
        } elseif ($isPrefixed || !in_array($name, self::DESCRIPTION_TAGS, true)) {
            return null;
        }

        $offset = strlen($match[0]);
        foreach ($parts as $part) {
            $rest = substr($line, $offset);
            $gap = strlen($rest) - strlen(ltrim($rest));
            $value = ltrim($rest);
            $length = match ($part) {
                'type' => self::typeLength($value),
                'name' => preg_match('/^&?(?:\.\.\.)?\$\w+/', $value, $found) === 1 ? strlen($found[0]) : 0,
                'version' => preg_match('/^\d\S*/', $value, $found) === 1 ? strlen($found[0]) : 0,
                default => strcspn($value, " \t"),
            };
            if ($part === 'type' && $length === 0) {
                return null;
            }

            $offset += $length === 0 ? 0 : $gap + $length;
        }

        return $offset < strlen($line) ? $offset : null;
    }

    /**
     * Get the length of the type a tag's value starts with, reading brackets so a type such as `array<string, int>`
     * stays whole.
     *
     * @param string $value The value.
     * @return int The length.
     */
    private static function typeLength(string $value): int
    {
        $depth = 0;
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $depth += match ($value[$i]) {
                '<', '{', '(', '[' => 1,
                '>', '}', ')', ']' => -1,
                default => 0,
            };
            // A space after `|`, `&` or a callable's `:` is inside the type.
            $before = substr(rtrim(substr($value, 0, $i)), -1);
            if ($depth <= 0 && ctype_space($value[$i]) && !in_array($before, ['|', '&', ':'], true)) {
                return $i;
            }
        }

        return $length;
    }

    /**
     * Find where to break a line of a tag's description too long for the line length.
     *
     * @param array<int, string> $content The lines of content.
     * @param array<int, array{item: ?int, isTag: bool, start: int}> $kinds The lines' items.
     * @param int $index The line's index.
     * @param int $width The longest a line of content may be.
     * @return ?int The offset of the space to break at, or null if it isn't broken.
     */
    private static function findWrap(array $content, array $kinds, int $index, int $width): ?int
    {
        $line = $content[$index];
        if ($kinds[$index]['item'] === null || !$kinds[$index]['isTag'] || mb_strlen($line) <= $width) {
            return null;
        }

        $break = null;
        foreach (self::findSpaces($line) as $space) {
            if ($space > $kinds[$index]['start'] && mb_strlen(substr($line, 0, $space)) <= $width) {
                $break = $space;
            }
        }

        return $break;
    }

    /**
     * Check whether the first word of the next line can move up onto a line: the break between them is joinable, they
     * are in the same item, and the word fits.
     *
     * @param array<int, string> $content The lines of content.
     * @param array<int, array{item: ?int, isTag: bool, start: int}> $kinds The lines' items.
     * @param int $index The line's index.
     * @param int $width The longest a line of content may be.
     * @return bool True if it can.
     */
    private static function canMoveUp(array $content, array $kinds, int $index, int $width): bool
    {
        $item = $kinds[$index]['item'];
        if ($item === null || !isset($content[$index + 1]) || $kinds[$index + 1]['item'] !== $item) {
            return false;
        }

        $line = $content[$index];
        $next = $content[$index + 1];
        if (preg_match('/[\p{Ll},]$/u', $line) !== 1 || preg_match('/^\p{L}/u', $next) !== 1) {
            return false;
        }

        return mb_strlen($line) + 1 + mb_strlen(self::firstWord($next)) <= $width;
    }

    /**
     * Get a line's first word, up to the first space it may be broken at.
     *
     * @param string $line The line.
     * @return string The word, with any after it that can't start a line.
     */
    private static function firstWord(string $line): string
    {
        $spaces = self::findSpaces($line);

        return $spaces === [] ? $line : substr($line, 0, $spaces[0]);
    }

    /**
     * Find the spaces a line may be broken at: those outside a backtick span, not beside a dash used as punctuation,
     * and not before a word that can't start a line.
     *
     * @param string $line The line.
     * @return list<int> The spaces' offsets.
     */
    private static function findSpaces(string $line): array
    {
        $spaces = [];
        $isInCode = false;
        $length = strlen($line);
        for ($i = 0; $i < $length; $i++) {
            if ($line[$i] === '`') {
                $isInCode = !$isInCode && str_contains(substr($line, $i + 1), '`');
                continue;
            }

            $isAfterDash = $i > 0 && $line[$i - 1] === '-' && ($i === 1 || $line[$i - 2] === ' ');
            if (
                $line[$i] === ' ' && !$isInCode && $i > 0 && $line[$i - 1] !== ' ' && !$isAfterDash
                && preg_match(self::BLOCK_START, $line, $match, 0, $i) !== 1
            ) {
                $spaces[] = $i;
            }
        }

        return $spaces;
    }
}
