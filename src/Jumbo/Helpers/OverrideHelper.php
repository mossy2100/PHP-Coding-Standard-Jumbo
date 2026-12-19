<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Conditions;

/**
 * Tells whether a class member may override another, or be overridden, in a class that may be in another file.
 *
 * PHP requires an override to be compatible with what it overrides, so a fix that adds a native type to one of them
 * alone can be a fatal error. The class it's compatible with may be in another file, or another package, so only the
 * declarations can say whether there may be one.
 */
final class OverrideHelper
{
    /**
     * Check whether a method may override another: it isn't private or a constructor, and it's in a trait, or in a
     * class, interface, or enum that extends, implements, or uses another.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the `function` keyword.
     * @return bool True if it may.
     */
    public static function mayOverride(File $phpcsFile, int $functionPtr): bool
    {
        $container = self::findContainer($phpcsFile, $functionPtr);
        if ($container === null || $phpcsFile->getMethodProperties($functionPtr)['scope'] === 'private') {
            return false;
        }

        $name = strtolower((string) $phpcsFile->getDeclarationName($functionPtr));

        return $name !== '__construct'
            && ($phpcsFile->getTokens()[$container]['code'] === T_TRAIT || self::hasParent($phpcsFile, $container));
    }

    /**
     * Check whether a method may be overridden: it isn't private or final, and it's in an interface, a trait, or a
     * class that isn't final. An enum or an anonymous class can't be extended.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the `function` keyword.
     * @return bool True if it may.
     */
    public static function mayBeOverridden(File $phpcsFile, int $functionPtr): bool
    {
        $container = self::findContainer($phpcsFile, $functionPtr);
        $properties = $phpcsFile->getMethodProperties($functionPtr);

        return $container !== null && $properties['scope'] !== 'private' && !$properties['is_final']
            && self::canBeExtended($phpcsFile, $container);
    }

    /**
     * Check whether a class, interface, trait, or enum extends, implements, or uses another.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $container The position of its keyword.
     * @return bool True if it does.
     */
    public static function hasParent(File $phpcsFile, int $container): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$container]['scope_opener'] ?? null;
        if ($opener === null) {
            return false;
        }

        if ($phpcsFile->findNext([T_EXTENDS, T_IMPLEMENTS], $container, $opener) !== false) {
            return true;
        }

        $level = $tokens[$container]['level'] + 1;
        for ($i = $opener + 1; $i < $tokens[$container]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] === T_USE && $tokens[$i]['level'] === $level) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether another class can extend or use one: it's an interface, a trait, or a class that isn't final.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $container The position of its keyword.
     * @return bool True if it can.
     */
    public static function canBeExtended(File $phpcsFile, int $container): bool
    {
        return match ($phpcsFile->getTokens()[$container]['code']) {
            T_INTERFACE, T_TRAIT => true,
            T_CLASS => !$phpcsFile->getClassProperties($container)['is_final'],
            default => false,
        };
    }

    /**
     * Find the class, interface, trait, or enum that a method is declared in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the `function` keyword.
     * @return ?int Its position, or null if it's a function, not a method.
     */
    private static function findContainer(File $phpcsFile, int $functionPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$functionPtr]['code'] !== T_FUNCTION) {
            return null;
        }

        $container = Conditions::getLastCondition($phpcsFile, $functionPtr);
        $isMethod = $container !== false && isset(Tokens::OO_SCOPE_TOKENS[$tokens[$container]['code']]);

        return $isMethod ? $container : null;
    }
}
