<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\NamingConventions;

use PERCS31\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\FunctionDeclarations;
use PHPCSUtils\Utils\Scopes;

/**
 * Requires method names, and optionally function names, to be in camelCase.
 *
 * PER Coding Style 3.1, section 2.1, requires PSR-1, which says "Method names MUST be declared in `camelCase`". A
 * camelCase name starts with a lower-case letter, and has only letters and digits. So `count`, `getName`, `get2fa` and
 * `getHTTP` pass, and `get_name`, `GetName`, `HTTPGet` and `_get` don't. Having no underscores, it also covers section
 * 4.4's "Method names MUST NOT be prefixed with a single underscore", and a double or triple one.
 *
 * A magic method, such as `__construct()`, and one of the `SoapClient` methods a subclass may override, such as
 * `__doRequest()`, is skipped, in any case. Its case isn't checked here.
 *
 * PER has no rule for a function's name, so it's only checked with checkGlobalFunctions on, as in Jumbo. A function
 * declared inside another function or a method counts as a function.
 *
 * It replaces PSR1.Methods.CamelCapsMethodName and PSR2.Methods.MethodDeclaration's Underscore, and, in Jumbo,
 * Squiz.NamingConventions.ValidFunctionName. Each strips leading underscores before checking camelCase, then checks
 * for exactly one or two, so `___get()` passed as a method. Squiz's also reported a method with no visibility, as
 * PSR-1's did. A name isn't fixed, as the code that calls it wouldn't change with it.
 */
class ValidFunctionNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_METHOD_NOT_CAMEL_CASE = 'MethodNotCamelCase';
    public const string CODE_FUNCTION_NOT_CAMEL_CASE = 'FunctionNotCamelCase';

    /**
     * The error message, with the kind of name and the name as its values.
     */
    private const string ERROR
        = '%s name "%s" must be in camelCase: a lower-case first letter, then only letters and digits';

    /**
     * Whether to check method names, as PSR-1 requires.
     */
    public bool $checkMethods = true;

    /**
     * Whether to check function names too. PER doesn't require it, so it's off by default. The Jumbo standard turns it
     * on.
     */
    public bool $checkGlobalFunctions = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $name = FunctionDeclarations::getName($phpcsFile, $stackPtr);
        if ($name === null || $name === '' || NamingHelper::isCamelCase($name)) {
            return;
        }

        if (Scopes::isOOMethod($phpcsFile, $stackPtr)) {
            if ($this->checkMethods && !FunctionDeclarations::isSpecialMethodName($name)) {
                $phpcsFile->addError(self::ERROR, $stackPtr, self::CODE_METHOD_NOT_CAMEL_CASE, ['Method', $name]);
            }

            return;
        }

        if ($this->checkGlobalFunctions) {
            $phpcsFile->addError(self::ERROR, $stackPtr, self::CODE_FUNCTION_NOT_CAMEL_CASE, ['Function', $name]);
        }
    }
}
