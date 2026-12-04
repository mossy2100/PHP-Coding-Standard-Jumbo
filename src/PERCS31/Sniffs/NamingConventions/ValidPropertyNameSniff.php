<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\NamingConventions;

use Exception;
use PERCS31\Helpers\NamingHelper;
use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\AbstractScopeSniff;
use PHP_CodeSniffer\Sniffs\AbstractVariableSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Verifies that property names have no leading underscore, and optionally that they're in camelCase.
 *
 * Section 4.3 says "Property or constant names MUST NOT be prefixed with a single underscore to indicate protected or
 * private visibility. That is, an underscore prefix explicitly has no meaning." So no property name starts with an
 * underscore, one or more, as a constant's can't. See "A Leading Underscore" in JudgementCalls.md.
 *
 * PER has no case rule for a property's name, so camelCase is only checked with checkCamelCase on, as in Jumbo. Leading
 * underscores are left out of that check, as LeadingUnderscore reports them. Only a declaration is checked, as a
 * property that's only used, such as a vendor's or a key decoded from JSON, can't be renamed here.
 *
 * It replaces PSR2.Classes.PropertyDeclaration, and differs from it in these ways:
 * - It skips a variable in a PHP 8.4 property hook's body, such as `$value`, which PSR2's reads as a property.
 * - It reports a leading underscore as LeadingUnderscore, an error, as section 4.3 says MUST NOT, on every property,
 *   including a promoted one, and a double one, as in `$__a`, too.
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
    public const string CODE_NOT_CAMEL_CASE = 'NotCamelCase';

    /**
     * Whether to check that a property's name is in camelCase. PER doesn't require it, so it's off by default. The
     * Jumbo standard turns it on.
     */
    public bool $checkCamelCase = false;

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

        $this->checkName($phpcsFile, $stackPtr);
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

        // A promoted constructor parameter is a property, so its name is checked.
        if (
            isset($tokens[$stackPtr]['nested_parenthesis'])
            && PropertyHookHelper::isPropertyVariable($phpcsFile, $stackPtr)
        ) {
            $this->checkName($phpcsFile, $stackPtr);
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
     * Check a property's name for a leading underscore, and, with checkCamelCase on, that the rest is in camelCase.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the property's variable.
     */
    private function checkName(File $phpcsFile, int $stackPtr): void
    {
        $name = ltrim((string) $phpcsFile->getTokens()[$stackPtr]['content'], '$');
        if (str_starts_with($name, '_')) {
            $error = 'Property name "%s" must not start with an underscore';
            $phpcsFile->addError($error, $stackPtr, self::CODE_LEADING_UNDERSCORE, [$name]);
        }

        $rest = ltrim($name, '_');
        if ($this->checkCamelCase && $rest !== '' && !NamingHelper::isCamelCase($rest)) {
            $error = 'Property name "%s" must be in camelCase';
            $phpcsFile->addError($error, $stackPtr, self::CODE_NOT_CAMEL_CASE, [$name]);
        }
    }
}
