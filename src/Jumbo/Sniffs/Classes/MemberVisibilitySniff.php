<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Exception;
use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPCSUtils\Utils\Scopes;

/**
 * Checks a member's visibility keyword: one on every method, property, and constant, no `var`, and `private`, not
 * `protected`, in an enum.
 *
 * Each check has its own code:
 * - MethodMissing: section 4.4 says "Visibility MUST be declared on all methods". It replaces Squiz.Scope.MethodScope,
 *   from PSR-12, which reports the same, with the same message, but has no fix.
 * - PropertyMissing: section 4.3 says "Visibility MUST be declared on all properties". This covers a promoted
 *   constructor parameter too, which PHP makes public, such as `readonly int $a`. A set-visibility alone, as in
 *   `private(set) int $a`, counts, as section 4.3 says the public get-visibility MAY then be left out.
 * - VarUsed: section 4.3 says "The var keyword MUST NOT be used to declare a property". The fix replaces it with
 *   `public`.
 * - ConstantMissing: section 4.3 says "Visibility MUST be declared on all constants". This covers a constant in a
 *   class, interface, trait, or enum. An enum case and a global constant can't have one. It replaces
 *   PSR12.Properties.ConstantVisibility, which only gives a warning, and has no fix.
 *   SlevomatCodingStandard.Classes.ClassConstantVisibility reports the same, with the same fix, but the check is kept
 *   here so one sniff covers every member's visibility.
 * - EnumProtected: section 9 says non-public methods and constants in an enum MUST use `private` instead of
 *   `protected`, as enums don't support inheritance. The fix swaps the keyword, which doesn't change behaviour, since
 *   nothing can extend an enum. It also removes `final` if present, as PHP warns that a private method can't be final,
 *   and rejects a final private constant.
 *
 * A missing visibility is fixed by adding `public`, which is PHP's default, after `final` or `abstract`, and before any
 * other modifier, as section 4.6 orders them. A property with no modifier at all is a parse error, so it isn't fixed.
 */
class MemberVisibilitySniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_METHOD_MISSING = 'MethodMissing';
    public const string CODE_PROPERTY_MISSING = 'PropertyMissing';
    public const string CODE_VAR_USED = 'VarUsed';
    public const string CODE_CONSTANT_MISSING = 'ConstantMissing';
    public const string CODE_ENUM_PROTECTED = 'EnumProtected';

    /**
     * The modifiers that go before the visibility, as section 4.6 orders them.
     */
    private const array INHERITANCE_MODIFIERS = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL];

    /**
     * The modifiers, other than a visibility, that a member can have.
     */
    private const array OTHER_MODIFIERS
        = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL, T_READONLY => T_READONLY, T_STATIC => T_STATIC];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_CONST, T_VARIABLE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        match ($phpcsFile->getTokens()[$stackPtr]['code']) {
            T_FUNCTION => self::checkMethod($phpcsFile, $stackPtr),
            T_CONST => self::checkConstant($phpcsFile, $stackPtr),
            default => self::checkProperty($phpcsFile, $stackPtr),
        };
    }

    /**
     * Check a method's visibility.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `function`.
     */
    private static function checkMethod(File $phpcsFile, int $stackPtr): void
    {
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, Tokens::OO_SCOPE_TOKENS) === false) {
            return;
        }

        $name = $phpcsFile->getDeclarationName($stackPtr);
        if ($name !== '' && !$phpcsFile->getMethodProperties($stackPtr)['scope_specified']) {
            $error = 'Visibility must be declared on method "%s"';
            $modifiers = self::findModifiers($phpcsFile, $stackPtr);
            self::addPublic($phpcsFile, $stackPtr, $error, self::CODE_METHOD_MISSING, [$name], $modifiers, $stackPtr);
        }

        self::checkEnumProtected($phpcsFile, $stackPtr);
    }

    /**
     * Check a constant's visibility.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `const`.
     */
    private static function checkConstant(File $phpcsFile, int $stackPtr): void
    {
        if (!Scopes::isOOConstant($phpcsFile, $stackPtr)) {
            return;
        }

        $constant = Constants::getProperties($phpcsFile, $stackPtr);
        if ($constant['scope_token'] === false) {
            $tokens = $phpcsFile->getTokens();
            $error = 'Visibility must be declared on constant "%s"';
            $data = [$tokens[$constant['name_token']]['content']];
            $modifiers = is_int($constant['final_token']) ? [$constant['final_token']] : [];
            self::addPublic($phpcsFile, $stackPtr, $error, self::CODE_CONSTANT_MISSING, $data, $modifiers, $stackPtr);
        }

        self::checkEnumProtected($phpcsFile, $stackPtr);
    }

    /**
     * Check a property's visibility, or a promoted constructor parameter's, and that it doesn't use `var`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     */
    private static function checkProperty(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $isInClass = Scopes::validDirectScope($phpcsFile, $stackPtr, Tokens::OO_SCOPE_TOKENS) !== false;
        if (!$isInClass || PropertyHookHelper::isInsidePropertyHook($phpcsFile, $stackPtr, true)) {
            return;
        }

        if (ClassMembersHelper::isPromotedParameter($phpcsFile, $stackPtr)) {
            self::checkPromoted($phpcsFile, $stackPtr);
            return;
        }

        // Any other variable in parentheses of the class's own is a parameter.
        if (ClassMembersHelper::isInOwnParentheses($phpcsFile, $stackPtr)) {
            return;
        }

        try {
            $property = $phpcsFile->getMemberProperties($stackPtr);
        } catch (Exception) {
            // A property in an enum is a parse error.
            return;
        }

        // Only the first property of a statement that declares several is checked, so nothing is reported twice.
        $find = Tokens::SCOPE_MODIFIERS + self::OTHER_MODIFIERS;
        $find += [T_VARIABLE => T_VARIABLE, T_VAR => T_VAR, T_SEMICOLON => T_SEMICOLON];
        $find[T_OPEN_CURLY_BRACKET] = T_OPEN_CURLY_BRACKET;
        $previous = $phpcsFile->findPrevious($find, $stackPtr - 1);
        if ($previous === false || $tokens[$previous]['code'] === T_VARIABLE) {
            return;
        }

        $data = [$tokens[$stackPtr]['content']];
        if ($tokens[$previous]['code'] === T_VAR) {
            $error = 'The var keyword must not be used to declare a property';
            if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_VAR_USED)) {
                $phpcsFile->fixer->replaceToken($previous, 'public');
            }

            return;
        }

        if ($property['scope_specified'] === false && $property['set_scope'] === false) {
            $start = ($property['type'] !== '') ? $property['type_token'] : $stackPtr;
            $error = 'Visibility must be declared on property "%s"';
            $modifiers = self::findModifiers($phpcsFile, $start);
            self::addPublic($phpcsFile, $stackPtr, $error, self::CODE_PROPERTY_MISSING, $data, $modifiers, null);
        }
    }

    /**
     * Check a promoted constructor parameter's visibility, such as `readonly int $a` or `final int $a`, which PHP makes
     * public.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the parameter's variable.
     */
    private static function checkPromoted(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = [];
        for ($i = $stackPtr - 1; $i > 0; $i--) {
            $code = $tokens[$i]['code'];
            if (in_array($code, [T_OPEN_PARENTHESIS, T_COMMA, T_ATTRIBUTE_END], true)) {
                break;
            }

            if (isset(Tokens::SCOPE_MODIFIERS[$code])) {
                return;
            }

            if (isset(self::OTHER_MODIFIERS[$code])) {
                $modifiers[] = $i;
            }
        }

        $error = 'Visibility must be declared on property "%s"';
        $data = [$tokens[$stackPtr]['content']];
        self::addPublic($phpcsFile, $stackPtr, $error, self::CODE_PROPERTY_MISSING, $data, $modifiers, null);
    }

    /**
     * Find a member's modifiers: the tokens before its keyword or type, and a property type's nullable `?`, back to the
     * end of the previous statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the member's keyword, or its type.
     * @return list<int> The positions of its modifiers, last first.
     */
    private static function findModifiers(File $phpcsFile, int $start): array
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = [];
        for ($i = $start - 1; $i > 0; $i--) {
            $code = $tokens[$i]['code'];
            if (isset(self::OTHER_MODIFIERS[$code])) {
                $modifiers[] = $i;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$code]) && $code !== T_NULLABLE) {
                break;
            }
        }

        return $modifiers;
    }

    /**
     * Report a missing visibility, fixed by adding `public` after the last `final` or `abstract`, or before the first
     * other modifier, or before the member's keyword if it has none. A property with no modifier isn't fixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position to report at.
     * @param string $error The message.
     * @param string $code The code.
     * @param list<string> $data The message's data.
     * @param list<int> $modifiers The positions of the member's modifiers, last first.
     * @param ?int $keyword The position of `function` or `const`, or null for a property.
     */
    private static function addPublic(
        File $phpcsFile,
        int $stackPtr,
        string $error,
        string $code,
        array $data,
        array $modifiers,
        ?int $keyword,
    ): void {
        if ($modifiers === [] && $keyword === null) {
            $phpcsFile->addError($error, $stackPtr, $code, $data);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, $code, $data)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        foreach ($modifiers as $modifier) {
            if (isset(self::INHERITANCE_MODIFIERS[$tokens[$modifier]['code']])) {
                $phpcsFile->fixer->addContent($modifier, ' public');
                return;
            }
        }

        $phpcsFile->fixer->addContentBefore(($modifiers === []) ? (int) $keyword : (int) end($modifiers), 'public ');
    }

    /**
     * Report a `protected` method or constant in an enum, and fix it to `private`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `function` or `const`.
     */
    private static function checkEnumProtected(File $phpcsFile, int $stackPtr): void
    {
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, T_ENUM) === false) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        [$protectedPtr, $finalPtr] = $tokens[$stackPtr]['code'] === T_CONST
            ? self::findConstantModifiers($phpcsFile, $stackPtr)
            : self::findMethodModifiers($phpcsFile, $stackPtr);
        if ($protectedPtr === null) {
            return;
        }

        $member = $tokens[$stackPtr]['code'] === T_CONST ? 'constant' : 'method';
        $fix = $phpcsFile->addFixableError(
            'A non-public %s in an enum must be private, not protected',
            $protectedPtr,
            self::CODE_ENUM_PROTECTED,
            [$member],
        );
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($protectedPtr, 'private');
        if ($finalPtr !== null) {
            $phpcsFile->fixer->replaceToken($finalPtr, '');
            if ($tokens[$finalPtr + 1]['code'] === T_WHITESPACE) {
                $phpcsFile->fixer->replaceToken($finalPtr + 1, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find a constant's `protected` and `final` keywords.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constPtr The position of `const`.
     * @return array{?int, ?int} The positions of `protected` and `final`, each null if it isn't there.
     */
    private static function findConstantModifiers(File $phpcsFile, int $constPtr): array
    {
        $constant = Constants::getProperties($phpcsFile, $constPtr);
        $scopePtr = $constant['scope_token'];
        $finalPtr = $constant['final_token'];

        return [
            $constant['scope'] === 'protected' && is_int($scopePtr) ? $scopePtr : null,
            is_int($finalPtr) ? $finalPtr : null,
        ];
    }

    /**
     * Find a method's `protected` and `final` keywords. They're among its modifiers, after the previous member or the
     * enum's opening brace. PHPCSUtils gives a method's visibility, but not where its keyword is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of `function`.
     * @return array{?int, ?int} The positions of `protected` and `final`, each null if it isn't there.
     */
    private static function findMethodModifiers(File $phpcsFile, int $functionPtr): array
    {
        $found = $phpcsFile->findPrevious(
            [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_ATTRIBUTE_END],
            $functionPtr - 1,
        );
        $start = $found === false ? null : $found;
        $protectedPtr = $phpcsFile->findPrevious(T_PROTECTED, $functionPtr - 1, $start);
        $finalPtr = $phpcsFile->findPrevious(T_FINAL, $functionPtr - 1, $start);

        return [$protectedPtr === false ? null : $protectedPtr, $finalPtr === false ? null : $finalPtr];
    }
}
