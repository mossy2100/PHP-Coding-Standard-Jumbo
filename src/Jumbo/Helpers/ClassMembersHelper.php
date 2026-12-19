<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHPCSUtils\Utils\ObjectDeclarations;
use Throwable;

/**
 * Helper class for the members of a class, interface, trait or enum, and those it inherits from the classes, interfaces
 * and traits declared in the same file.
 *
 * Used by Jumbo.Commenting.PhpDocTags for an `@see` to a member, and by Jumbo.Commenting.RequireDocBlock to tell a
 * method that overrides a parent's.
 */
class ClassMembersHelper
{
    /**
     * Find the members a class, interface, trait or enum inherits: those of its parent, interfaces and traits declared
     * in the same file, not its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the declaration.
     * @return array{methods: list<string>, constants: list<string>, properties: list<string>} The members, as for
     *     findMembers().
     */
    public static function findInheritedMembers(File $phpcsFile, int $classPtr): array
    {
        $members = ['methods' => [], 'constants' => [], 'properties' => []];
        foreach (self::findRelatedClasses($phpcsFile, $classPtr) as $related) {
            foreach (self::findMembers($phpcsFile, $related, 1) as $kind => $names) {
                $members[$kind] = [...$members[$kind], ...$names];
            }
        }

        return $members;
    }

    /**
     * Find the members of a class, interface, trait or enum, with those of its parent, interfaces and traits declared
     * in the same file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the declaration.
     * @param int $depth How many parents deep this is, so a loop of parents ends.
     * @return array{methods: list<string>, constants: list<string>, properties: list<string>} The methods' names in
     *     lower case, and the constants' (and enum cases') and properties' names as written.
     */
    public static function findMembers(File $phpcsFile, int $classPtr, int $depth = 0): array
    {
        $constants = [
            ...ObjectDeclarations::getDeclaredConstants($phpcsFile, $classPtr),
            ...$phpcsFile->getTokens()[$classPtr]['code'] === T_ENUM
                ? ObjectDeclarations::getDeclaredEnumCases($phpcsFile, $classPtr)
                : [],
        ];
        // PHPCSUtils takes the variables in a property hook's body for properties.
        $properties = array_filter(
            ObjectDeclarations::getDeclaredProperties($phpcsFile, $classPtr),
            static fn(int $variable): bool => !PropertyHookHelper::isInsidePropertyHook($phpcsFile, $variable),
        );
        $members = [
            'methods' => array_map(
                strtolower(...),
                self::names(ObjectDeclarations::getDeclaredMethods($phpcsFile, $classPtr)),
            ),
            'constants' => self::names($constants),
            'properties' => array_map(static fn(string $name): string => substr($name, 1), self::names($properties)),
        ];
        if ($depth < 5) {
            foreach (self::findRelatedClasses($phpcsFile, $classPtr) as $related) {
                $relatedMembers = self::findMembers($phpcsFile, $related, $depth + 1);
                foreach ($relatedMembers as $kind => $names) {
                    $members[$kind] = [...$members[$kind], ...$names];
                }
            }
        }

        return $members;
    }

    /**
     * Get the names of a kind of member.
     *
     * @param array<string, int> $members The members' positions, by name.
     * @return list<string> The names.
     */
    private static function names(array $members): array
    {
        // PHP makes a key such as "1" an int, though no member can have that name.
        return array_map(strval(...), array_keys($members));
    }

    /**
     * Find the parent class, interfaces and traits of a class, interface, trait or enum that are declared in the same
     * file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the declaration.
     * @return list<int> The positions of their declarations.
     */
    public static function findRelatedClasses(File $phpcsFile, int $classPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        try {
            $parent = ObjectDeclarations::findExtendedClassName($phpcsFile, $classPtr);
            if (is_string($parent)) {
                $names[] = $parent;
            }
        } catch (Throwable) {
            // Not a class.
        }

        try {
            $interfaces = $tokens[$classPtr]['code'] === T_INTERFACE
                ? ObjectDeclarations::findExtendedInterfaceNames($phpcsFile, $classPtr)
                : ObjectDeclarations::findImplementedInterfaceNames($phpcsFile, $classPtr);
            $names = [...$names, ...(is_array($interfaces) ? $interfaces : [])];
        } catch (Throwable) {
            // Not a class, enum or interface.
        }

        $opener = $tokens[$classPtr]['scope_opener'] ?? null;
        $closer = $tokens[$classPtr]['scope_closer'] ?? null;
        for ($i = (int) $opener; is_int($closer) && $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_USE && $tokens[$i]['level'] === $tokens[$classPtr]['level'] + 1) {
                $end = $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], $i + 1);
                $text = $phpcsFile->getTokensAsString($i + 1, (int) $end - $i - 1);
                $names = [...$names, ...array_map(trim(...), explode(',', $text))];
            }
        }

        $related = [];
        foreach ($names as $name) {
            $short = ltrim((string) strrchr("\\{$name}", '\\'), '\\');
            $declaration = $phpcsFile->findNext([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], 0);
            while ($declaration !== false) {
                if (
                    $declaration !== $classPtr
                    && strcasecmp((string) ObjectDeclarations::getName($phpcsFile, $declaration), $short) === 0
                ) {
                    $related[] = $declaration;
                }

                $declaration = $phpcsFile->findNext([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], $declaration + 1);
            }
        }

        return $related;
    }
}
