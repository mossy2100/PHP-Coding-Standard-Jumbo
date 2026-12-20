<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests phpcbf with the full Jumbo ruleset on the files in SettledCode, each of which has code that two fixes once
 * undid each other on, or that a fix broke.
 */
#[CoversNothing]
class RulesetSettledCodeUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * Rules that a short file of snippets can't follow, such as one class to a file, named as the file is.
     */
    private const string EXCLUDE_UNRELATED = '--exclude=Jumbo.Commenting.RequireDocBlock,PSR1.Classes.ClassDeclaration,'
        . 'Jumbo.Files.SideEffects,Squiz.Classes.ClassFileName,Universal.Files.SeparateFunctionsFromOO';

    /**
     * Test that phpcbf turns each `.inc` file into its `.inc.fixed` file, and that phpcs then reports no error.
     *
     * A file with lines that can't be fixed has their errors in a `.inc.errors` file, one to a line, as "line code".
     */
    public function testFixedCodeSettles(): void
    {
        $files = [];
        foreach (glob(__DIR__ . '/SettledCode/*.inc') ?: [] as $source) {
            $files[$source] = $this->copyToTempFile($source);
        }

        try {
            $fixer = $this->runTool(
                'phpcbf',
                ['--standard=Jumbo', self::EXCLUDE_UNRELATED, '--no-cache', ...array_values($files)],
            );
            $fixed = array_map(file_get_contents(...), $files);
            $result = $this->runTool(
                'phpcs',
                [
                    '-sn',
                    '--standard=Jumbo',
                    self::EXCLUDE_UNRELATED,
                    '--no-cache',
                    '--report=emacs',
                    ...array_values($files),
                ],
            );
        } finally {
            array_map(unlink(...), $files);
        }

        foreach ($files as $source => $file) {
            $name = basename($source);
            $path = preg_quote(basename($file), '/');
            $this->assertStringEqualsFile("{$source}.fixed", (string) $fixed[$source], $name);
            $this->assertDoesNotMatchRegularExpression("/{$path}\\s+FAILED TO FIX/", $fixer['output'], $name);

            $errors = is_file("{$source}.errors") ? file("{$source}.errors", FILE_IGNORE_NEW_LINES) : [];
            preg_match_all(
                "/{$path}:(\\d+):\\d+: error - [^\\n]*\\(([\\w.]+)\\)$/m",
                $result['output'],
                $matches,
                PREG_SET_ORDER,
            );
            $found = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
            $this->assertSame($errors, $found, $name);
        }
    }
}
