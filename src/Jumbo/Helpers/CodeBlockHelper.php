<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

/**
 * Helper class for the code examples in a docblock, which go in fenced blocks tagged with their language.
 *
 * Used by Jumbo.Commenting.DocBlock. It works on a docblock's lines of content: each line's text after its `*`.
 */
class CodeBlockHelper
{
    /**
     * Find the fences that open a code block with no language.
     *
     * @param list<string> $content The docblock's lines of content.
     * @return list<int> The indexes of the lines.
     */
    public static function findUntaggedFences(array $content): array
    {
        $isOpen = false;
        $untagged = [];
        foreach ($content as $index => $line) {
            $trimmed = trim($line);
            if (!str_starts_with($trimmed, '```')) {
                continue;
            }

            if (!$isOpen && $trimmed === '```') {
                $untagged[] = $index;
            }

            $isOpen = !$isOpen;
        }

        return $untagged;
    }

    /**
     * Find the lines of the fenced blocks, with their fences. A fence with no closing one doesn't start a block.
     *
     * @param array<int, string> $content The docblock's lines of content, by index or line number.
     * @return array<int, true> The keys of the lines.
     */
    public static function findFencedLines(array $content): array
    {
        $fenced = [];
        $block = null;
        foreach ($content as $index => $line) {
            $isFence = str_starts_with(trim($line), '```');
            if ($block !== null || $isFence) {
                $block[$index] = true;
            }

            if ($isFence && $block !== null && count($block) > 1) {
                $fenced += $block;
                $block = null;
            }
        }

        return $fenced;
    }

    /**
     * Find the lines of the `{ ... }` blocks, such as WordPress's hash notation for an array's keys. A line that ends
     * with `{` opens a block, and one that starts with `}` closes it. A `{` with no closing line doesn't start a block.
     *
     * @param array<int, string> $content The docblock's lines of content, by index or line number.
     * @return array<int, bool> Each line's key, with true, or false for a line that only opens a block.
     */
    public static function findBraceLines(array $content): array
    {
        $lines = [];
        $openers = [];
        foreach ($content as $index => $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '}') && $openers !== []) {
                $opener = array_pop($openers);
                $lines += [$opener => false];
                $lines = array_fill($opener + 1, $index - $opener, true) + $lines;
            }

