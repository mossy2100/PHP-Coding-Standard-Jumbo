<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\IgnoreList;
use ReflectionProperty;

/**
 * Reports an inherited sniff's fixable message without its fix, where the fix would break the code.
 *
 * A Slevomat sniff's checks are private, so a subclass can't tell what it would report, or stop one fix and keep the
 * others. So the subclass runs the parent on a copy of the file, with fixing off, to find the messages. Then it runs
 * the parent on the file with those messages' codes ignored on their lines, so the parent's other messages and fixes
 * are kept, and reports the messages again, without a fix.
 */
final class UnfixableMessageHelper
{
    /**
     * Run a sniff's check on a copy of the file, with fixing off, and find the errors it reports on some lines with a
     * code.
     *
     * phpcbf doesn't keep messages, only counts, so the copy keeps them for this run.
     *
     * @param File $phpcsFile The file being scanned.
     * @param callable(File): mixed $process Runs the check on the file it's given.
     * @param list<int> $lines The lines the errors are on.
     * @param string $code The last part of the errors' code, such as `MissingNativeTypeHint`.
     * @return list<array{message: string, source: string, line: int, column: int}> The errors, with their full codes.
     */
    public static function findErrors(File $phpcsFile, callable $process, array $lines, string $code): array
    {
        $copy = clone($phpcsFile);
        $config = new ReflectionProperty(File::class, 'configCache');
        $cache = $config->getValue($copy);
        if (is_array($cache)) {
            $cache['recordErrors'] = true;
            $config->setValue($copy, $cache);
        }

        new ReflectionProperty(File::class, 'errors')->setValue($copy, []);
        $isFixing = $phpcsFile->fixer->enabled;
        $phpcsFile->fixer->enabled = false;
        try {
            $process($copy);
        } finally {
            $phpcsFile->fixer->enabled = $isFixing;
        }

        $found = [];
        $errors = $copy->getErrors();
        foreach (array_unique($lines) as $line) {
            foreach ($errors[$line] ?? [] as $column => $messages) {
                foreach ($messages as ['message' => $message, 'source' => $source]) {
                    if (str_ends_with($source, ".{$code}")) {
                        $found[] = ['message' => $message, 'source' => $source, 'line' => $line, 'column' => $column];
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Run a sniff's check, and report the errors it finds on some lines with a code, without their fixes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param callable(File): mixed $process Runs the check on the file it's given.
     * @param list<int> $lines The lines the errors are on.
     * @param string $code The last part of the errors' code.
     */
    public static function processWithoutFixing(File $phpcsFile, callable $process, array $lines, string $code): void
    {
        self::report($phpcsFile, self::findErrors($phpcsFile, $process, $lines, $code));
    }

    /**
     * Run a sniff's check with the errors' codes ignored on their lines, so it neither reports nor fixes them there.
     *
     * @param File $phpcsFile The file being scanned.
     * @param callable(File): mixed $process Runs the check on the file it's given.
     * @param list<array{source: string, line: int, ...}> $errors The errors.
     */
    public static function processIgnoring(File $phpcsFile, callable $process, array $errors): void
    {
        $ignoredLines = &$phpcsFile->tokenizer->ignoredLines;
        $previous = [];
        foreach ($errors as ['source' => $source, 'line' => $line]) {
            if (!array_key_exists($line, $previous)) {
                $previous[$line] = $ignoredLines[$line] ?? null;
                $ignoredLines[$line] = IgnoreList::getNewInstanceFrom($previous[$line]);
            }

            $ignoredLines[$line]->set($source, true);
        }

        try {
            $process($phpcsFile);
        } finally {
            foreach ($previous as $line => $ignoreList) {
                if ($ignoreList === null) {
                    unset($ignoredLines[$line]);
                } else {
                    $ignoredLines[$line] = $ignoreList;
                }
            }
        }
    }

    /**
     * Report errors without a fix, where they were, with their messages and full codes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<array{message: string, source: string, line: int, column: int}> $errors The errors.
     */
    public static function report(File $phpcsFile, array $errors): void
    {
        foreach ($errors as $error) {
            $phpcsFile->addError('%s', self::findPointer($phpcsFile, $error), $error['source'], [$error['message']]);
        }
    }

    /**
     * Find the token an error was reported on.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{line: int, column: int, ...} $error The error.
     * @return int The token's position, or the first on the line if none starts at the column.
     */
    public static function findPointer(File $phpcsFile, array $error): int
    {
        $first = null;
        $tokens = $phpcsFile->getTokens();
        for ($pointer = 0; $pointer < $phpcsFile->numTokens; $pointer++) {
            $token = $tokens[$pointer];
            if ($token['line'] === $error['line']) {
                $first ??= $pointer;
                if ($token['column'] === $error['column']) {
                    return $pointer;
                }
            } elseif ($token['line'] > $error['line']) {
                break;
            }
        }

        return $first ?? 0;
    }
}
