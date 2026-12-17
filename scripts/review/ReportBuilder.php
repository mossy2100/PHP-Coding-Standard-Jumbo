<?php

declare(strict_types=1);

namespace Jumbo\Review;

use InvalidArgumentException;

/**
 * Drafts a Jumbo review's report from what its tasks wrote: their findings files, and each one's `rows.md`.
 *
 * The parts that need judgement are left as lines that start with TODO.
 */
class ReportBuilder
{
    /**
     * The tables to join from each task's rows.
     *
     * @var list<string>
     */
    private const array TABLES = ['PER-CS coverage', 'Extra rules', 'Custom sniffs', 'Ownership'];

    /**
     * Write the draft to `work/Report.md`, as a `Report.md` in the report folder marks the run as finished.
     *
     * @param string $reportDir The report folder.
     * @return string The number of findings of each severity, and the draft's path.
     * @throws InvalidArgumentException If the folder or its work folder doesn't exist, two findings have the same id,
     *     or a row doesn't fit its table.
     */
    public function build(string $reportDir): string
    {
        $findings = ReportReader::findFindings($reportDir);
        if (!is_dir("{$reportDir}/work")) {
            throw new InvalidArgumentException("There's no work folder in {$reportDir}.");
        }

        $counts = [];
        $findingRows = [];
        foreach (ReportReader::SEVERITIES as $severity) {
            $matching = array_filter($findings, static fn(array $finding): bool => $finding['severity'] === $severity);
            $counts[] = [$severity, (string) count($matching)];
            foreach ($matching as $id => $finding) {
                $link = "[{$id}](" . rawurlencode($finding['file']) . ')';
                $findingRows[] = [$link, $severity, self::escapePipes($finding['problem'])];
            }
        }

        $parts = [
            '# ' . basename($reportDir),
            'TODO: the header.',
            '## Summary',
            'TODO: the assessment.',
            self::formatTable([['Severity', 'Findings'], ...$counts]),
            $findingRows !== [] ? self::formatTable([['Id', 'Severity', 'Problem'], ...$findingRows]) : 'No findings.',
            '## Suggested order',
            'TODO: the order.',
            '## Suggestions',
            self::joinSections($reportDir, 'Suggestions', true),
            '## Proposed judgement calls',
            self::joinSections($reportDir, 'Proposed judgement calls', false),
            '## Open questions',
            self::numberQuestions(self::joinSections($reportDir, 'Open questions', false)),
            '## Tables',
        ];
        foreach (self::TABLES as $title) {
            array_push($parts, "### {$title}", self::joinRows($reportDir, $title));
        }
        array_push($parts, '## Verified clean', self::joinSections($reportDir, 'Verified clean', true));

        $path = "{$reportDir}/work/Report.md";
        file_put_contents($path, implode("\n\n", $parts) . "\n");

        $total = implode(', ', array_map(static fn(array $count): string => "{$count[1]} {$count[0]}", $counts));

        return count($findings) . " findings: {$total}.\nDraft: {$path}\n";
    }

    /**
     * Join one section of every findings file.
     *
     * @param string $reportDir The report folder.
     * @param string $title The section's heading.
     * @param bool $hasFileHeadings Whether to put each file's part under a heading with the file's name.
     * @return string The text, or 'None.' if no file has the section.
     */
    private static function joinSections(string $reportDir, string $title, bool $hasFileHeadings): string
    {
        $parts = [];
        foreach (ReportReader::listFindingsFiles($reportDir) as $file) {
            $text = ReportReader::readSection("{$reportDir}/{$file}", $title);
            if ($text !== '') {
                $parts[] = $hasFileHeadings ? '### ' . basename($file, '.md') . "\n\n{$text}" : $text;
            }
        }

        return $parts !== [] ? implode("\n\n", $parts) : 'None.';
    }

    /**
     * Number the open questions, as Q1, Q2, and so on.
     *
     * @param string $text The questions, each under a level 3 heading.
     * @return string The text, with a number in each heading.
     */
    private static function numberQuestions(string $text): string
    {
        $number = 0;
        $addNumber = static function () use (&$number): string {
            $number++;

            return "### Q{$number}: ";
        };

        return (string) preg_replace_callback('/^### /m', $addNumber, $text);
    }

    /**
     * Join one table from every task's rows.
     *
     * @param string $reportDir The report folder.
     * @param string $title The table's heading.
     * @return string The table, or a line that says it wasn't in the run.
     * @throws InvalidArgumentException If a row has a different number of cells from the table's first row.
     */
    private static function joinRows(string $reportDir, string $title): string
    {
        $table = [];
        foreach (ReportReader::listDirs("{$reportDir}/work") as $workDir) {
            $path = "{$workDir}/rows.md";
            $lines = preg_grep('/^\|/', explode("\n", ReportReader::readSection($path, $title))) ?: [];
            $rows = array_map(self::splitRow(...), array_values($lines));

            // Each task's table starts with the same header and separator, so keep only the first task's header.
            $header = array_slice($rows, 0, 1);
            $table = [...($table !== [] ? $table : $header), ...array_slice($rows, 2)];
            foreach ($rows as $row) {
                if (count($row) !== count($table[0])) {
                    throw new InvalidArgumentException(
                        "A row in {$path} doesn't fit the {$title} table: " . implode(' | ', $row),
                    );
                }
            }
        }

        return $table !== [] ? self::formatTable($table) : 'Not in this run.';
    }

    /**
     * Split a table's row into cells.
     *
     * @param string $line The row.
     * @return list<string> The text of each cell.
     */
    private static function splitRow(string $line): array
    {
        $cells = preg_split('/(?<!\\\\)\|/', trim($line)) ?: [];

        return array_map(trim(...), array_slice($cells, 1, -1));
    }

    /**
     * Escape each pipe in a cell's text that isn't escaped already.
     *
     * @param string $text The text.
     * @return string The escaped text.
     */
    private static function escapePipes(string $text): string
    {
        return (string) preg_replace('/(?<!\\\\)\|/', '\\|', $text);
    }

    /**
     * Format a table, with its columns padded to line up.
     *
     * @param non-empty-list<list<string>> $rows The cells of each row. The first row is the header.
     * @return string The table.
     */
    private static function formatTable(array $rows): string
    {
        $widths = [];
        foreach (array_keys($rows[0]) as $column) {
            $widths[] = max(array_map(mb_strlen(...), array_column($rows, $column)) ?: [0]);
        }

        $separator = array_map(static fn(int $width): string => str_repeat('-', $width), $widths);
        $lines = [];
        foreach ([$rows[0], $separator, ...array_slice($rows, 1)] as $row) {
            $lines[] = '| ' . implode(' | ', array_map(mb_str_pad(...), $row, $widths)) . ' |';
        }

        return implode("\n", $lines);
    }
}
