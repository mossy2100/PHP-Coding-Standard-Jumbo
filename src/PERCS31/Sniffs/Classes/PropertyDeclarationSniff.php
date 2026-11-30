<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Classes;

use Exception;
use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\AbstractScopeSniff;
use PHP_CodeSniffer\Sniffs\AbstractVariableSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Verifies that properties are declared correctly: no leading underscore, no var keyword, a visibility, and one space
 * between the type and the name.
 *
 * Section 4.3 says "Visibility MUST be declared on all properties", "The var keyword MUST NOT be used to declare a
 * property", "There MUST be a space between type declaration and property name", and "Property names MUST NOT be
 * prefixed with a single underscore to indicate protected or private visibility".
 *
 * It replaces PSR2.Classes.PropertyDeclaration, and differs from it in these ways:
 * - It skips a variable in a PHP 8.4 property hook's body, such as `$value`, which PSR2's reads as a property.
 * - It checks a promoted constructor parameter for a visibility, which PSR2's doesn't.
 * - It reports a leading underscore as LeadingUnderscore, an error, as section 4.3 says MUST NOT, on every property,
 *   including a promoted one. A double underscore, as in `$__a`, is allowed, as the rule is about a single one, and
 *   PSR2.Methods.MethodDeclaration reads the same rule that way for methods. PSR2's Underscore warning can't skip
 *   it.
 * - It fixes VarUsed, by replacing `var` with `public`, and ScopeMissing, by adding `public`, which is PHP's default.
 *   The `public` goes after `final` or `abstract`, and before any other modifier, as section 4.6 orders them. A
 *   property with no modifier at all is a parse error, so it isn't fixed.
 * - It leaves out PSR2's checks that Slevomat sniffs make: modifier order, by
 *   SlevomatCodingStandard.Classes.PropertyDeclaration, and several properties in one statement, by
 *   SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition. PSR2's check for the second also read a hook
 *   list as a second property, so it reported every property with hooks.
 *
 * `get` before `set` in a property's hooks is checked by PERCS31.Classes.PropertyHooks. A set-visibility alone, as in
 * `private(set) int $a`, counts as a visibility, as section 4.3 says the public get-visibility MAY then be left out.
 */
