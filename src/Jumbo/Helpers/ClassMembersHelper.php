<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\ObjectDeclarations;
use PHPCSUtils\Utils\Scopes;
use Throwable;

/**
 * Helper class for the members of a class, interface, trait or enum, and those it inherits from the classes, interfaces
 * and traits declared in the same file. It also tells a property's variable from any other.
 */
class ClassMembersHelper
{
    /**
     * Tokens that can come directly before a property's variable: modifiers and type declaration tokens.
     *
     * @var array<int|string, true>
     */
    private const array PROPERTY_PREFIX_TOKENS = [
        T_PUBLIC => true,
        T_PROTECTED => true,
        T_PRIVATE => true,
        T_STATIC => true,
        T_READONLY => true,
        T_VAR => true,
        T_STRING => true,
        T_ARRAY => true,
        T_CALLABLE => true,
        T_SELF => true,
        T_PARENT => true,
        T_NULLABLE => true,
        T_TYPE_UNION => true,
        T_TYPE_INTERSECTION => true,
        T_TYPE_CLOSE_PARENTHESIS => true,
        T_NS_SEPARATOR => true,
        T_NAME_FULLY_QUALIFIED => true,
        T_NAME_QUALIFIED => true,
        T_NAME_RELATIVE => true,
        T_FALSE => true,
        T_TRUE => true,
        T_NULL => true,
        T_PUBLIC_SET => true,
        T_PROTECTED_SET => true,
        T_PRIVATE_SET => true,
    ];

    /**
     * Modifiers that make a constructor parameter a promoted property. PHP 8.5 promotes a `final` parameter too.
     *
     * @var list<int|string>
     */
    private const array PROMOTION_MODIFIERS = [
        T_PUBLIC,
        T_PROTECTED,
        T_PRIVATE,
        T_READONLY,
        T_FINAL,
        T_PUBLIC_SET,
        T_PROTECTED_SET,
        T_PRIVATE_SET,
    ];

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
    private static function findRelatedClasses(File $phpcsFile, int $classPtr): array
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

    /**
     * Check whether a token is the variable of a property declaration or a promoted constructor parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token to check.
     * @return bool True if the token is a property's variable.
     */
    public static function isPropertyVariable(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();

        if ($tokens[$stackPtr]['code'] !== T_VARIABLE) {
            return false;
        }

        // Must be directly inside a class, trait or interface, not in a method body.
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, Tokens::OO_SCOPE_TOKENS) === false) {
            return false;
        }

        // In a parameter list, only a promoted constructor parameter is a property. Without this check, a typed method
        // parameter would match, and the forward scan could reach an unrelated brace such as a closure's.
        if (self::isInOwnParentheses($phpcsFile, $stackPtr) && !self::isPromotedParameter($phpcsFile, $stackPtr)) {
            return false;
        }

        $prev = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        return $prev !== false && isset(self::PROPERTY_PREFIX_TOKENS[$tokens[$prev]['code']]);
    }

    /**
     * Check whether a variable is a promoted constructor parameter, i.e. whether it's in a parameter list, and its
     * declaration includes a visibility or readonly modifier.
     *
     * A property of an anonymous class that's an argument is inside the call's parentheses, but isn't a parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $varPtr The position of the T_VARIABLE token.
     * @return bool True if the variable is a promoted parameter.
     */
    public static function isPromotedParameter(File $phpcsFile, int $varPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $nestedParenthesis = $tokens[$varPtr]['nested_parenthesis'] ?? [];
        $opener = self::findInnerParenthesis($phpcsFile, $varPtr);
        if ($opener === null) {
            return false;
        }

        // Find the start of this parameter: the previous comma at the same nesting level, or the opening parenthesis.
        $start = $opener;
        for ($j = $varPtr - 1; $j > $opener; $j--) {
            if ($tokens[$j]['code'] === T_COMMA && ($tokens[$j]['nested_parenthesis'] ?? []) === $nestedParenthesis) {
                $start = $j;
                break;
            }
        }

        return $phpcsFile->findPrevious(self::PROMOTION_MODIFIERS, $varPtr - 1, $start) !== false;
    }

    /**
     * Check whether a token is in parentheses, not counting any around its class, such as those of a call that an
     * anonymous class is an argument of.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    public static function isInOwnParentheses(File $phpcsFile, int $stackPtr): bool
    {
        return self::findInnerParenthesis($phpcsFile, $stackPtr) !== null;
    }

    /**
     * Find the opening parenthesis of the innermost pair a token is in, not counting any around its class.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The position of the parenthesis, or null if there's none.
     */
    private static function findInnerParenthesis(File $phpcsFile, int $stackPtr): ?int
    {
        $opener = array_key_last($phpcsFile->getTokens()[$stackPtr]['nested_parenthesis'] ?? []);

        return is_int($opener) && $opener > self::findClassOpener($phpcsFile, $stackPtr) ? $opener : null;
    }

    /**
     * Find the opening brace of the innermost class, interface, trait, or enum a token is in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return int The position of the brace, or 0 if the token isn't in one.
     */
    public static function findClassOpener(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $class = null;
        foreach ($tokens[$stackPtr]['conditions'] ?? [] as $ptr => $code) {
            if (isset(Tokens::OO_SCOPE_TOKENS[$code])) {
                $class = $ptr;
            }
        }

        $opener = $class === null ? null : ($tokens[$class]['scope_opener'] ?? null);

        return is_int($opener) ? $opener : 0;
    }
}
