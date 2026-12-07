<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use ReflectionClass;
use SlevomatCodingStandard\Helpers\CatchHelper;

/**
 * Disallows a type in a `catch` that an earlier `catch` in the same `try` already catches.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule. It isn't fixed:
 * - MaskedType: a type that never reaches its `catch`, as an earlier one catches `Throwable`, the same class, or a
 *   parent class or interface of it. Only PHP's own classes have a parent that can be known, as a sniff can't load the
 *   code that declares the rest. When every type in the `catch` is masked, the `catch` can never run.
 *
 * The code was usually meant to run, with the catches put in the wrong order, so a person decides whether to reorder or
 * remove them. It replaces SlevomatCodingStandard.Exceptions.DeadCatch, which only finds a `catch` after one for
 * `Throwable`.
 */
class MaskedCatchSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MASKED_TYPE = 'MaskedType';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_TRY];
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
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        $caught = [];
        while (is_int($closer)) {
            $catch = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            if (
                $catch === false || $tokens[$catch]['code'] !== T_CATCH || !isset($tokens[$catch]['parenthesis_opener'])
            ) {
                return;
            }

            $types = CatchHelper::findCaughtTypesInCatch($phpcsFile, $tokens[$catch]);
            foreach ($types as $type) {
                $line = self::findCatchingLine($type, $caught);
                if ($line !== null) {
                    $error = '%s is already caught by the catch on line %d, so it never reaches this one';
                    $phpcsFile->addError($error, $catch, self::CODE_MASKED_TYPE, [ltrim($type, '\\'), $line]);
                }
            }

            foreach ($types as $type) {
                $caught[] = [$type, $tokens[$catch]['line']];
            }

            $closer = $tokens[$catch]['scope_closer'] ?? null;
        }
    }

    /**
     * Find the earlier catch that catches a type: `Throwable`, the same class, or one of PHP's own classes that's a
     * parent class or interface of it.
     *
     * @param string $type The type's fully qualified name.
     * @param list<array{string, int}> $caught Each earlier catch's types, and the line of its catch.
     * @return ?int The line of the catch that catches it, or null if none does.
     */
    private static function findCatchingLine(string $type, array $caught): ?int
    {
        $name = strtolower(ltrim($type, '\\'));
        foreach ($caught as [$earlier, $line]) {
            $earlierName = strtolower(ltrim($earlier, '\\'));
            if (
                $earlierName === $name || $earlierName === 'throwable'
                || (self::isBuiltIn($name) && self::isBuiltIn($earlierName) && is_subclass_of($name, $earlierName))
            ) {
                return $line;
            }
        }

        return null;
    }

    /**
     * Check whether a class or interface is one of PHP's own, whose parents are known without loading any code.
     *
     * @param string $name The name, without a leading backslash.
     * @return bool True if it is.
     */
    private static function isBuiltIn(string $name): bool
    {
        if (!class_exists($name, false) && !interface_exists($name, false)) {
            return false;
        }

        return new ReflectionClass($name)->isInternal();
    }
}