class PropertyDeclarationSniff extends AbstractVariableSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_LEADING_UNDERSCORE = 'LeadingUnderscore';
    public const string CODE_SCOPE_MISSING = 'ScopeMissing';
    public const string CODE_SPACING_AFTER_TYPE = 'SpacingAfterType';
    public const string CODE_VAR_USED = 'VarUsed';

    /**
     * The modifiers that go before the visibility, as section 4.6 orders them.
     */
    private const array INHERITANCE_MODIFIERS = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL];

    /**
     * The modifiers, other than a visibility, that a property can have.
     */
    private const array OTHER_MODIFIERS
        = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL, T_READONLY => T_READONLY, T_STATIC => T_STATIC];

    /**
     * Listens for variables in a class, interface, trait or enum, but not outside one.
     */
    public function __construct()
    {
        AbstractScopeSniff::__construct(Tokens::OO_SCOPE_TOKENS, [T_VARIABLE], false);
    }

    /**
     * Processes a property declared in the class's body.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processMemberVar(File $phpcsFile, int $stackPtr): void
    {
        // If this variable is inside a property hook body, skip it.
        if (PropertyHookHelper::isInsidePropertyHook($phpcsFile, $stackPtr)) {
            return;
        }

        try {
            $propertyInfo = $phpcsFile->getMemberProperties($stackPtr);
        } catch (Exception) {
            // A property in an enum is a parse error.
            return;
        }

        $tokens = $phpcsFile->getTokens();

        // Only the first property of a statement that declares several is checked, so nothing is reported twice.
        $find = Tokens::SCOPE_MODIFIERS + self::OTHER_MODIFIERS;
        $find += [T_VARIABLE => T_VARIABLE, T_VAR => T_VAR, T_SEMICOLON => T_SEMICOLON];
        $find[T_OPEN_CURLY_BRACKET] = T_OPEN_CURLY_BRACKET;
        $prev = $phpcsFile->findPrevious($find, ($stackPtr - 1));
        if ($prev === false || $tokens[$prev]['code'] === T_VARIABLE) {
            return;
        }

        $varPtr = ($tokens[$prev]['code'] === T_VAR) ? $prev : null;
        if ($varPtr !== null) {
            $error = 'The var keyword must not be used to declare a property';
            if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_VAR_USED)) {
                $phpcsFile->fixer->replaceToken($varPtr, 'public');
            }
        }

        if ($propertyInfo['type'] !== '') {
            self::checkSpacingAfterType($phpcsFile, $propertyInfo['type_end_token']);
        }

        if ($propertyInfo['scope_specified'] === false && $propertyInfo['set_scope'] === false) {
            $start = ($propertyInfo['type'] !== '') ? $propertyInfo['type_token'] : $stackPtr;
            self::reportScopeMissing($phpcsFile, $stackPtr, $varPtr, $start);
        }

        self::checkUnderscore($phpcsFile, $stackPtr, $tokens);
    }

    /**
     * Processes normal variables, which include promoted constructor parameters.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processVariable(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // A promoted constructor parameter is a property, so it gets the underscore and visibility checks.
        if (
            isset($tokens[$stackPtr]['nested_parenthesis'])
            && PropertyHookHelper::isPropertyVariable($phpcsFile, $stackPtr)
        ) {
            self::checkUnderscore($phpcsFile, $stackPtr, $tokens);
            self::checkPromotedVisibility($phpcsFile, $stackPtr);
        }
    }

    /**
     * Variables in double-quoted strings aren't properties, so there's nothing to check.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processVariableInString(File $phpcsFile, int $stackPtr): void {}

    /**
     * Check a property's name for a single leading underscore, which PER Coding Style 3.1 disallows.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the property token.
     * @param array<int, array<string, mixed>> $tokens The token stack.
     */
    private static function checkUnderscore(File $phpcsFile, int $stackPtr, array $tokens): void
    {
        $content = $tokens[$stackPtr]['content'];
        assert(is_string($content));
        if (str_starts_with($content, '$_') && !str_starts_with($content, '$__')) {
            $error = 'Property name "%s" must not be prefixed with an underscore to indicate visibility';
            $phpcsFile->addError($error, $stackPtr, self::CODE_LEADING_UNDERSCORE, [$content]);
        }
    }

    /**
     * Check for one space between a property's type and its name. A line break is fixed, but a comment there isn't.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $typeEnd The position of the type's last token.
     */
    private static function checkSpacingAfterType(File $phpcsFile, int $typeEnd): void
    {
        $tokens = $phpcsFile->getTokens();
        $error = 'There must be 1 space after the property type declaration; %s found';
        if ($tokens[$typeEnd + 1]['code'] !== T_WHITESPACE) {
            if ($phpcsFile->addFixableError($error, $typeEnd, self::CODE_SPACING_AFTER_TYPE, ['0'])) {
                $phpcsFile->fixer->addContent($typeEnd, ' ');
            }

            return;
        }

        if ($tokens[$typeEnd + 1]['content'] === ' ') {
            return;
        }

        $next = (int) $phpcsFile->findNext(T_WHITESPACE, ($typeEnd + 1), null, true);
        $found = ($tokens[$next]['line'] !== $tokens[$typeEnd]['line']) ? 'newline' : $tokens[$typeEnd + 1]['length'];
        $nextCode = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($typeEnd + 1), null, true);
        if ($nextCode !== $next) {
            $phpcsFile->addError($error, $typeEnd, self::CODE_SPACING_AFTER_TYPE, [$found]);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $typeEnd, self::CODE_SPACING_AFTER_TYPE, [$found])) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = ($typeEnd + 1); $i < $next; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->addContent($typeEnd, ' ');
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a property with no visibility, and fix it by adding `public`. A `var` keyword is replaced instead, as
     * VarUsed does, so the two fixes agree.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the property's variable.
     * @param ?int $varPtr The position of its `var` keyword, if it has one.
     * @param int $start The position of its type, or of its variable if it has no type.
     */
    private static function reportScopeMissing(File $phpcsFile, int $stackPtr, ?int $varPtr, int $start): void
    {
        $tokens = $phpcsFile->getTokens();
        $error = 'Visibility must be declared on property "%s"';
        $data = [$tokens[$stackPtr]['content']];
        if ($varPtr !== null) {
            if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_SCOPE_MISSING, $data)) {
                $phpcsFile->fixer->replaceToken($varPtr, 'public');
            }

            return;
        }

        // The modifiers are the tokens before the type, and its nullable ?, back to the end of the previous statement.
        $modifiers = [];
        for ($i = ($start - 1); $i > 0; $i--) {
            if (isset(self::OTHER_MODIFIERS[$tokens[$i]['code']])) {
                $modifiers[] = $i;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']]) && $tokens[$i]['code'] !== T_NULLABLE) {
                break;
            }
        }

        self::addPublic($phpcsFile, $stackPtr, $error, $data, $modifiers);
    }

    /**
     * Report a promoted constructor parameter with no visibility, such as `readonly int $a` or `final int $a`, which
     * PHP makes public, and fix it by adding `public`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the parameter's variable.
     */
    private static function checkPromotedVisibility(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = [];
        for ($i = ($stackPtr - 1); $i > 0; $i--) {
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
        self::addPublic($phpcsFile, $stackPtr, $error, [$tokens[$stackPtr]['content']], $modifiers);
    }

    /**
     * Report a missing visibility, fixed by adding `public` after the last `final` or `abstract`, or before the first
     * other modifier. With no modifier, it's reported but not fixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the property's variable.
     * @param string $error The error message.
     * @param list<string> $data The message's data.
     * @param list<int> $modifiers The positions of the property's modifiers, last first.
     */
    private static function addPublic(
        File $phpcsFile,
        int $stackPtr,
        string $error,
        array $data,
        array $modifiers,
    ): void {
        if ($modifiers === []) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_SCOPE_MISSING, $data);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_SCOPE_MISSING, $data)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        foreach ($modifiers as $modifier) {
            if (isset(self::INHERITANCE_MODIFIERS[$tokens[$modifier]['code']])) {
                $phpcsFile->fixer->addContent($modifier, ' public');
                return;
            }
        }

        $phpcsFile->fixer->addContentBefore((int) end($modifiers), 'public ');
    }
}
