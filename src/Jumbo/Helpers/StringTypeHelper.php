<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Tells whether an expression's value is certain to be a string, from its code alone.
 */
final class StringTypeHelper
{
    /**
     * Check whether an expression's value is certain to be a string: a string literal, a `(string)` cast, a
     * concatenation, a call to one of PHP's functions that always returns a string, or a parameter typed `string` that
     * the function doesn't change.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return bool True if it is. False means it may be anything.
     */
    public static function isString(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $operands = self::splitConcatenation($phpcsFile, $start, $end);
        foreach ($operands as [$first, $last]) {
            while (isset(Tokens::CAST_TOKENS[$tokens[$first]['code']])) {
                $first = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $first + 1, null, true);
            }

            if (!FunctionCallHelper::isSimpleOperand($phpcsFile, $first, $last)) {
                return false;
            }
        }

        if (count($operands) > 1 || $tokens[$start]['code'] === T_STRING_CAST) {
            return true;
        }

        $literals = [T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING];
        if ($phpcsFile->findNext($literals, $start, $end + 1, true) === false) {
            return true;
        }

        if ($start === $end) {
            return $tokens[$start]['code'] === T_VARIABLE && self::isStringParameter($phpcsFile, $start);
        }

        $function = FunctionCallHelper::globalFunctionName($phpcsFile, $start);

        return $function !== null && FunctionCallHelper::closer($phpcsFile, $start) === $end
            && FunctionCallHelper::returnsString($function);
    }

    /**
     * Split an expression at each `.` that isn't in brackets.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return list<array{int, int}> The first and last token of each operand, or of the expression if it has no `.`.
     */
    private static function splitConcatenation(File $phpcsFile, int $start, int $end): array
    {
        $isDot = static fn(array $token): bool => $token['code'] === T_STRING_CONCAT;
        $operands = [];
        while (true) {
            $dot = TokenHelper::findNextAtLevel($phpcsFile, $start, $end, $isDot);
            if ($dot === null) {
                return [...$operands, [$start, $end]];
            }

            $operands[] = [$start, (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $dot - 1, null, true)];
            $start = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $dot + 1, null, true);
        }
    }

    /**
     * Check whether a variable is a parameter typed `string` of the function it's in, and nothing in the function may
     * change it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $variable The position of the variable.
     * @return bool True if it is.
     */
    private static function isStringParameter(File $phpcsFile, int $variable): bool
    {
        $tokens = $phpcsFile->getTokens();
        $name = $tokens[$variable]['content'];
        $functions = [T_FUNCTION, T_CLOSURE];
        for ($i = $variable - 1; $i >= 0; $i--) {
            $closer = $tokens[$i]['scope_closer'] ?? null;
            $isAround = in_array($tokens[$i]['code'], [...$functions, T_FN], true) && is_int($closer)
                && $tokens[$i]['scope_opener'] < $variable && $closer >= $variable;
            if (!$isAround) {
                continue;
            }

            foreach ($phpcsFile->getMethodParameters($i) as $parameter) {
                if ($parameter['name'] === $name) {
                    return strtolower($parameter['type_hint']) === 'string' && !$parameter['nullable_type']
                        && !$parameter['pass_by_reference'] && !$parameter['variable_length']
                        && self::isNeverWritten($phpcsFile, $i, $name);
                }
            }

            // Only an arrow function reads the variables of the function it's in.
            if (in_array($tokens[$i]['code'], $functions, true)) {
                return false;
            }
        }

        return false;
    }

    /**
     * Check whether nothing in a function's body writes to a variable, going by how each use of the name looks.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function's keyword.
     * @param string $name The variable's name, with its `$`.
     * @return bool True if nothing does.
     */
    private static function isNeverWritten(File $phpcsFile, int $function, string $name): bool
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$function]['scope_closer'] ?? null;
        for ($i = $tokens[$function]['scope_opener'] ?? $phpcsFile->numTokens; $i < $closer; $i++) {
            $isUse = $tokens[$i]['code'] === T_VARIABLE && $tokens[$i]['content'] === $name;
            if (
                VariableScopeHelper::readsByName($phpcsFile, $i)
                || ($isUse && VariableUseHelper::isWritten($phpcsFile, $i, $i) === true)
            ) {
                return false;
            }
        }

        return true;
    }
}
