<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Exception;
use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TraitUseHelper;
use Jumbo\Helpers\VariableScopeHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPCSUtils\Utils\FunctionDeclarations;
use PHPCSUtils\Utils\ObjectDeclarations;
use PHPCSUtils\Utils\Scopes;
use SlevomatCodingStandard\Helpers\UseStatementHelper;

/**
 * Checks a member's modifiers: a visibility on every method, property and constant, and the modifiers its class allows
 * or needs.
 *
 * The visibility checks are PER rules:
 * - MissingMethodVisibility: section 4.4 says "Visibility MUST be declared on all methods". It replaces
 *   Squiz.Scope.MethodScope, from PSR-12, which reports the same, with the same message, but has no fix.
 * - MissingPropertyVisibility: section 4.3 says "Visibility MUST be declared on all properties". This covers a promoted
 *   constructor parameter too, which PHP makes public, such as `readonly int $a`. A set-visibility alone, as in
 *   `private(set) int $a`, counts, as section 4.3 says the public get-visibility MAY then be left out.
 * - VarUsed: section 4.3 says "The var keyword MUST NOT be used to declare a property". The fix replaces it with
 *   `public`.
 * - MissingConstantVisibility: section 4.3 says "Visibility MUST be declared on all constants". This covers a constant
 *   in a class, interface, trait, or enum. An enum case and a global constant can't have one. It replaces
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
 *
 * PER Coding Style 3.1 has no rules for the others, so they're extra rules. All are fixed:
 * - ProtectedToPrivate: a `protected` property, method, constant or set visibility, in a final class that neither
 *   extends a class nor uses a trait is made `private`, as nothing else can see it. From php-cs-fixer's
 *   `protected_to_private`.
 * - StaticPrivateMethod: a private method whose body never uses `$this` is made static, and its `$this->name()` calls
 *   in the class become `self::name()`. From php-cs-fixer's `static_private_method`. The method is left alone if it
 *   calls a method of the class that isn't static, or one the sniff can't see, uses `parent::`, a closure that isn't
 *   static, `get_class()` with no argument, or `include`, `require`, or `eval()`, whose code can use `$this`. A method
 *   that calls another that's made static qualifies on the next phpcbf pass. A magic method is never made static, and a
 *   trait's methods aren't checked.
 * - UnnecessaryFinal: a warning for `final` on a method, constant or property of a final class, or in its trait
 *   aliases, where it has no effect, as nothing can extend the class. The fix removes it. A trait alias that's only
 *   `as final;` is reported but not fixed, as `as` needs something after it. It replaces
 *   Generic.CodeAnalysis.UnnecessaryFinalModifier, which has no fix.
 */
class MemberModifiersSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING_METHOD_VISIBILITY = 'MissingMethodVisibility';
    public const string CODE_MISSING_PROPERTY_VISIBILITY = 'MissingPropertyVisibility';
    public const string CODE_VAR_USED = 'VarUsed';
    public const string CODE_MISSING_CONSTANT_VISIBILITY = 'MissingConstantVisibility';
    public const string CODE_ENUM_PROTECTED = 'EnumProtected';
    public const string CODE_PROTECTED_TO_PRIVATE = 'ProtectedToPrivate';
    public const string CODE_STATIC_PRIVATE_METHOD = 'StaticPrivateMethod';
    public const string CODE_UNNECESSARY_FINAL = 'UnnecessaryFinal';

    /**
     * The modifiers that go before the visibility, as section 4.6 orders them.
     */
    private const array INHERITANCE_MODIFIERS = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL];

    /**
     * The modifiers, other than a visibility, that a member can have.
     */
    private const array OTHER_MODIFIERS = [
        T_ABSTRACT => T_ABSTRACT,
        T_FINAL => T_FINAL,
        T_READONLY => T_READONLY,
        T_STATIC => T_STATIC,
    ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_CONST, T_VARIABLE, T_CLASS, T_ANON_CLASS, T_ENUM];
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
            T_VARIABLE => self::checkProperty($phpcsFile, $stackPtr),
            default => self::checkClass($phpcsFile, $stackPtr),
        };
    }

    /**
     * Check the modifiers of a class's members against what the class allows or needs.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `class`, `enum`, or anonymous class keyword.
     */
    private static function checkClass(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if (!isset($tokens[$stackPtr]['scope_opener'], $tokens[$stackPtr]['scope_closer'])) {
            return;
        }

        self::checkStaticMethods($phpcsFile, $stackPtr, ObjectDeclarations::getDeclaredMethods($phpcsFile, $stackPtr));

        // Nothing else can see a member of a final class with no parent. An enum's are checked by
        // checkEnumProtected(), as section 9 requires it there.
        $code = $tokens[$stackPtr]['code'];
        $isFinal = $code === T_CLASS && ObjectDeclarations::getClassProperties($phpcsFile, $stackPtr)['is_final'];
        if ($isFinal) {
            self::checkFinal($phpcsFile, $stackPtr);
        }

        $isFinalWithoutParent = $isFinal && ObjectDeclarations::findExtendedClassName($phpcsFile, $stackPtr) === false;
        if ($isFinalWithoutParent) {
            self::checkProtected($phpcsFile, $stackPtr);
        }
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
            self::addPublic(
                $phpcsFile,
                $stackPtr,
                $error,
                self::CODE_MISSING_METHOD_VISIBILITY,
                [$name],
                $modifiers,
                $stackPtr,
            );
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
            self::addPublic(
                $phpcsFile,
                $stackPtr,
                $error,
                self::CODE_MISSING_CONSTANT_VISIBILITY,
                $data,
                $modifiers,
                $stackPtr,
            );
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
            self::addPublic(
                $phpcsFile,
                $stackPtr,
                $error,
                self::CODE_MISSING_PROPERTY_VISIBILITY,
                $data,
                $modifiers,
                null,
            );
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
        self::addPublic($phpcsFile, $stackPtr, $error, self::CODE_MISSING_PROPERTY_VISIBILITY, $data, $modifiers, null);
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

    /**
     * Report each `final` in a final class, as nothing can extend it, and fix it by removing the `final`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the `class` keyword.
     */
    private static function checkFinal(File $phpcsFile, int $classPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $tokens[$classPtr]['scope_opener']; $i < $tokens[$classPtr]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] !== T_FINAL || self::findClass($tokens[$i]) !== $classPtr) {
                continue;
            }

            // A trait alias of only `as final;` would be left as `as ;`.
            $error = 'A member of a final class doesn\'t need to be final';
            $next = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, null, true);
            if ($tokens[$next]['code'] === T_SEMICOLON) {
                $phpcsFile->addWarning($error, $i, self::CODE_UNNECESSARY_FINAL);
                continue;
            }

            if (!$phpcsFile->addFixableWarning($error, $i, self::CODE_UNNECESSARY_FINAL)) {
                continue;
            }

            // Without a modifier, a property isn't valid, and a promoted parameter isn't a property.
            if (self::isOnlyModifierOfProperty($phpcsFile, $i, $next)) {
                $phpcsFile->fixer->replaceToken($i, 'public');
                continue;
            }

            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($i, '');
            if ($tokens[$i + 1]['code'] === T_WHITESPACE) {
                $phpcsFile->fixer->replaceToken($i + 1, '');
            }

            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check whether a `final` is the only modifier of a property or a promoted constructor parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $final The position of the `final`.
     * @param int $next The position of the code after it.
     * @return bool True if it is.
     */
    private static function isOnlyModifierOfProperty(File $phpcsFile, int $final, int $next): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $final - 1, null, true);
        $modifiers = Tokens::SCOPE_MODIFIERS + [T_READONLY => T_READONLY, T_STATIC => T_STATIC, T_AS => T_AS];
        $others = $modifiers + [T_ABSTRACT => T_ABSTRACT, T_FUNCTION => T_FUNCTION, T_CONST => T_CONST];

        return !isset($modifiers[$tokens[$previous]['code']]) && !isset($others[$tokens[$next]['code']]);
    }

    /**
     * Report each `protected` member of a final class that uses no trait, and fix it to `private`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the `class` keyword.
     */
    private static function checkProtected(File $phpcsFile, int $classPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $members = [];
        for ($i = $tokens[$classPtr]['scope_opener']; $i < $tokens[$classPtr]['scope_closer']; $i++) {
            if (self::findClass($tokens[$i]) !== $classPtr) {
                continue;
            }

            if ($tokens[$i]['code'] === T_USE && UseStatementHelper::isTraitUse($phpcsFile, $i)) {
                return;
            }

            if (in_array($tokens[$i]['code'], [T_PROTECTED, T_PROTECTED_SET], true)) {
                $members[] = $i;
            }
        }

        foreach ($members as $ptr) {
            $isSet = $tokens[$ptr]['code'] === T_PROTECTED_SET;
            $error = 'A member of a final class that uses no trait, with no parent, must be private, not protected';
            if ($phpcsFile->addFixableError($error, $ptr, self::CODE_PROTECTED_TO_PRIVATE)) {
                $phpcsFile->fixer->replaceToken($ptr, $isSet ? 'private(set)' : 'private');
            }
        }
    }

    /**
     * Report each private method that doesn't use `$this` and isn't static, and fix it. A class that uses a trait is
     * skipped, as the trait may require the method to be an instance method.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the class's keyword.
     * @param array<string, int> $methods The class's methods, by name.
     */
    private static function checkStaticMethods(File $phpcsFile, int $classPtr, array $methods): void
    {
        if (TraitUseHelper::findTraitUses($phpcsFile, $classPtr) !== []) {
            return;
        }

        $statics = [];
        foreach ($methods as $name => $functionPtr) {
            $statics[strtolower($name)] = FunctionDeclarations::getProperties(
                $phpcsFile,
                $functionPtr,
            )['is_static'] === true;
        }

        foreach ($methods as $name => $functionPtr) {
            $properties = FunctionDeclarations::getProperties($phpcsFile, $functionPtr);
            if (
                $properties['scope'] !== 'private' || $properties['is_static'] || !$properties['has_body']
                || str_starts_with($name, '__') || !self::canBeStatic($phpcsFile, $classPtr, $functionPtr, $statics)
            ) {
                continue;
            }

            $error = 'Private method %s() doesn\'t use $this, so it must be static';
            if ($phpcsFile->addFixableError($error, $functionPtr, self::CODE_STATIC_PRIVATE_METHOD, [$name])) {
                self::fixStaticMethod($phpcsFile, $classPtr, $functionPtr, strtolower($name));
            }
        }
    }

    /**
     * Check whether a method's body can be static: it doesn't use `$this`, `parent::`, a closure that isn't static, or
     * `get_class()` with no argument, calls only static methods of the class with `self::` or `static::`, and doesn't
     * call a method by a class's name that could be its parent's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the class's keyword.
     * @param int $functionPtr The position of the method's `function` keyword.
     * @param array<string, bool> $statics Whether each of the class's methods is static, by lower-case name.
     * @return bool True if it can.
     */
    private static function canBeStatic(File $phpcsFile, int $classPtr, int $functionPtr, array $statics): bool
    {
        $tokens = $phpcsFile->getTokens();
        $isClass = in_array($tokens[$classPtr]['code'], [T_CLASS, T_ANON_CLASS], true);
        $className = $tokens[$classPtr]['code'] === T_ANON_CLASS
            ? ''
            : strtolower((string) ObjectDeclarations::getName($phpcsFile, $classPtr));

        // A trait's method may be used in a class with a parent.
        $canHaveParent = $tokens[$classPtr]['code'] === T_TRAIT
            || ($isClass && ObjectDeclarations::findExtendedClassName($phpcsFile, $classPtr) !== false);
        for ($i = $tokens[$functionPtr]['scope_opener']; $i < $tokens[$functionPtr]['scope_closer']; $i++) {
            $code = $tokens[$i]['code'];
            $content = $tokens[$i]['content'];
            $isString = in_array($code, [T_DOUBLE_QUOTED_STRING, T_HEREDOC], true);
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
            $isBoundClosure = in_array($code, [T_CLOSURE, T_FN], true)
                && ($previous === false || $tokens[$previous]['code'] !== T_STATIC);
            if (
                $code === T_PARENT || $isBoundClosure || ($code === T_VARIABLE && $content === '$this')
                || VariableScopeHelper::runsCode($phpcsFile, $i) || ($isString && str_contains($content, '$this'))
                || (FunctionCallHelper::globalFunctionName($phpcsFile, $i) === 'get_class'
                    && FunctionCallHelper::arguments($phpcsFile, $i) === [])
            ) {
                return false;
            }

            $isSelf = in_array($code, [T_SELF, T_STATIC], true);
            $isName = isset(Tokens::NAME_TOKENS[$code]);
            $isOwnName = $isName && strtolower(basename(strtr($content, '\\', '/'))) === $className;
            if (($isSelf || $isOwnName) && !self::callsStaticMethod($phpcsFile, $i, $statics)) {
                return false;
            }

            if ($isName && $canHaveParent && !self::callsStaticMethod($phpcsFile, $i, [])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check that a `self::`, `static::`, or `Name::` is no call, or a call to a static method declared in the class. A
     * call to a method whose name isn't known, as in `self::$name()`, isn't one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the keyword or name.
     * @param array<string, bool> $statics Whether each of the class's methods is static, by lower-case name.
     * @return bool True if it is.
     */
    private static function callsStaticMethod(File $phpcsFile, int $ptr, array $statics): bool
    {
        $tokens = $phpcsFile->getTokens();
        $operator = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $ptr + 1, null, true);
        $name = $operator === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $operator + 1, null, true);
        if ($name === false || $tokens[$operator]['code'] !== T_DOUBLE_COLON) {
            return true;
        }

        // The name may be in braces, as in `self::{$name}()`.
        $nameEnd = $tokens[$name]['bracket_closer'] ?? $name;
        $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $nameEnd + 1, null, true);
        if ($opener === false || $tokens[$opener]['code'] !== T_OPEN_PARENTHESIS) {
            return true;
        }

        return $statics[strtolower($tokens[$name]['content'])] ?? false;
    }

    /**
     * Make a method static, and change its `$this->name()` calls in the class to `self::name()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the class's keyword.
     * @param int $functionPtr The position of the method's `function` keyword.
     * @param string $name The method's lower-case name.
     */
    private static function fixStaticMethod(File $phpcsFile, int $classPtr, int $functionPtr, string $name): void
    {
        $tokens = $phpcsFile->getTokens();
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($functionPtr, 'static ');
        for ($i = $tokens[$classPtr]['scope_opener']; $i < $tokens[$classPtr]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] !== T_VARIABLE || $tokens[$i]['content'] !== '$this') {
                continue;
            }

            $operator = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, null, true);
            $method = $operator === false
                ? false
                : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $operator + 1, null, true);
            $opener = $method === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $method + 1, null, true);
            if (
                $opener !== false && self::findClass($tokens[$i]) === $classPtr
                && $tokens[$operator]['code'] === T_OBJECT_OPERATOR && strtolower($tokens[$method]['content']) === $name
                && $tokens[$opener]['code'] === T_OPEN_PARENTHESIS
            ) {
                $phpcsFile->fixer->replaceToken($i, 'self');
                $phpcsFile->fixer->replaceToken($operator, '::');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the class, interface, trait or enum a token is directly in, not counting one nested in it.
     *
     * @param array<string, mixed> $token The token.
     * @return ?int The position of its keyword, or null if it isn't in one.
     */
    private static function findClass(array $token): ?int
    {
        $conditions = $token['conditions'] ?? [];
        $classPtr = null;
        foreach (is_array($conditions) ? $conditions : [] as $ptr => $code) {
            if ((is_int($code) || is_string($code)) && isset(Tokens::OO_SCOPE_TOKENS[$code])) {
                $classPtr = $ptr;
            }
        }

        return is_int($classPtr) ? $classPtr : null;
    }
}
