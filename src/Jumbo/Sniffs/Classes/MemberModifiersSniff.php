<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\TraitUseHelper;
use Jumbo\Helpers\VariableScopeHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\FunctionDeclarations;
use PHPCSUtils\Utils\ObjectDeclarations;
use SlevomatCodingStandard\Helpers\UseStatementHelper;

/**
 * Checks a member's modifiers against what its class allows or needs: `private`, not `protected`, where nothing else
 * can see the member, `static` for a private method that doesn't use `$this`, and no `final` in a final class.
 *
 * PER Coding Style 3.1 has no rules for these, so this is an extra rule. All are fixed:
 * - ProtectedToPrivate: a `protected` property, method, constant or set visibility, in a final class that neither
 *   extends a class nor uses a trait, or an enum that uses no trait, is made `private`, as nothing else can see it.
 *   From php-cs-fixer's `protected_to_private`.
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
    public const string CODE_PROTECTED_TO_PRIVATE = 'ProtectedToPrivate';
    public const string CODE_STATIC_PRIVATE_METHOD = 'StaticPrivateMethod';
    public const string CODE_UNNECESSARY_FINAL = 'UnnecessaryFinal';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_ANON_CLASS, T_ENUM];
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
        if (!isset($tokens[$stackPtr]['scope_opener'], $tokens[$stackPtr]['scope_closer'])) {
            return;
        }

        self::checkStaticMethods($phpcsFile, $stackPtr, ObjectDeclarations::getDeclaredMethods($phpcsFile, $stackPtr));

        // Nothing else can see a member of an enum, or of a final class with no parent.
        $code = $tokens[$stackPtr]['code'];
        $isFinal = $code === T_CLASS && ObjectDeclarations::getClassProperties($phpcsFile, $stackPtr)['is_final'];
        if ($isFinal) {
            self::checkFinal($phpcsFile, $stackPtr);
        }

        $isFinalWithoutParent = $isFinal && ObjectDeclarations::findExtendedClassName($phpcsFile, $stackPtr) === false;
        if ($isFinalWithoutParent || $code === T_ENUM) {
            self::checkProtected($phpcsFile, $stackPtr);
        }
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
     * Report each `protected` member of a final class or an enum that uses no trait, and fix it to `private`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the `class` or `enum` keyword.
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
            $error = 'A member of a final class or an enum that uses no trait, with no parent, must be private, not '
                . 'protected';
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
            $method
                = $operator === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $operator + 1, null, true);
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
