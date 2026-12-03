<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\NamingConventions;

use Exception;
use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\AbstractScopeSniff;
use PHP_CodeSniffer\Sniffs\AbstractVariableSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Verifies that property names have no leading underscore.
 *
 * Section 4.3 says "Property names MUST NOT be prefixed with a single underscore to indicate protected or private
 * visibility".
 *
 * It replaces PSR2.Classes.PropertyDeclaration, and differs from it in these ways:
 * - It skips a variable in a PHP 8.4 property hook's body, such as `$value`, which PSR2's reads as a property.
 * - It reports a leading underscore as LeadingUnderscore, an error, as section 4.3 says MUST NOT, on every property,
 *   including a promoted one. A double underscore, as in `$__a`, is allowed, as the rule is about a single one, and
 *   PSR2.Methods.MethodDeclaration reads the same rule that way for methods. PSR2's Underscore warning can't skip
 *   it.
 * - It checks every property in a statement that declares several, as in `public $a, $_b;`.
 * - It's named for what it checks, a property's name, as the declaration's other checks are made by other sniffs.
 * - It leaves out PSR2's checks that other sniffs make: a property's visibility and `var`, by
 *   PERCS31.Classes.MemberVisibility, modifier order and the space between the type and the name, by
 *   SlevomatCodingStandard.Classes.PropertyDeclaration, and several properties in one statement, by
 *   SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition. PSR2's check for the last also read a hook list as
 *   a second property, so it reported every property with hooks.
 *
 * `get` before `set` in a property's hooks is checked by PERCS31.Classes.PropertyHooks.
 */
class ValidPropertyNameSniff extends AbstractVariableSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_LEADING_UNDERSCORE = 'LeadingUnderscore';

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
            $phpcsFile->getMemberProperties($stackPtr);
        } catch (Exception) {
            // A property in an enum is a parse error.
            return;
        }

        self::checkUnderscore($phpcsFile, $stackPtr, $phpcsFile->getTokens());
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
}
