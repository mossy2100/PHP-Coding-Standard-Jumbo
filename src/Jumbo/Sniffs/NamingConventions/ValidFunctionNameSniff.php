<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\NamingConventions;

use Jumbo\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\FunctionDeclarations;
use PHPCSUtils\Utils\Scopes;

/**
 * Requires method and function names to be in camelCase.
 *
 * PER Coding Style 3.1, section 2.1, requires PSR-1, which says "Method names MUST be declared in `camelCase`". A
 * camelCase name starts with a lower-case letter, and has only letters and digits. So `count`, `getName`, `get2fa`, and
 * `getHTTP` pass, and `get_name`, `GetName`, `HTTPGet`, and `_get` don't. Having no underscores, it also covers section
 * 4.4's "Method names MUST NOT be prefixed with a single underscore", and a double or triple one.
 *
 * A magic method, such as `__construct()`, and one of the `SoapClient` methods a subclass may override, such as
 * `__doRequest()`, is skipped, in any case. Its case isn't checked here.
 *
 * PER has no rule for a function's name, or for an alias, so those are extra rules. A function declared inside another
 * function or a method counts as a function. A function import's alias, as in `use function Foo\run as runNow;`, and a
 * trait method's, as in `go as goNow;`, must be in camelCase too.
 *
 * It replaces PSR1.Methods.CamelCapsMethodName and PSR2.Methods.MethodDeclaration's Underscore. Each strips leading
 * underscores before checking camelCase, then checks for exactly one or two, so `___get()` passed. A name isn't fixed,
 * as the code that calls it wouldn't change with it.
 */
class ValidFunctionNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_METHOD_NOT_CAMEL_CASE = 'MethodNotCamelCase';
    public const string CODE_FUNCTION_NOT_CAMEL_CASE = 'FunctionNotCamelCase';
    public const string CODE_FUNCTION_ALIAS_NOT_CAMEL_CASE = 'FunctionAliasNotCamelCase';
    public const string CODE_TRAIT_ALIAS_NOT_CAMEL_CASE = 'TraitAliasNotCamelCase';

    /**
     * The error message, with the kind of name and the name as its values.
     */
    private const string ERROR = '%s "%s" must be in camelCase: a lower-case first letter, then only letters and '
        . 'digits';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_AS];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_AS) {
            self::checkAlias($phpcsFile, $stackPtr);
            return;
        }

        $name = FunctionDeclarations::getName($phpcsFile, $stackPtr);
        if ($name === null || $name === '' || NamingHelper::isCamelCase($name)) {
            return;
        }

        if (Scopes::isOOMethod($phpcsFile, $stackPtr)) {
            if (!FunctionDeclarations::isSpecialMethodName($name)) {
                $phpcsFile->addError(self::ERROR, $stackPtr, self::CODE_METHOD_NOT_CAMEL_CASE, ['Method name', $name]);
            }

            return;
        }

        $phpcsFile->addError(self::ERROR, $stackPtr, self::CODE_FUNCTION_NOT_CAMEL_CASE, ['Function name', $name]);
    }

    /**
     * Check the alias after an `as`: a function import's, or a trait method's. A trait method's alias that's a magic
     * method's name is skipped, as a method's is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $asPtr The position of `as`.
     */
    private static function checkAlias(File $phpcsFile, int $asPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $aliasPtr = NamingHelper::findImportAlias($phpcsFile, $asPtr, 'function');
        if ($aliasPtr !== false) {
            $alias = (string) $tokens[$aliasPtr]['content'];
            if (!NamingHelper::isCamelCase($alias)) {
                $data = ['Function alias', $alias];
                $phpcsFile->addError(self::ERROR, $aliasPtr, self::CODE_FUNCTION_ALIAS_NOT_CAMEL_CASE, $data);
            }

            return;
        }

        $aliasPtr = NamingHelper::findTraitAlias($phpcsFile, $asPtr);
        if ($aliasPtr === false) {
            return;
        }

        $alias = (string) $tokens[$aliasPtr]['content'];
        if (!NamingHelper::isCamelCase($alias) && !FunctionDeclarations::isSpecialMethodName($alias)) {
            $data = ['Trait method alias', $alias];
            $phpcsFile->addError(self::ERROR, $aliasPtr, self::CODE_TRAIT_ALIAS_NOT_CAMEL_CASE, $data);
        }
    }
}
