<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PERCS31\Helpers\StringHelper;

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
        foreach ($content as $line) {
            $trimmed = trim($line);
            if ($block === null && ($trimmed === '<code>' || strtolower($trimmed) === '@code')) {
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
     * Move each `@example` tag followed by code to the end of the description, as `Example:` and its title, if it has
     * one, then a fenced block. The example runs to the next tag or the end of the docblock, and the indent its lines
     * share is removed.
     *
     * @param list<string> $content The docblock's lines of content.
     * @return list<string>|null The new lines, or null if there's no such tag, or no description to move it to.
     */
    private static function fenceExamples(array $content): ?array
    {
        $examples = [];
        $kept = [];
        $count = count($content);
        for ($i = 0; $i < $count; $i++) {
            $isExample = preg_match('/^@example(?:\s+(.*))?$/', $content[$i], $matches) === 1;
            $value = trim($matches[1] ?? '');
            // The example runs to the next tag or the end of the docblock, blank lines included.
            $following = [];
            for ($j = ($i + 1); $isExample && $j < $count && preg_match('/^@[A-Za-z]/', $content[$j]) !== 1; $j++) {
                $following[] = $content[$j];
            }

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
            $examples[] = [$title, '```' . self::findLanguage($code), ...$code, '```'];
            $i += $taken;
        }

        if ($examples === []) {
            return null;
        }

        $firstTag = count($kept);
        foreach ($kept as $index => $line) {
            if (preg_match('/^@[A-Za-z]/', $line) === 1) {
                $firstTag = $index;
                break;
            }
        }

        $textEnd = $firstTag;
        while ($textEnd > 0 && trim($kept[$textEnd - 1]) === '') {
            $textEnd--;
        }

        if ($textEnd === 0) {
            return null;
        }

        $inserted = [];
        foreach ($examples as $example) {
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
