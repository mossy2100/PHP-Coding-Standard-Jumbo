<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Requires the strict argument, set to `true`, in a call to `in_array()`, `array_search()`, `array_keys()`, or
 * `base64_decode()`.
 *
 * SlevomatCodingStandard.Functions.StrictCall counts the commas in the call, so it misses `strict: false`, and takes
 * the commas of a `match` in an argument for the call's own. This reads the arguments with PHPCSUtils, and keeps the
 * Slevomat sniff's codes and messages.
 *
 * A call with an unpacked argument is skipped, as the strict argument may be in it, and so is a first-class callable.
 */
class StrictCallSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_STRICT_PARAMETER_MISSING = 'StrictParameterMissing';
    public const string CODE_NON_STRICT_COMPARISON = 'NonStrictComparison';

    /**
     * The position of each function's strict parameter, counting from 1.
     *
     * @var array<string, int>
     */
    private const array FUNCTIONS = ['in_array' => 3, 'array_search' => 3, 'array_keys' => 3, 'base64_decode' => 2];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_STRING, T_NAME_FULLY_QUALIFIED];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $function = FunctionCallHelper::globalFunctionName($phpcsFile, $stackPtr);
        $position = self::FUNCTIONS[$function ?? ''] ?? null;
        if (
            $position === null
            || TokenHelper::findCallableEllipsis($phpcsFile, FunctionCallHelper::opener($phpcsFile, $stackPtr)) !== null
        ) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $arguments = PassedParameters::getParameters($phpcsFile, $stackPtr);
        foreach ($arguments as $argument) {
            $first = is_int($argument['start'])
                ? $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $argument['start'], null, true)
                : false;
            if ($first !== false && $tokens[$first]['code'] === T_ELLIPSIS) {
                return;
            }
        }

        $strict = PassedParameters::getParameterFromStack($arguments, $position, 'strict');
        if ($strict !== false) {
            if (
                is_int($strict['start']) && is_int($strict['end'])
                && self::isFalse($phpcsFile, $strict['start'], $strict['end'])
            ) {
                $error = 'Strict parameter should be set to true in %s() call.';
                $phpcsFile->addError($error, $stackPtr, self::CODE_NON_STRICT_COMPARISON, [$function]);
            }

            return;
        }

        // array_keys() only compares anything when it's given a value to look for.
        if (count($arguments) === $position - 1) {
            $error = 'Strict parameter missing in %s() call.';
            $phpcsFile->addError($error, $stackPtr, self::CODE_STRICT_PARAMETER_MISSING, [$function]);
        }
    }

    /**
     * Check whether an argument is `false`, in any case, with or without a leading `\`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the argument's first token, after any name.
     * @param int $end The position of its last token.
     * @return bool True if it is.
     */
    private static function isFalse(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start, $end + 1, true);
        if ($first === false || $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $first + 1, $end + 1, true) !== false) {
            return false;
        }

        return strtolower(ltrim($tokens[$first]['content'], '\\')) === 'false';
    }
}