            if (str_ends_with($trimmed, '{')) {
                $openers[] = $index;
            }
        }

        return $lines;
    }

    /**
     * Find the first tag in a docblock's lines of content, apart from one in a fenced block.
     *
     * @param list<string> $content The docblock's lines of content.
     * @param string $pattern The pattern a tag's line matches.
     * @return ?int The index of the tag's line, or null if there's none.
     */
    public static function findFirstTag(array $content, string $pattern = '/^@[A-Za-z]/'): ?int
    {
        $fenced = self::findFencedLines($content);
        foreach ($content as $index => $line) {
            if (!isset($fenced[$index]) && preg_match($pattern, $line) === 1) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Make each code example a fenced block: one between `<code>` and `</code>` lines, or `@code` and `@endcode`
     * lines, in place, and one after an `@example` tag, moved from the tags to the end of the description, after
     * `Example:` and the tag's title.
     *
     * @param list<string> $content The docblock's lines of content.
     * @return list<string>|null The new lines, or null if there's nothing to change.
     */
    public static function fence(array $content): ?array
    {
        return self::fenceMarked($content) ?? self::fenceExamples($content);
    }

    /**
     * Make each block between `<code>` and `</code>` lines, or `@code` and `@endcode` lines, a fenced block.
     *
     * @param list<string> $content The docblock's lines of content.
     * @return list<string>|null The new lines, or null if there's no such block.
     */
    private static function fenceMarked(array $content): ?array
    {
        $new = [];
        $block = null;
        $end = '';
        $indent = '';
        $isChanged = false;
        $fenced = self::findFencedLines($content);
        foreach ($content as $index => $line) {
            $trimmed = trim($line);
            if (
                $block === null && !isset($fenced[$index])
                && ($trimmed === '<code>' || strtolower($trimmed) === '@code')
            ) {
                $block = [];
                $end = $trimmed === '<code>' ? '</code>' : '@endcode';
                $indent = substr($line, 0, strlen($line) - strlen(ltrim($line)));
                continue;
            }

            if ($block !== null && strtolower($trimmed) === $end) {
                $new = [...$new, "{$indent}```" . self::findLanguage($block), ...$block, "{$indent}```"];
                $block = null;
                $isChanged = true;
                continue;
            }

            if ($block !== null) {
                $block[] = $line;
            } else {
                $new[] = $line;
            }
        }

        return $isChanged && $block === null ? $new : null;
    }

    /**
     * Make each `@example` tag followed by code `Example:` and its title, if it has one, then a fenced block, without
     * the indent its lines share. One in the description, or first in the tags, stays where it is, and one after
     * another tag moves to the end of the description.
     *
     * @param list<string> $content The docblock's lines of content.
     * @return list<string>|null The new lines, or null if there's no such tag, or no description to move it to.
     */
    private static function fenceExamples(array $content): ?array
    {
        // The tags start at the first tag that isn't an @example, which may be in the description.
        $firstTag = self::findFirstTag($content, '/^@(?!example\b)[A-Za-z]/') ?? PHP_INT_MAX;
        $fenced = self::findFencedLines($content);
        $moved = [];
        $kept = [];
        $isChanged = false;
        $count = count($content);
        for ($i = 0; $i < $count; $i++) {
            $isExample = !isset($fenced[$i]) && preg_match('/^@example(?:\s+(.*))?$/', $content[$i], $matches) === 1;
            $value = trim($matches[1] ?? '');
            $following = $isExample ? self::readExampleCode($content, $i + 1) : [];
            $taken = count($following);
            while ($following !== [] && trim(end($following)) === '') {
                array_pop($following);
            }

            $isValueCode = $value !== '' && self::isCode($value) && !self::isTarget($value);
            $isCodeAfter = $following !== [] && self::isCode($following[0]);
            if (!$isExample || (!$isValueCode && !$isCodeAfter)) {
                $kept[] = $content[$i];
                continue;
            }

            $code = self::removeIndent($isValueCode ? [$value, ...$following] : $following);
            $title = $isValueCode || $value === '' ? 'Example:' : "Example: {$value}";
            $example = [$title, '```' . self::findLanguage($code), ...$code, '```'];
            $isChanged = true;
            $i += $taken;

            // One in the description, or first in the tags, stays where it is, with the blank lines after it. One after
            // another tag moves to the end of the description.
            if ($i - $taken < $firstTag) {
                $kept = [...$kept, ...$example, ...array_fill(0, $taken - count($following), '')];
            } else {
                $moved[] = $example;
            }
        }

        return $isChanged ? self::insertExamples($kept, $moved) : null;
    }

    /**
     * Read the code after an `@example` tag: indented lines, with the blank lines between them, or else the lines up to
     * the first blank line. Either stops at a tag.
     *
     * @param list<string> $content The docblock's lines of content.
     * @param int $start The index of the line after the tag.
     * @return list<string> The lines.
     */
    private static function readExampleCode(array $content, int $start): array
    {
        $isIndented = preg_match('/^[ \t]+\S/', $content[$start] ?? '') === 1;
        $lines = [];
        $count = count($content);
        for ($j = $start; $j < $count; $j++) {
            $line = $content[$j];
            $isBlank = trim($line) === '';
            $isEnd = preg_match('/^@[A-Za-z]/', $line) === 1
                || ($isIndented ? !$isBlank && preg_match('/^[ \t]/', $line) !== 1 : $isBlank);
            if ($isEnd) {
                break;
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * Insert the examples moved out of the tags at the end of the description.
     *
     * @param list<string> $kept The docblock's lines of content, without the moved examples.
     * @param list<list<string>> $moved The moved examples, each its title and fenced code.
     * @return list<string>|null The new lines, or null if there's no description to move an example to.
     */
    private static function insertExamples(array $kept, array $moved): ?array
    {
        if ($moved === []) {
            return $kept;
        }

        $firstTag = self::findFirstTag($kept) ?? count($kept);
        $textEnd = $firstTag;
        while ($textEnd > 0 && trim($kept[$textEnd - 1]) === '') {
            $textEnd--;
        }

        if ($textEnd === 0) {
            return null;
        }

        $inserted = [];
        foreach ($moved as $example) {
            $inserted = [...$inserted, '', ...$example];
        }

        $tags = array_slice($kept, $firstTag);
        while ($tags !== [] && trim(end($tags)) === '') {
            array_pop($tags);
        }

        return [...array_slice($kept, 0, $textEnd), ...$inserted, ...($tags === [] ? [] : ['', ...$tags])];
    }

    /**
     * Remove the indent that all of a code example's lines share.
     *
     * @param list<string> $code The example's lines.
     * @return list<string> The lines, without the shared indent. Blank lines stay blank.
     */
    private static function removeIndent(array $code): array
    {
        $indent = null;
        foreach ($code as $line) {
            if (trim($line) !== '') {
                $indent = min($indent ?? PHP_INT_MAX, strlen($line) - strlen(ltrim($line)));
            }
        }

        return array_map(
            static fn(string $line): string => trim($line) === '' ? '' : substr($line, (int) $indent),
            $code,
        );
    }

    /**
     * Check whether text looks like code.
     *
     * @param string $text The text.
     * @return bool True if it does.
     */
    private static function isCode(string $text): bool
    {
        return preg_match('/[;($=]|->/', $text) === 1;
    }

    /**
     * Check whether an `@example` tag's value is a file or URL, which it points to.
     *
     * @param string $value The value.
     * @return bool True if it is.
     */
    private static function isTarget(string $value): bool
    {
        return preg_match('~^(?:https?://\S+|[\w./-]+\.\w+)(?:\s|$)~', $value) === 1;
    }

    /**
     * Find a code example's language: JSON, XML or HTML where it's certain, and PHP otherwise.
     *
     * @param list<string> $code The example's lines.
     * @return string The language, in lower case.
     */
    private static function findLanguage(array $code): string
    {
        return strtolower(StringHelper::findLanguage(implode("\n", $code)) ?? 'php');
    }
}
