<?php

declare(strict_types=1);

namespace Jumbo\Review;

use InvalidArgumentException;

/**
 * Reads the files in a Jumbo review's report folder.
 */
class ReportReader
{
    /**
     * The pattern of a finding's id, such as `T2 PER 4.5-1` or `T5 Classes.MemberVisibility-2`.
     */
    public const string ID_PATTERN = '[A-Za-z0-9][\w. ]*-\d+';

    /**
     * The severities, most severe first.
     *
     * @var list<string>
     */
    public const array SEVERITIES = ['Critical', 'Major', 'Minor', 'Nit', 'Taste'];

    /**
     * Find every finding in a report's findings files.
     *
     * @param string $reportDir The report folder.
     * @return array<string, array{file: string, severity: string, problem: string, isDone: bool}> Each finding's file,
     *     severity, and problem, and whether it's marked done, by id.
     * @throws InvalidArgumentException If the folder doesn't exist, or two findings have the same id.
     */
    public static function findFindings(string $reportDir): array
    {
        $pattern = '/^### (' . self::ID_PATTERN . ') - (' . implode('|', self::SEVERITIES) . '): *(.*)/';
        $findings = [];
        foreach (self::listFindingsFiles($reportDir) as $file) {
            // A finding ends at the next heading of its level or above.
            foreach (self::splitAtHeadings((string) file_get_contents("{$reportDir}/{$file}"), 3) as $section) {
                if (preg_match($pattern, $section, $matches) !== 1) {
                    continue;
                }

                [, $id, $severity, $problem] = $matches;
                if (isset($findings[$id])) {
                    throw new InvalidArgumentException(
                        "{$findings[$id]['file']} and {$file} both have a finding {$id}.",
                    );
                }

                $hasTicked = preg_match('/^- \[x\]/mi', $section) === 1;
                $hasUnticked = preg_match('/^- \[ \]/m', $section) === 1;
                $findings[$id] = [
                    'file' => $file,
                    'severity' => $severity,
                    'problem' => trim($problem),
                    'isDone' => str_contains($section, '[!DONE]') || ($hasTicked && !$hasUnticked),
                ];
            }
        }

        return $findings;
    }

    /**
     * List a report's findings files.
     *
     * @param string $reportDir The report folder.
     * @return list<string> The name of each.
     * @throws InvalidArgumentException If the folder doesn't exist.
     */
    public static function listFindingsFiles(string $reportDir): array
    {
        if (!is_dir($reportDir)) {
            throw new InvalidArgumentException("There's no report folder at {$reportDir}.");
        }

        $isFindingsFile = static fn(string $name): bool => str_ends_with($name, '.md') && $name !== 'Report.md';

        return array_values(array_filter(scandir($reportDir), $isFindingsFile));
    }

    /**
     * List the folders in a folder.
     *
     * @param string $dir The folder.
     * @return list<string> The path of each, in natural order, or an empty list if the folder doesn't exist.
     */
    public static function listDirs(string $dir): array
    {
        $names = is_dir($dir) ? array_diff(scandir($dir), ['.', '..']) : [];
        natsort($names);
        $paths = array_map(static fn(string $name): string => "{$dir}/{$name}", $names);

        return array_values(array_filter($paths, is_dir(...)));
    }

    /**
     * Get the text under a level 2 heading.
     *
     * @param string $path The Markdown file.
     * @param string $title The heading's text.
     * @return string The text, without the heading, or an empty string if there's no such heading, or no file.
     */
    public static function readSection(string $path, string $title): string
    {
        $text = is_file($path) ? (string) file_get_contents($path) : '';
        foreach (self::splitAtHeadings($text, 2) as $section) {
            if (preg_match('/^## ' . preg_quote($title, '/') . '\s*$/m', strtok($section, "\n") ?: '') === 1) {
                return trim(substr($section, (int) strpos("{$section}\n", "\n")));
            }
        }

        return '';
    }

    /**
     * Split Markdown before each heading, leaving out any # at the start of a line in a code fence.
     *
     * @param string $text The Markdown.
     * @param int $level The lowest level of heading to split at.
     * @return list<string> The parts.
     */
    private static function splitAtHeadings(string $text, int $level): array
    {
        $pattern = "/^(`{3,})[^`]*?\$.*?^\\1`*\\s*?\$(*SKIP)(*FAIL)|^(?=#{1,{$level}} )/ms";

        return preg_split($pattern, $text) ?: [];
    }
}
