<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\UseStatements;

/**
 * Helper class for trait `use` statements.
 */
class TraitUseHelper
{
    /**
     * Find a class's trait `use` statements.
     *
     * A closure's `use` in a property hook isn't one. PHP_CodeSniffer doesn't make a hook's braces a scope, so such a
     * `use` looks as if it's directly in the class.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the class, trait, or enum keyword.
     * @return list<int> The position of each `use` keyword, in order.
     */
    public static function findTraitUses(File $phpcsFile, int $classPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$classPtr]['scope_opener'] ?? null;
        $closer = $tokens[$classPtr]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return [];
        }

        $uses = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] !== T_USE || !UseStatements::isTraitUse($phpcsFile, $i)) {
                continue;
            }

            if (array_key_last($tokens[$i]['conditions']) === $classPtr) {
                $uses[] = $i;
            }
        }

        return $uses;
    }

    /**
     * Find the end of a trait `use` statement: its semicolon, or its conflict block's closing brace.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     * @return ?int The position of the end, or null if there's none.
     */
    public static function findEnd(File $phpcsFile, int $use): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], $use + 1);
        if ($end !== false && $tokens[$end]['code'] === T_OPEN_CURLY_BRACKET) {
            $end = $tokens[$end]['bracket_closer'] ?? false;
        }

        return is_int($end) ? $end : null;
    }

    /**
     * Find the names in a trait `use` statement, before its conflict block if it has one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     * @return list<int> The position of each trait's name.
     */
    public static function findNames(File $phpcsFile, int $use): array
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], $use + 1);
        $names = [];
        for ($i = $use + 1; $i < (int) $end; $i++) {
            if (isset(Tokens::NAME_TOKENS[$tokens[$i]['code']])) {
                $names[] = $i;
            }
        }

        return $names;
    }
}
