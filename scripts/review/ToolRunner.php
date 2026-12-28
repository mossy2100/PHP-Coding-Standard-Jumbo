<?php

declare(strict_types=1);

namespace Jumbo\Review;

use InvalidArgumentException;
use RuntimeException;

/**
 * Runs phpcs or phpcbf on a copy of one file, and describes what it did as text that can be compared with a later run.
 */
class ToolRunner
{
    /**
     * The tools that can be run.
     *
     * @var list<string>
     */
    public const array TOOLS = ['phpcs', 'phpcbf'];

    /**
     * The code PHP_CodeSniffer reports when a sniff crashes.
     */
    private const string CRASH_CODE = 'Internal.Exception';

    /**
     * The lowest exit code that means PHP_CodeSniffer didn't run properly. The lower ones say what it found.
     */
    private const int LOWEST_FAILURE_CODE = 16;

    /**
     * The exit code for a problem with the request, such as an unknown option.
     */
    private const int REQUEST_ERROR_CODE = 16;

    /**
     * The exit code flag phpcbf sets when it couldn't fix a file, such as when two fixers keep undoing each other.
     */
    private const int FAILED_TO_FIX_FLAG = 4;

    /**
     * The repo's root directory.
     */
    private readonly string $root;

    /**
     * Create a runner.
     *
     * @param int $timeout The number of seconds a tool may take before it's stopped.
     */
    public function __construct(private readonly int $timeout = 60)
    {
        $this->root = dirname(__DIR__, 2);
    }

    /**
     * Run a tool on a copy of a file.
     *
     * @param string $tool The tool, 'phpcs' or 'phpcbf'.
     * @param string $file The file to run it on, which isn't changed.
     * @param list<string> $about The codes to keep messages for, or an empty list for all. A sniff's name keeps every
     *     code it has.
     * @param list<string> $args Any extra arguments for the tool.
     * @return string What the tool did.
     * @throws InvalidArgumentException If the tool rejects the arguments.
     * @throws RuntimeException If the tool can't be run.
     */
    public function run(string $tool, string $file, array $about, array $args): string
    {
        // The copy keeps the file's name, as some sniffs check it.
        $dir = sys_get_temp_dir() . '/jumbo-review-' . bin2hex(random_bytes(8));
        mkdir($dir);
        $copy = "{$dir}/" . basename($file);
        copy($file, $copy);

        $command = [PHP_BINARY, "{$this->root}/vendor/bin/{$tool}", '-q', '--no-cache'];
        if (!array_any($args, static fn(string $arg): bool => str_starts_with($arg, '--standard='))) {
            $command[] = '--standard=Jumbo';
        }
        if ($tool === 'phpcs') {
            $command[] = '--report=json';
        }

        try {
            [$exitCode, $output] = $this->execute([...$command, ...$args, $copy], $dir);

            if ($exitCode === self::REQUEST_ERROR_CODE) {
                throw new InvalidArgumentException("{$tool} rejected the request:\n{$output}");
            }

            return match (true) {
                $exitCode === null => "NEVER FINISHES: stopped after {$this->timeout} seconds.",
                $exitCode >= self::LOWEST_FAILURE_CODE => "CRASH: {$tool} stopped with a fatal error.",
                $tool === 'phpcs' => self::describeReport($output, $about),
                default => $this->describeFix($copy, $exitCode),
            };
        } finally {
            array_map(unlink(...), array_filter([$copy, "{$dir}/stdout", "{$dir}/stderr"], is_file(...)));
            rmdir($dir);
        }
    }

    /**
     * Check whether a file is valid PHP.
     *
     * @param string $file The file.
     * @return bool True if PHP can parse it.
     */
    public function isValidPhp(string $file): bool
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * Run a command, and stop it if it takes too long.
     *
     * @param list<string> $command The command and its arguments.
     * @param string $dir A directory for the command's output files.
     * @return array{?int, string} The exit code, or null if it was stopped, and the output.
     * @throws RuntimeException If the command can't be run.
     */
    private function execute(array $command, string $dir): array
    {
        // Files, not pipes, as a full pipe would block the command while this waits for it.
        $process = proc_open(
            $command,
            [1 => ['file', "{$dir}/stdout", 'w'], 2 => ['file', "{$dir}/stderr", 'w']],
            $pipes,
        );
        if ($process === false) {
            throw new RuntimeException("Couldn't run {$command[1]}.");
        }

        $deadline = microtime(true) + $this->timeout;
        $status = proc_get_status($process);
        while ($status['running']) {
            if (microtime(true) > $deadline) {
                proc_terminate($process, 9);
                proc_close($process);

                return [null, ''];
            }

            usleep(10_000);
            $status = proc_get_status($process);
        }

        proc_close($process);

        return [$status['exitcode'], file_get_contents("{$dir}/stdout") . file_get_contents("{$dir}/stderr")];
    }

    /**
     * Describe what phpcs reported.
     *
     * @param string $output The JSON report.
     * @param list<string> $about The codes to keep messages for, or an empty list for all.
     * @return string A line for each message. A crash is always kept.
     * @throws RuntimeException If the report can't be read.
     */
    private static function describeReport(string $output, array $about): string
    {
        /**
         * @var ?array{
         *     files: array<string, array{messages: list<array{
         *         message: string, source: string, severity: int, fixable: bool, type: string, line: int, column: int
         *     }>}>
         * } $report
         */
        $report = json_decode($output, true);
        if ($report === null) {
            throw new RuntimeException("Couldn't read the report:\n{$output}");
        }

        $lines = [];
        foreach ($report['files'] as $file) {
            foreach ($file['messages'] as $message) {
                $code = $message['source'];
                $isKept = $about === [] || $code === self::CRASH_CODE || array_any(
                    $about,
                    static fn(string $name): bool => $code === $name || str_starts_with($code, "{$name}."),
                );
                if ($isKept) {
                    $type = strtolower($message['type']);
                    $fixable = $message['fixable'] ? ', fixable' : '';
                    $lines[] = "{$message['line']}:{$message['column']} {$type} {$code} (severity "
                        . "{$message['severity']}{$fixable}): {$message['message']}";
                }
            }
        }

        return match (true) {
            $lines !== [] => implode("\n", $lines),
            $about !== [] => 'Nothing reported by ' . implode(', ', $about) . '.',
            default => 'Nothing reported.',
        };
    }

    /**
     * Describe what phpcbf did to a file.
     *
     * @param string $file The file, after phpcbf has run.
     * @param int $exitCode phpcbf's exit code.
     * @return string Whether the result is valid, then the result.
     */
    private function describeFix(string $file, int $exitCode): string
    {
        $notes = [$this->isValidPhp($file) ? 'The result is valid PHP.' : "The result ISN'T VALID PHP."];
        if (($exitCode & self::FAILED_TO_FIX_FLAG) !== 0) {
            $notes[] = 'FAILED TO FIX: the fixes never settled.';
        }

        return implode(' ', $notes) . "\n\n" . file_get_contents($file);
    }
}
