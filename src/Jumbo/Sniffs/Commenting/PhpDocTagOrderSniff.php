<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use Jumbo\Helpers\DocBlockHelper;
use PHP_CodeSniffer\Exceptions\RuntimeException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks the order of the tags in a function's docblock: the `@template`, `@param`, `@return` and `@throws` groups.
 *
 * PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule, in a sniff of its own, as coding standards
 * disagree on the order of tags, and a project may want another. Together, the four groups make up the function's block
 * of tags, in this order, with no other tag between them:
 *
 * 1. The `@template` tags, with their variants and their `phpstan-` and `psalm-` forms.
 * 2. The tags about a parameter: `@param`, `@param-out`, `@param-closure-this`, `@param-immediately-invoked-callable`
 *    and `@param-later-invoked-callable`, with their `phpstan-` and `psalm-` forms. Each parameter's tags are together,
 *    in the order of the parameters, with its `@param` first, if it has one. Any tag that names no parameter goes last.
 * 3. The `@return` tag, and its `@phpstan-return` or `@psalm-return`.
 * 4. The `@throws` tags.
 *
 * Every other tag may come before or after the block. No blank line comes inside a group, and one comes before the
 * block and after it, unless it ends the docblock. A function includes a closure and an arrow function. In any
 * docblock, every line among the tags is blank, starts with a tag, or continues the tag above it.
 *
 * A fix rebuilds the tags, moving each with the lines that continue it. Tags with a stray line among them aren't moved,
 * as where the line belongs isn't clear, and nor are tags with one that names a parameter the function doesn't have, as
 * where it belongs depends on the name it should have. Jumbo.Commenting.PhpDocTags reports that name.
 *
 * @phpstan-type Entry array{start: int, end: int, name: string, group: ?string, variable: ?string, blankBefore: bool}
 */
class PhpDocTagOrderSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_TEMPLATE_NOT_FIRST = 'TemplateNotFirst';
    public const string CODE_PARAM_ORDER = 'ParamOrder';
    public const string CODE_PARAM_TAG_ORDER = 'ParamTagOrder';
    public const string CODE_PARAMS_NOT_TOGETHER = 'ParamsNotTogether';
    public const string CODE_RETURN_NOT_AFTER_PARAMS = 'ReturnNotAfterParams';
    public const string CODE_RETURN_NOT_TOGETHER = 'ReturnNotTogether';
    public const string CODE_THROWS_NOT_AFTER_RETURN = 'ThrowsNotAfterReturn';
    public const string CODE_THROWS_NOT_TOGETHER = 'ThrowsNotTogether';
    public const string CODE_BLOCK_NOT_TOGETHER = 'BlockNotTogether';
    public const string CODE_BLANK_LINE_IN_GROUP = 'BlankLineInGroup';
    public const string CODE_BLANK_LINE_AROUND_BLOCK = 'BlankLineAroundBlock';
    public const string CODE_STRAY_TEXT = 'StrayText';

    /**
     * The groups of the function's block of tags, in order.
     */
    private const array GROUPS = ['template', 'param', 'return', 'throws'];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG];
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
        $closer = $tokens[$stackPtr]['comment_closer'] ?? null;
        if (
            !is_int($closer) || $tokens[$closer]['line'] === $tokens[$stackPtr]['line']
            || DocBlockHelper::isHeading($phpcsFile, $stackPtr)
        ) {
            return;
        }

        $text = '';
        for ($i = $stackPtr; $i <= $closer; $i++) {
            $text .= $tokens[$i]['orig_content'] ?? $tokens[$i]['content'];
        }

        $lines = explode("\n", $text);
        $braceLines = DocBlockHelper::findBraceLines($phpcsFile, $stackPtr);
        $firstLine = $tokens[$stackPtr]['line'];
        [$entries, $strays] = self::readEntries($lines, $braceLines, $firstLine);
        if ($entries === []) {
            return;
        }

        $lineTokens = self::findLineTokens($phpcsFile, $stackPtr, $closer);
        foreach ($strays as $index) {
            $error = 'Each line among the tags must be blank, start with a tag, or continue the tag above it';
            $phpcsFile->addError($error, $lineTokens[$firstLine + $index] ?? $stackPtr, self::CODE_STRAY_TEXT);
        }

        $parameters = self::findParameters($phpcsFile, $stackPtr);
        if ($parameters === null) {
            return;
        }

        $report = static function (
            int $index,
            string $error,
            string $code,
            bool $isFixable,
        ) use (
            $phpcsFile,
            $lineTokens,
            $firstLine,
            $stackPtr,
        ): bool {
            $pointer = $lineTokens[$firstLine + $index] ?? $stackPtr;
            if ($isFixable) {
                return $phpcsFile->addFixableError($error, $pointer, $code);
            }

            $phpcsFile->addError($error, $pointer, $code);

            return false;
        };
        $hasUnknown = array_filter($entries, static fn(array $entry): bool => self::isUnknown($entry, $parameters));
        $isFixable = $strays === [] && $hasUnknown === [];
        $isOrderFixing = self::checkOrder($entries, $parameters, $report, $isFixable);
        $isOrdered = !self::hasOrderProblem($entries, $parameters);
        $newLines = $isOrderFixing ? self::rebuild($lines, $entries, $parameters) : null;
        if ($isOrdered) {
            $newLines = self::checkBlankLines($lines, $entries, $report, $isFixable);
        }

        if ($newLines === null || $newLines === $lines) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stackPtr, implode("\n", $newLines));
        for ($i = $stackPtr + 1; $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Read a docblock's tags into entries: each tag with the lines that continue it.
     *
     * @param list<string> $lines The docblock's lines.
     * @param array<int, true> $braceLines The line numbers in a `{ ... }` block.
     * @param int $firstLine The line number of the docblock's first line.
     * @return array{list<Entry>, list<int>} The entries, and the indexes of the stray lines.
     */
    private static function readEntries(array $lines, array $braceLines, int $firstLine): array
    {
        $entries = [];
        $strays = [];
        $current = null;
        $last = count($lines) - 1;
        $previous = 'blank';
        $isInFence = false;
        for ($i = 1; $i < $last; $i++) {
            $rest = preg_replace('/^[ \t]*\*?[ \t]?/', '', $lines[$i]) ?? '';
            $wasInFence = $isInFence;
            if (str_starts_with(ltrim($rest), '```')) {
                $isInFence = !$isInFence;
            }

            // A blank line in a fenced code block is part of it.
            $kind = match (true) {
                $wasInFence => 'text',
                trim($rest) === '' => 'blank',
                !$isInFence && preg_match('/^[ \t]*@([A-Za-z][\w-]*)/', $rest, $matches) === 1 => 'tag',
                default => 'text',
            };
            $isInBraces = isset($braceLines[$firstLine + $i]);
            if ($kind === 'tag' && !$isInBraces) {
                if ($current !== null) {
                    $entries[] = $current;
                }

                $name = strtolower($matches[1] ?? '');
                $current = [
                    'start' => $i,
                    'end' => $i,
                    'name' => $name,
                    'group' => self::findGroup($name),
                    'variable' => null,
                    'blankBefore' => $previous === 'blank',
                ];
            } elseif ($current !== null && $previous === 'blank' && $kind === 'text' && !$isInBraces) {
                $strays[] = $i;
            } elseif ($current !== null && ($kind === 'text' || $isInBraces)) {
                $current['end'] = $i;
            }

            $previous = $kind;
        }

        if ($current !== null) {
            $entries[] = $current;
        }

        foreach ($entries as $index => $entry) {
            if ($entry['group'] === 'param') {
                $entries[$index]['variable'] = self::findVariable($lines, $entry);
            }
        }

        return [$entries, $strays];
    }

    /**
     * Find the parameter a tag about a parameter names, reading its value over all its lines.
     *
     * @param list<string> $lines The docblock's lines.
     * @param Entry $entry The tag.
     * @return ?string The parameter's name, with its `$`, or null if the tag names none.
     */
    private static function findVariable(array $lines, array $entry): ?string
    {
        $parts = [];
        for ($i = $entry['start']; $i <= $entry['end']; $i++) {
            $parts[] = trim(preg_replace('/^[ \t]*\*?[ \t]?/', '', $lines[$i]) ?? '');
        }

        $value = preg_replace('/^@[A-Za-z][\w-]*/', '', implode(' ', $parts)) ?? '';

        return DocBlockHelper::findParameterName($entry['name'], trim($value));
    }

    /**
     * Check whether a tag about a parameter names one the function doesn't have.
     *
     * @param Entry $entry The tag.
     * @param list<string> $parameters The function's parameters.
     * @return bool True if it does.
     */
    private static function isUnknown(array $entry, array $parameters): bool
    {
        return $entry['group'] === 'param' && $entry['variable'] !== null
            && !in_array($entry['variable'], $parameters, true);
    }

    /**
     * Find which group of the function's block a tag belongs to.
     *
     * @param string $name The tag's name, in lower case.
     * @return ?string `template`, `param`, `return` or `throws`, or null for another tag.
     */
    private static function findGroup(string $name): ?string
    {
        $name = preg_replace('/^(?:phpstan|psalm)-/', '', $name) ?? $name;

        return match (true) {
            preg_match('/^template(?:-covariant|-contravariant)?$/', $name) === 1 => 'template',
            in_array($name, DocBlockHelper::PARAM_TAGS, true) => 'param',
            $name === 'return' => 'return',
            $name === 'throws' => 'throws',
            default => null,
        };
    }

    /**
     * Find the parameters of the function, closure or arrow function a docblock is for.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return list<string>|null The parameters' names, with their `$`, or null if the docblock isn't for a function.
     */
    private static function findParameters(File $phpcsFile, int $opener): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $function = DocBlockHelper::findFunction($phpcsFile, $opener);
        if ($function === null) {
            $next = $phpcsFile->findNext([T_WHITESPACE, T_STATIC], $tokens[$opener]['comment_closer'] + 1, null, true);
            $isClosure = $next !== false && in_array($tokens[$next]['code'], [T_CLOSURE, T_FN], true);
            $function = $isClosure ? $next : null;
        }

        if ($function === null) {
            return null;
        }

        try {
            return array_column($phpcsFile->getMethodParameters($function), 'name');
        } catch (RuntimeException) {
            return null;
        }
    }

    /**
     * Report the tags of the function's block that are out of order or apart.
     *
     * @param list<Entry> $entries The tags.
     * @param list<string> $parameters The function's parameters.
     * @param callable(int, string, string, bool): bool $report Reports a problem at a line, and says whether to fix it.
     * @param bool $isFixable Whether the tags can be moved.
     * @return bool True if any report is to be fixed now.
     */
    private static function checkOrder(array $entries, array $parameters, callable $report, bool $isFixable): bool
    {
        $isFixing = false;
        $seenGroups = [];
        $lastGroup = null;
        $isBlockClosed = false;
        foreach ($entries as $index => $entry) {
            $group = $entry['group'];
            if ($group === null) {
                $isBlockClosed = $isBlockClosed || $lastGroup !== null;
                continue;
            }

            $rank = (int) array_search($group, self::GROUPS, true);
            $later = array_filter(
                array_keys($seenGroups),
                static fn(string $seen): bool => array_search($seen, self::GROUPS, true) > $rank,
            );
            [$code, $error] = match (true) {
                $later !== [] && $group === 'template' => [
                    self::CODE_TEMPLATE_NOT_FIRST,
                    'The @template tags must be together, at the start of the function\'s block of tags',
                ],
                $later !== [] && $group === 'param' => [
                    self::CODE_RETURN_NOT_AFTER_PARAMS,
                    'The @return and @throws tags must come after the @param tags',
                ],
                $later !== [] && $group === 'return' => [
                    self::CODE_THROWS_NOT_AFTER_RETURN,
                    'The @throws tags must come after the @return tag',
                ],
                isset($seenGroups[$group]) && $lastGroup !== $group => self::notTogether($group),
                $isBlockClosed => [
                    self::CODE_BLOCK_NOT_TOGETHER,
                    'No other tag may come inside the function\'s block of @template, @param, @return and @throws tags',
                ],
                default => [null, ''],
            };
            if ($code !== null) {
                $isFixing = $report($entry['start'], $error, $code, $isFixable) || $isFixing;
            }

            $seenGroups[$group] = true;
            $lastGroup = $group;
        }

        return self::checkParamOrder($entries, $parameters, $report, $isFixable) || $isFixing;
    }

    /**
     * Report the tags about a parameter that are out of the order of the parameters, and a `@param` after another tag
     * about its parameter, each once.
     *
     * @param list<Entry> $entries The tags.
     * @param list<string> $parameters The function's parameters.
     * @param callable(int, string, string, bool): bool $report Reports a problem at a line, and says whether to fix it.
     * @param bool $isFixable Whether the tags can be moved.
     * @return bool True if any report is to be fixed now.
     */
    private static function checkParamOrder(array $entries, array $parameters, callable $report, bool $isFixable): bool
    {
        $isFixing = false;
        $order = array_flip($parameters);
        $highest = -1;
        $hasOtherTag = [];
        $isOrderReported = false;
        $isTagOrderReported = false;
        foreach ($entries as $entry) {
            if ($entry['group'] !== 'param' || self::isUnknown($entry, $parameters)) {
                continue;
            }

            $variable = $entry['variable'];
            $position = $variable === null ? PHP_INT_MAX : ($order[$variable] ?? PHP_INT_MAX);
            if (!$isOrderReported && $position < $highest) {
                $error = 'The tags for each parameter must be together, in the order of the parameters, with any tag '
                    . 'that names no parameter last';
                $isFixing = $report($entry['start'], $error, self::CODE_PARAM_ORDER, $isFixable) || $isFixing;
                $isOrderReported = true;
            }

            if ($variable !== null && $entry['name'] === 'param' && isset($hasOtherTag[$variable])) {
                if (!$isTagOrderReported) {
                    $error = 'A parameter\'s @param tag must come before its other tags';
                    $isFixing = $report($entry['start'], $error, self::CODE_PARAM_TAG_ORDER, $isFixable) || $isFixing;
                    $isTagOrderReported = true;
                }
            } elseif ($variable !== null && $entry['name'] !== 'param') {
                $hasOtherTag[$variable] = true;
            }

            $highest = max($highest, $position);
        }

        return $isFixing;
    }

    /**
     * Get the code and message for a group whose tags aren't together.
     *
     * @param string $group The group.
     * @return array{string, string} The code and the message.
     */
    private static function notTogether(string $group): array
    {
        return match ($group) {
            'template' => [
                self::CODE_TEMPLATE_NOT_FIRST,
                'The @template tags must be together, at the start of the function\'s block of tags',
            ],
            'param' => [
                self::CODE_PARAMS_NOT_TOGETHER,
                'The @param tags must be together, with no other tag between them',
            ],
            'return' => [
                self::CODE_RETURN_NOT_TOGETHER,
                'The @return tag and its static analysis tags must be together',
            ],
            default => [
                self::CODE_THROWS_NOT_TOGETHER,
                'The @throws tags must be together, with no other tag between them',
            ],
        };
    }

    /**
     * Check whether the function's block of tags has any problem with its order.
     *
     * @param list<Entry> $entries The tags.
     * @param list<string> $parameters The function's parameters.
     * @return bool True if it has.
     */
    private static function hasOrderProblem(array $entries, array $parameters): bool
    {
        $block = array_values(array_filter(
            $entries,
            static fn(array $entry): bool => $entry['group'] !== null && !self::isUnknown($entry, $parameters),
        ));

        return $block !== self::sortBlock($block, $parameters) || !self::isBlockTogether($entries);
    }

    /**
     * Check whether the function's block of tags has no other tag inside it.
     *
     * @param list<Entry> $entries The tags.
     * @return bool True if it hasn't.
     */
    private static function isBlockTogether(array $entries): bool
    {
        $indexes = array_keys(array_filter($entries, static fn(array $entry): bool => $entry['group'] !== null));

        return $indexes === [] || max($indexes) - min($indexes) === count($indexes) - 1;
    }

    /**
     * Sort the function's block of tags into its order.
     *
     * @param list<Entry> $block The tags in the block.
     * @param list<string> $parameters The function's parameters.
     * @return list<Entry> The tags, sorted.
     */
    private static function sortBlock(array $block, array $parameters): array
    {
        $byGroup = array_fill_keys(self::GROUPS, []);
        foreach ($block as $entry) {
            $byGroup[(string) $entry['group']][] = $entry;
        }

        $returns = $byGroup['return'];
        usort(
            $returns,
            static fn(array $a, array $b): int
                => ($a['name'] === 'return' ? 0 : 1) <=> ($b['name'] === 'return' ? 0 : 1),
        );

        return [
            ...$byGroup['template'],
            ...self::sortParams($byGroup['param'], $parameters),
            ...$returns,
            ...$byGroup['throws'],
        ];
    }

    /**
     * Sort the `@param` group: each parameter's tags in the order of the parameters, with its `@param` first and the
     * others in their order, then the tags that name no parameter. A tag that names a parameter the function doesn't
     * have is left out.
     *
     * @param list<Entry> $params The tags in the group.
     * @param list<string> $parameters The function's parameters.
     * @return list<Entry> The tags, sorted.
     */
    private static function sortParams(array $params, array $parameters): array
    {
        $byParameter = array_fill_keys($parameters, []);
        $noParameter = [];
        foreach ($params as $entry) {
            $variable = $entry['variable'];
            if ($variable === null) {
                $noParameter[] = $entry;
            } elseif (isset($byParameter[$variable])) {
                $byParameter[$variable][] = $entry;
            }
        }

        $sorted = [];
        foreach ($byParameter as $tags) {
            usort(
                $tags,
                static fn(array $a, array $b): int
                    => ($a['name'] === 'param' ? 0 : 1) <=> ($b['name'] === 'param' ? 0 : 1),
            );
            $sorted = [...$sorted, ...$tags];
        }

        return [...$sorted, ...$noParameter];
    }

    /**
     * Rebuild a docblock's tags with the function's block in order: the other tags before its first tag stay before it,
     * and the rest go after it, each keeping its lines.
     *
     * @param list<string> $lines The docblock's lines.
     * @param list<Entry> $entries The tags.
     * @param list<string> $parameters The function's parameters.
     * @return list<string> The new lines.
     */
    private static function rebuild(array $lines, array $entries, array $parameters): array
    {
        $blank = self::blankLine($lines);
        $firstBlock = (int) array_key_first(
            array_filter($entries, static fn(array $entry): bool => $entry['group'] !== null),
        );
        $block = array_values(array_filter($entries, static fn(array $entry): bool => $entry['group'] !== null));
        $after = array_values(array_filter(
            $entries,
            static fn(array $entry, int $index): bool => $entry['group'] === null && $index > $firstBlock,
            ARRAY_FILTER_USE_BOTH,
        ));
        $new = array_slice($lines, 0, $entries[$firstBlock]['start']);
        if ($firstBlock > 0 && trim(end($new) === false ? '' : end($new), " \t*") !== '') {
            $new[] = $blank;
        }

        foreach (self::sortBlock($block, $parameters) as $entry) {
            $new = [...$new, ...array_slice($lines, $entry['start'], $entry['end'] - $entry['start'] + 1)];
        }

        foreach ($after as $index => $entry) {
            if ($index === 0 || $entry['blankBefore']) {
                $new[] = $blank;
            }

            $new = [...$new, ...array_slice($lines, $entry['start'], $entry['end'] - $entry['start'] + 1)];
        }

        $new[] = $lines[count($lines) - 1];

        return $new;
    }

    /**
     * Report the blank lines inside a group, and the missing ones around the function's block, and fix them.
     *
     * @param list<string> $lines The docblock's lines.
     * @param list<Entry> $entries The tags.
     * @param callable(int, string, string, bool): bool $report Reports a problem at a line, and says whether to fix it.
     * @param bool $isFixable Whether the lines can be changed.
     * @return list<string>|null The new lines, or null if nothing is to be fixed now.
     */
    private static function checkBlankLines(array $lines, array $entries, callable $report, bool $isFixable): ?array
    {
        $remove = [];
        $insertBefore = [];
        $block = array_filter($entries, static fn(array $entry): bool => $entry['group'] !== null);
        if ($block === []) {
            return null;
        }

        $isFixing = false;
        $previous = null;
        foreach ($block as $entry) {
            if (
                $previous !== null && $previous['group'] === $entry['group'] && $entry['start'] > $previous['end'] + 1
            ) {
                $error = 'No blank line may come inside a group of the function\'s block of tags';
                if ($report($entry['start'], $error, self::CODE_BLANK_LINE_IN_GROUP, $isFixable)) {
                    $isFixing = true;
                    $remove = [...$remove, ...range($previous['end'] + 1, $entry['start'] - 1)];
                }
            }

            $previous = $entry;
        }

        // Jumbo.Commenting.DocBlock reports a missing blank line before the first tag.
        $first = reset($block);
        $last = end($block);
        $isAfterTag = array_key_first($block) !== array_key_first($entries);
        $error = 'The function\'s block of tags must have a blank line before it, and after it unless it ends the '
            . 'docblock';
        if ($isAfterTag && !self::isBlank($lines[$first['start'] - 1])) {
            if ($report($first['start'], $error, self::CODE_BLANK_LINE_AROUND_BLOCK, $isFixable)) {
                $isFixing = true;
                $insertBefore[] = $first['start'];
            }
        }

        if ($last['end'] + 1 < count($lines) - 1 && !self::isBlank($lines[$last['end'] + 1])) {
            if ($report($last['start'], $error, self::CODE_BLANK_LINE_AROUND_BLOCK, $isFixable)) {
                $isFixing = true;
                $insertBefore[] = $last['end'] + 1;
            }
        }

        if (!$isFixing) {
            return null;
        }

        $blank = self::blankLine($lines);
        $new = [];
        foreach ($lines as $index => $line) {
            if (in_array($index, $insertBefore, true)) {
                $new[] = $blank;
            }

            if (!in_array($index, $remove, true)) {
                $new[] = $line;
            }
        }

        return $new;
    }

    /**
     * Make a blank line for a docblock, lined up with its closing line.
     *
     * @param list<string> $lines The docblock's lines.
     * @return string The blank line.
     */
    private static function blankLine(array $lines): string
    {
        preg_match('/^([ \t]*)\*\//', $lines[count($lines) - 1], $matches);

        return ($matches[1] ?? ' ') . '*';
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
}
