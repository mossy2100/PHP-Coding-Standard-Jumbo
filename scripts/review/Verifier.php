<?php

declare(strict_types=1);

namespace Jumbo\Review;

use InvalidArgumentException;

/**
 * Records the reproductions behind a Jumbo review's findings, and checks that they still show the same thing.
 *
 * A reproduction is a folder, `<work folder>/repro/<finding id>/<number>/`, that holds the PHP file, the request
 * (`repro.json`), and what the tool did (`result.txt`).
 */
class Verifier
{
    /**
     * Create a verifier.
     *
     * @param ToolRunner $runner Runs the tools.
     */
    public function __construct(private readonly ToolRunner $runner) {}

    /**
     * Run a tool on a file, and save the file, the request, and the result.
     *
     * @param string $workDir The task's work folder.
     * @param string $id The finding's id.
     * @param string $tool The tool, 'phpcs' or 'phpcbf'.
     * @param string $file The PHP file that shows the problem.
     * @param list<string> $about The codes the finding is about, or an empty list for all.
     * @param list<string> $args Any extra arguments for the tool.
     * @return string The folder it was saved in, and the result.
     * @throws InvalidArgumentException If the request is wrong, or the file isn't valid PHP.
     */
    public function record(string $workDir, string $id, string $tool, string $file, array $about, array $args): string
    {
        if (!is_dir($workDir)) {
            throw new InvalidArgumentException("There's no work folder at {$workDir}.");
        }
        if (preg_match('/^' . ReportReader::ID_PATTERN . '$/', $id) !== 1) {
            throw new InvalidArgumentException("'{$id}' isn't a finding id, such as 'T5 Classes.MemberVisibility-2'.");
        }
        if (!in_array($tool, ToolRunner::TOOLS, true)) {
            throw new InvalidArgumentException("The tool must be phpcs or phpcbf, not '{$tool}'.");
        }
        if ($tool === 'phpcbf' && $about !== []) {
            throw new InvalidArgumentException('--about is only for phpcs. All of what phpcbf does is compared.');
        }
        if (!is_file($file)) {
            throw new InvalidArgumentException("There's no file at {$file}.");
        }
        if (!$this->runner->isValidPhp($file)) {
            throw new InvalidArgumentException("{$file} isn't valid PHP. Test valid code only.");
        }

        $result = $this->runner->run($tool, $file, $about, $args);

        $number = 1;
        while (is_dir("{$workDir}/repro/{$id}/{$number}")) {
            $number++;
        }
        $dir = "{$workDir}/repro/{$id}/{$number}";
        mkdir($dir, 0o777, true);
        copy($file, "{$dir}/" . basename($file));

        // Keep a copy of a ruleset file made for the test, as it may be gone by the time this is checked.
        foreach ($args as $i => $arg) {
            $standard = str_starts_with($arg, '--standard=') ? substr($arg, strlen('--standard=')) : '';
            if (is_file($standard)) {
                copy($standard, "{$dir}/ruleset.xml");
                $args[$i] = '--standard={dir}/ruleset.xml';
            }
        }

        $request = ['tool' => $tool, 'file' => basename($file), 'about' => $about, 'args' => $args];
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        file_put_contents("{$dir}/repro.json", json_encode($request, $flags) . "\n");
        file_put_contents("{$dir}/result.txt", $result);

        return "Saved in {$dir}\n\n{$result}";
    }

    /**
     * Run every reproduction in a report again, and compare the results.
     *
     * @param string $reportDir The report folder.
     * @param ?string $lastDir The last run's report folder, to check for regressions, or null to skip that.
     * @return array{isClean: bool, summary: string} Whether every finding's result is the same, with no regressions,
     *     and what was found.
     * @throws InvalidArgumentException If a folder doesn't exist.
     */
    public function check(string $reportDir, ?string $lastDir): array
    {
        $findings = ReportReader::findFindings($reportDir);
        $repros = self::findReproductions($reportDir);
        $changed = [];
        $same = 0;

        foreach ($repros as $id => $dirs) {
            foreach ($dirs as $dir) {
                $now = $this->rerun($dir);
                $was = file_get_contents("{$dir}/result.txt");
                if ($now === $was) {
                    $same++;
                } else {
                    $changed[] = <<<TEXT
                        {$id}
                          {$dir}
                          Was:
                        {$this->indent((string) $was)}
                          Now:
                        {$this->indent($now)}
                        TEXT;
                }
            }
        }

        $without = [];
        foreach (array_diff_key($findings, $repros) as $id => $finding) {
            $without[] = "{$id} ({$finding['file']})";
        }

        $regressions = $lastDir !== null ? $this->findRegressions($lastDir) : [];
        $sections = [
            'Changed results' => $changed,
            'Findings with no reproduction' => $without,
            'Reproductions with no finding' => array_keys(array_diff_key($repros, $findings)),
            'Done in the last run, but with the same result as before' => $regressions,
        ];

        $summary = count($findings) . " findings. {$same} reproductions gave the same result.\n";
        foreach ($sections as $title => $items) {
            $summary .= "\n{$title}: " . ($items !== [] ? count($items) . "\n- " . implode("\n- ", $items) : 'none')
                . "\n";
        }

        return ['isClean' => $changed === [] && $regressions === [], 'summary' => $summary];
    }

    /**
     * Find the findings of the last run that are marked done, but whose reproductions all give their old results.
     *
     * @param string $reportDir The last run's report folder.
     * @return list<string> The id and file of each.
     * @throws InvalidArgumentException If the folder doesn't exist.
     */
    private function findRegressions(string $reportDir): array
    {
        $repros = self::findReproductions($reportDir);
        $regressions = [];

        foreach (ReportReader::findFindings($reportDir) as $id => $finding) {
            $dirs = $repros[$id] ?? [];
            $isSame = fn(string $dir): bool => $this->rerun($dir) === file_get_contents("{$dir}/result.txt");
            if ($finding['isDone'] && $dirs !== [] && array_all($dirs, $isSame)) {
                $regressions[] = "{$id} ({$reportDir}/{$finding['file']})";
            }
        }

        return $regressions;
    }

    /**
     * Find every reproduction in a report.
     *
     * @param string $reportDir The report folder.
     * @return array<string, list<string>> The folders of each finding's reproductions, by the finding's id.
     */
    private static function findReproductions(string $reportDir): array
    {
        $repros = [];
        foreach (ReportReader::listDirs("{$reportDir}/work") as $workDir) {
            foreach (ReportReader::listDirs("{$workDir}/repro") as $idDir) {
                $repros[basename($idDir)] = [...$repros[basename($idDir)] ?? [], ...ReportReader::listDirs($idDir)];
            }
        }

        return $repros;
    }

    /**
     * Run a reproduction again.
     *
     * @param string $dir The reproduction's folder.
     * @return string What the tool did this time.
     */
    private function rerun(string $dir): string
    {
        $json = (string) file_get_contents("{$dir}/repro.json");

        /** @var array{tool: string, file: string, about: list<string>, args: list<string>} $request */
        $request = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $args = str_replace('{dir}', $dir, $request['args']);

        return $this->runner->run($request['tool'], "{$dir}/{$request['file']}", $request['about'], $args);
    }

    /**
     * Indent a result, to set it apart in a summary.
     *
     * @param string $text The result.
     * @return string The result, with every line indented.
     */
    private static function indent(string $text): string
    {
        return '    ' . str_replace("\n", "\n    ", $text);
    }
}
