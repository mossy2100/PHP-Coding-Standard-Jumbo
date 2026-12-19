<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Tells whether code reaches a scope's variables in ways a sniff can't follow by their names: by a name in a string, or
 * from a file or string of code that it runs.
 */
final class VariableScopeHelper
{
    /**
     * The global functions that read or write variables by their names.
     *
     * @var list<string>
     */
    private const array BY_NAME_FUNCTIONS = ['compact', 'extract', 'get_defined_vars'];

    /**
     * Check whether a token runs code that shares the scope: an `include`, a `require`, or `eval()`. The code it runs
     * sees every variable, and `$this`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it does.
     */
    public static function runsCode(File $phpcsFile, int $stackPtr): bool
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];

        return isset(Tokens::INCLUDE_TOKENS[$code]) || $code === T_EVAL;
    }

    /**
     * Check whether a token can reach a variable by its name: code it runs, as runsCode() says, a call to `compact()`,
     * `extract()`, or `get_defined_vars()`, however the name is written, or a variable variable, as in `$$name` or
     * `${'name'}`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it can.
     */
    public static function readsByName(File $phpcsFile, int $stackPtr): bool
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];
        if (self::runsCode($phpcsFile, $stackPtr) || $code === T_DOLLAR || $code === T_DOLLAR_OPEN_CURLY_BRACES) {
            return true;
        }

        return in_array(FunctionCallHelper::globalFunctionName($phpcsFile, $stackPtr), self::BY_NAME_FUNCTIONS, true);
    }
}
