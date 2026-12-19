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
 * the parent on the file with those messages' codes ignored on their line, so the parent's other messages and fixes are
 * kept, and reports the messages again, without a fix.
 */
final class UnfixableMessageHelper
{
    /**
     * Run a sniff's check on a copy of the file, with fixing off, and find the errors it reports on a line with a code.
     *
     * phpcbf doesn't keep messages, only counts, so the copy keeps them for this run.
     *
     * @param File $phpcsFile The file being scanned.
     * @param callable(File): void $process Runs the check on the file it's given.
     * @param int $line The line the errors are on.
     * @param string $code The last part of the errors' code, such as `MissingNativeTypeHint`.
     * @return list<array{message: string, source: string}> The errors, with their full codes.
     */
    public static function findErrors(File $phpcsFile, callable $process, int $line, string $code): array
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
        foreach ($copy->getErrors()[$line] ?? [] as $messages) {
            foreach ($messages as ['message' => $message, 'source' => $source]) {
                if (str_ends_with($source, ".{$code}")) {
                    $found[] = ['message' => $message, 'source' => $source];
                }
            }
        }

        return $found;
    }

    /**
     * Run a sniff's check with some codes ignored on one line, so it neither reports nor fixes them there.
     *
     * @param File $phpcsFile The file being scanned.
     * @param callable(File): void $process Runs the check on the file it's given.
     * @param int $line The line.
     * @param list<string> $sources The full codes to ignore.
     */
    public static function processIgnoring(File $phpcsFile, callable $process, int $line, array $sources): void
    {
        $ignoredLines = &$phpcsFile->tokenizer->ignoredLines;
        $previous = $ignoredLines[$line] ?? null;
        $ignoreList = IgnoreList::getNewInstanceFrom($previous);
        foreach ($sources as $source) {
            $ignoreList->set($source, true);
        }

        $ignoredLines[$line] = $ignoreList;
        try {
            $process($phpcsFile);
        } finally {
            if ($previous === null) {
                unset($ignoredLines[$line]);
            } else {
                $ignoredLines[$line] = $previous;
            }
        }
    }

    /**
     * Report errors without a fix, with their messages and full codes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position to report them at.
     * @param list<array{message: string, source: string}> $errors The errors.
     */
    public static function report(File $phpcsFile, int $stackPtr, array $errors): void
    {
        foreach ($errors as ['message' => $message, 'source' => $source]) {
            $phpcsFile->addError('%s', $stackPtr, $source, [$message]);
        }
    }
}
