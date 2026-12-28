<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use RuntimeException;

/**
 * Runs phpcs or phpcbf from the package's vendor directory, as a user would, on fixtures or temporary files.
 */
trait RunsToolsTrait
{
    /**
     * Run phpcs or phpcbf, and return its exit code and output.
     *
     * @param string $tool The tool, 'phpcs' or 'phpcbf'.
     * @param list<string> $args The arguments, after the tool's name and `-q`.
     * @return array{exitCode: int, output: string} The exit code, and stdout followed by stderr.
     * @throws RuntimeException If the tool can't be run.
     */
    private function runTool(string $tool, array $args): array
    {
        $command = [PHP_BINARY, dirname(__DIR__, 3) . "/vendor/bin/{$tool}", '-q', ...$args];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if ($process === false) {
            throw new RuntimeException("Couldn't run {$tool}.");
        }

        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return ['exitCode' => proc_close($process), 'output' => $output];
    }

    /**
     * Write a file's contents, or the given contents, to a new temporary file.
     *
     * @param ?string $source The file to copy, or null to use $contents.
     * @param string $contents The contents to write when $source is null.
     * @param string $extension The temporary file's extension.
     * @return string The temporary file's path.
     */
    private function copyToTempFile(?string $source, string $contents = '', string $extension = '.php'): string
    {
        $path = sys_get_temp_dir() . '/mossy2100-cs-' . bin2hex(random_bytes(8)) . $extension;
        file_put_contents($path, $source !== null ? file_get_contents($source) : $contents);

        return $path;
    }

    /**
     * Run phpcs once over a temporary file for each source, and collect the messages for each.
     *
     * @param string $standard The standard to run.
     * @param array<string, string> $sources Each file's contents, keyed by a name for it.
     * @return array<string, list<string>> The messages for each name, as "type code".
     */
    private function collectReports(string $standard, array $sources): array
    {
        $files = [];
        foreach ($sources as $name => $source) {
            $files[basename($this->copyToTempFile(null, $source))] = $name;
        }

        $paths = array_map(static fn(string $file): string => sys_get_temp_dir() . "/{$file}", array_keys($files));

        try {
            $result = $this->runTool(
                'phpcs',
                ['-s', "--standard={$standard}", '--no-cache', '--report=emacs', ...$paths],
            );
        } finally {
            array_map(unlink(...), $paths);
        }

        // A message can hold a line break, so its code may be on a later line than its type.
        $pattern = '/^([^\n]+):\d+:\d+: (error|warning) - .*?\(([\w.]+)\)$/ms';
        preg_match_all($pattern, $result['output'], $matches, PREG_SET_ORDER);

        $reports = array_fill_keys(array_keys($sources), []);
        foreach ($matches as [, $path, $type, $code]) {
            $name = $files[basename($path)] ?? null;
            if ($name !== null) {
                $reports[$name][] = "{$type} {$code}";
            }
        }

        return $reports;
    }
}
