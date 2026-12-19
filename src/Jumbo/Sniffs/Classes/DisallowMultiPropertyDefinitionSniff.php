<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\MultipleDeclarationHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\Parentheses;
use PHPCSUtils\Utils\Scopes;

/**
 * Requires one property per statement.
 *
 * PER Coding Style 3.1, section 4.3, says "There MUST NOT be more than one property or constant declared per
 * statement". Jumbo.Classes.ConstantDeclaration makes the same check of constants.
 *
 * SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition makes this check too, but its fix leaves the
 * statement's attributes on the first property only, and deletes a comment after a comma. It also takes the first `;`
 * for the statement's end, even one in a closure in a default value.
 */
class DisallowMultiPropertyDefinitionSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_MULTI_PROPERTY = 'DisallowedMultiPropertyDefinition';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_VARIABLE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // Only the first property in a statement, so the statement is reported once.
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $isFirst = $previous === false || $phpcsFile->getTokens()[$previous]['code'] !== T_COMMA;
        if ($isFirst && self::isProperty($phpcsFile, $stackPtr)) {
            $error = 'Each property must be declared in its own statement';
            MultipleDeclarationHelper::check($phpcsFile, $stackPtr, $stackPtr, $error, self::CODE_MULTI_PROPERTY);
        }
    }

    /**
     * Check whether a variable is a property declared in a statement, not a parameter, or a variable in a hook.
     *
     * PHP_CodeSniffer gives a closure's parameter, and a variable in a property hook, the class as its scope.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it is.
     */
    private static function isProperty(File $phpcsFile, int $stackPtr): bool
    {
        $class = Scopes::validDirectScope($phpcsFile, $stackPtr, Collections::ooPropertyScopes());
        if ($class === false) {
            return false;
        }

        $parenthesis = Parentheses::getLastOpener($phpcsFile, $stackPtr);

        return ($parenthesis === false || $parenthesis < $class)
            && !PropertyHookHelper::isInsidePropertyHook($phpcsFile, $stackPtr);
    }
}
