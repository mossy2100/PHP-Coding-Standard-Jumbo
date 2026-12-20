<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Operators;

use Jumbo\Helpers\CombinedAssignmentHelper;
use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\Operators\RequireCombinedAssignmentOperatorSniff as SlevomatSniff;

/**
 * Requires a combined assignment operator, as in `$a += $b`, skipping a value whose fix would change what it gives.
 *
 * The parent skips a value with an arithmetic or bitwise operator, `<=>`, or `??` after the first one, but not one that
 * binds more loosely than the first: a `.`, a comparison, `&&`, `||`, a ternary, or `|>`. So it fixed
 * `$a = $a + $b |> abs(...)` to `$a += $b |> abs(...)`, which pipes only `$b`. This sniff skips those, outside any
 * brackets. A `.` after a `.` is left to the parent, as `$a . ($b . $c)` gives the same string.
 *
 * `and`, `or`, and `xor` bind more loosely than the assignment, so they're left to the parent too.
 *
 * The parent's fix deletes a comment between the repeated variable and the operator, so that one is reported without a
 * fix.
 */
class RequireCombinedAssignmentOperatorSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equalPointer The position of the `=`.
     */
    public function process(File $phpcsFile, int $equalPointer): void
    {
        if (self::hasLooseOperator($phpcsFile, $equalPointer)) {
            return;
        }

        // The fix replaces everything from the `=` to the operator.
        $operator = CombinedAssignmentHelper::findOperator($phpcsFile, $equalPointer);
        if (
            $operator === null || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $equalPointer + 1, $operator) === false
        ) {
            parent::process($phpcsFile, $equalPointer);

            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            fn(File $file) => parent::process($file, $equalPointer),
            [$phpcsFile->getTokens()[$equalPointer]['line']],
            self::CODE_REQUIRED_COMBINED_ASSIGNMENT_OPERATOR,
        );
    }

    /**
     * Check whether an assignment's value, after the operator that follows the variable, has an operator outside any
     * brackets that binds more loosely than that one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equalPointer The position of the `=`.
     * @return bool True if it has.
     */
    private static function hasLooseOperator(File $phpcsFile, int $equalPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $variableStart = SlevomatTokenHelper::findNextEffective($phpcsFile, $equalPointer + 1);
        $variableEnd = $variableStart === null ? null : IdentificatorHelper::findEndPointer($phpcsFile, $variableStart);
        $operator = $variableEnd === null ? null : SlevomatTokenHelper::findNextEffective($phpcsFile, $variableEnd + 1);
        if ($operator === null) {
            return false;
        }

        $loose = Tokens::COMPARISON_TOKENS
            + [T_BOOLEAN_AND => T_BOOLEAN_AND, T_BOOLEAN_OR => T_BOOLEAN_OR, T_INLINE_THEN => T_INLINE_THEN];
        foreach (OperatorHelper::pipeOperator() as $pipe) {
            $loose[$pipe] = $pipe;
        }

        if ($tokens[$operator]['code'] !== T_STRING_CONCAT) {
            $loose[T_STRING_CONCAT] = T_STRING_CONCAT;
        }

        $end = SlevomatTokenHelper::findNext($phpcsFile, T_SEMICOLON, $equalPointer + 1) ?? $phpcsFile->numTokens;
        $found = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $operator + 1,
            $end,
            static fn(array $token): bool
                => (is_int($token['code']) || is_string($token['code'])) && isset($loose[$token['code']]),
        );

        return $found !== null;
    }
}
