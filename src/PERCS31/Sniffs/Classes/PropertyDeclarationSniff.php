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
 * Verifies that properties are declared correctly: no leading underscore, and one space between the type and the name.
 *
 * Section 4.3 says "There MUST be a space between type declaration and property name", and "Property names MUST NOT be
 * prefixed with a single underscore to indicate protected or private visibility".
 *
 * It replaces PSR2.Classes.PropertyDeclaration, and differs from it in these ways:
 * - It skips a variable in a PHP 8.4 property hook's body, such as `$value`, which PSR2's reads as a property.
 * - It reports a leading underscore as LeadingUnderscore, an error, as section 4.3 says MUST NOT, on every property,
 *   including a promoted one. A double underscore, as in `$__a`, is allowed, as the rule is about a single one, and
 *   PSR2.Methods.MethodDeclaration reads the same rule that way for methods. PSR2's Underscore warning can't skip
 *   it.
 * - It leaves out PSR2's checks that other sniffs make: a property's visibility and `var`, by
 *   PERCS31.Classes.MemberVisibility, modifier order, by SlevomatCodingStandard.Classes.PropertyDeclaration, and
 *   several properties in one statement, by SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition. PSR2's
 *   check for the last also read a hook list as a second property, so it reported every property with hooks.
 *
 * `get` before `set` in a property's hooks is checked by PERCS31.Classes.PropertyHooks.
 */
class PropertyDeclarationSniff extends AbstractVariableSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_LEADING_UNDERSCORE = 'LeadingUnderscore';
    public const string CODE_SPACING_AFTER_TYPE = 'SpacingAfterType';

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

        if ($propertyInfo['type'] !== '') {
            self::checkSpacingAfterType($phpcsFile, $propertyInfo['type_end_token']);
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

        // A promoted constructor parameter is a property, so it gets the underscore check.
        if (
            isset($tokens[$stackPtr]['nested_parenthesis'])
            && PropertyHookHelper::isPropertyVariable($phpcsFile, $stackPtr)
        ) {
            self::checkUnderscore($phpcsFile, $stackPtr, $tokens);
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
}
