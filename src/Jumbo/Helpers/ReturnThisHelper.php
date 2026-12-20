<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\ClassHelper;
use SlevomatCodingStandard\Helpers\NamespaceHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;

/**
 * Helper class for a `@return` that names the class, on a method that always returns `$this`.
 *
 * `@return $this` tells the reader that the method returns the same object, not a new one.
 */
class ReturnThisHelper
{
    /**
     * Find what a `@return` tag's type should be, if it's `self` or the method's class, and every `return` in the
     * method is `return $this;`. In a union, only those types change.
     *
     * Jumbo.TypeHints.ReturnTypeHint waits while there is one, as it would delete a `@return self` that only repeats
     * the native type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the `function` keyword.
     * @param string $value The tag's value.
     * @return array{string, string}|null The type, as written, and as it should be, or null if it's right.
     */
    public static function findFix(File $phpcsFile, int $function, string $value): ?array
    {
        $type = preg_match('/^[\w\\\\$|]+(?=\s|$)/', $value, $match) === 1 ? $match[0] : '';
        $conditions = $phpcsFile->getTokens()[$function]['conditions'];
        $class = array_key_last($conditions);
        if ($type === '' || $class === null || !isset(Tokens::OO_SCOPE_TOKENS[$conditions[$class]])) {
            return null;
        }

        $members = explode('|', $type);
        $expected = [];
        foreach ($members as $member) {
            $expected[] = self::isClass($phpcsFile, $class, $member) ? '$this' : $member;
        }

        return $expected !== $members && self::alwaysReturnsThis($phpcsFile, $function)
            ? [$type, implode('|', array_unique($expected))]
            : null;
    }

    /**
     * Check whether a type in a doc comment is the class it's in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the class's keyword.
     * @param string $type The type.
     * @return bool True if it is.
     */
    private static function isClass(File $phpcsFile, int $class, string $type): bool
    {
        if (strtolower($type) === 'self') {
            return true;
        }

        $isName = preg_match('/^\\\\?[A-Za-z_]\w*(?:\\\\\w+)*$/', $type) === 1;

        return $isName && !DocTypeMatchHelper::isTypeName($type)
            && strcasecmp(
                NamespaceHelper::resolveClassName($phpcsFile, $type, $class),
                ClassHelper::getFullyQualifiedName($phpcsFile, $class),
            ) === 0;
    }

    /**
     * Check whether every `return` in a method's own body is `return $this;`, and it has one. A call to the parent's
     * method of the same name is ignored, as it returns `$this` if the parent's does. A static method has no `$this`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the `function` keyword.
     * @return bool True if it does.
     */
    private static function alwaysReturnsThis(File $phpcsFile, int $function): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$function]['scope_opener'] ?? null;
        $name = strtolower((string) $phpcsFile->getDeclarationName($function));
        $hasThis = false;
        for ($i = (int) $opener; is_int($opener) && $i < $tokens[$function]['scope_closer']; $i++) {
            $code = $tokens[$i]['code'];
            if (isset(Tokens::OO_SCOPE_TOKENS[$code]) || in_array($code, [T_FUNCTION, T_CLOSURE], true)) {
                $i = $tokens[$i]['scope_closer'] ?? $i;
                continue;
            }

            if ($code === T_YIELD || $code === T_YIELD_FROM) {
                return false;
            }

            if ($code !== T_RETURN) {
                continue;
            }

            $end = (int) $phpcsFile->findNext([T_SEMICOLON, T_CLOSE_TAG], $i + 1);
            $text = '';
            for (
                $value = SlevomatTokenHelper::findNextEffective($phpcsFile, $i + 1);
                $value !== null && $value < $end;
            ) {
                $text .= $tokens[$value]['content'];
                $value = SlevomatTokenHelper::findNextEffective($phpcsFile, $value + 1);
            }

            if (str_starts_with(strtolower($text), "parent::{$name}(")) {
                continue;
            }

            if ($text !== '$this') {
                return false;
            }

            $hasThis = true;
        }

        return $hasThis;
    }
}
