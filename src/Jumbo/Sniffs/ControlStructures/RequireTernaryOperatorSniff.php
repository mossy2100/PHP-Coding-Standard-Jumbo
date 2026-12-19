<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireTernaryOperatorSniff as SlevomatSniff;

/**
 * Requires a ternary in place of an `if`-`else` whose branches each only assign to the same variable, or only return a
 * value, without the parent's fixes that change what the code does or lose a comment.
 *
 * The parent's fix drops the condition's parentheses, and puts each branch's value straight into the ternary. That goes
 * wrong where an operator binds more loosely than the ternary:
 * - In the condition, as in `if (!$a = foo())`, which became `return !$a = foo() ? 1 : $a;`, or `if ($a ?: $c)`, a
 *   nested ternary PHP rejects without parentheses. This is reported without a fix.
 * - In a branch's value, as in `$b = $c and $d;`, whose `and` ends up inside the ternary. A ternary isn't a fit there,
 *   so it isn't reported.
 *
 * It also skips an `if`-`else` that returns:
 * - With `return;` in either branch, as a ternary needs a value on both sides. The parent's fix looked for a later `;`,
 *   and with none, deleted everything from the start of the file.
 * - In a function that returns by reference, as a ternary's result isn't a reference.
 *
 * And it reports one without a fix where a comment is between the `if` and its `{`, or between the `}` and the
 * `else`'s `{`, which the parent's fix deleted.
 *
 * Everything else is left to the parent. This can be removed once Slevomat fixes these.
 */
class RequireTernaryOperatorSniff extends SlevomatSniff
{
    /**
     * The tokens that bind more loosely than a ternary, or end where it would: an assignment, a ternary, the word
     * operators, an arrow function's body, and the keywords that take the rest of the expression.
     *
     * @var list<int|string>
     */
    private const array LOOSE_TOKENS = [
        T_INLINE_THEN,
        T_INLINE_ELSE,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_LOGICAL_XOR,
        T_FN,
        T_YIELD,
        T_YIELD_FROM,
        T_PRINT,
        T_THROW,
        T_INCLUDE,
        T_INCLUDE_ONCE,
        T_REQUIRE,
        T_REQUIRE_ONCE,
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     */
    public function process(File $phpcsFile, int $ifPointer): void
    {
        $values = $this->findValues($phpcsFile, $ifPointer);
        if ($values === null) {
            // Not reported, or left to the parent.
            parent::process($phpcsFile, $ifPointer);

            return;
        }

        [$isReturn, $ifValue, $elseValue] = $values;
        $isSkipped = $ifValue === null || $elseValue === null
            || self::hasLooseToken($phpcsFile, $ifValue[0], $ifValue[1])
            || self::hasLooseToken($phpcsFile, $elseValue[0], $elseValue[1])
            || ($isReturn && self::returnsByReference($phpcsFile, $ifPointer));
        if ($isSkipped) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $opener = (int) $tokens[$ifPointer]['parenthesis_opener'];
        $closer = (int) $tokens[$ifPointer]['parenthesis_closer'];
        if (self::hasLooseToken($phpcsFile, $opener + 1, $closer) || self::hasCommentInGaps($phpcsFile, $ifPointer)) {
            $phpcsFile->addError('Use ternary operator.', $ifPointer, self::CODE_TERNARY_OPERATOR_NOT_USED);

            return;
        }

        parent::process($phpcsFile, $ifPointer);
    }

    /**
     * Find the value in each branch of an `if`-`else` that the parent reports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     * @return ?array{bool, ?array{int, int}, ?array{int, int}} Whether the branches return, then each branch's value as
     *     its first position and the position of its `;`, or null for a `return` with none. Null if the parent doesn't
     *     report the `if`.
     */
    private function findValues(File $phpcsFile, int $ifPointer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $ifCloser = $tokens[$ifPointer]['scope_closer'] ?? null;
        $elsePointer = is_int($ifCloser) ? SlevomatTokenHelper::findNextEffective($phpcsFile, $ifCloser + 1) : null;
        if ($elsePointer === null || $tokens[$elsePointer]['code'] !== T_ELSE) {
            return null;
        }

        $ifStatement = $this->findStatement($phpcsFile, $ifPointer);
        $elseStatement = $this->findStatement($phpcsFile, $elsePointer);
        if ($ifStatement === null || $elseStatement === null) {
            return null;
        }

        [$ifFirst, $ifEnd] = $ifStatement;
        [$elseFirst, $elseEnd] = $elseStatement;
        if ($tokens[$ifFirst]['code'] === T_RETURN && $tokens[$elseFirst]['code'] === T_RETURN) {
            return [
                true,
                self::findReturnValue($phpcsFile, $ifFirst, $ifEnd),
                self::findReturnValue($phpcsFile, $elseFirst, $elseEnd),
            ];
        }

        $ifValue = self::findAssignedValue($phpcsFile, $ifFirst, $ifEnd);
        $elseValue = self::findAssignedValue($phpcsFile, $elseFirst, $elseEnd);
        if ($ifValue === null || $elseValue === null || $ifValue[0] !== $elseValue[0]) {
            return null;
        }

        return [false, $ifValue[1], $elseValue[1]];
    }

    /**
     * Find the one statement in a branch, as the parent reads it: up to the first `;`, with no ternary in it, and
     * nothing after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ownerPointer The position of the `if` or `else`.
     * @return ?array{int, int} The positions of its first token and its `;`, or null if the branch doesn't fit.
     */
    private function findStatement(File $phpcsFile, int $ownerPointer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$ownerPointer]['scope_opener'] ?? null;
        $closer = $tokens[$ownerPointer]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return null;
        }

        $semicolon = SlevomatTokenHelper::findNext($phpcsFile, T_SEMICOLON, $opener + 1, $closer);
        $hasTernary = $semicolon !== null
            && SlevomatTokenHelper::findNext($phpcsFile, T_INLINE_THEN, $opener + 1, $semicolon) !== null;
        $isOnly = $semicolon !== null && SlevomatTokenHelper::findNextEffective($phpcsFile, $semicolon + 1) === $closer;
        $first = SlevomatTokenHelper::findNextEffective($phpcsFile, $opener + 1);
        if ($semicolon === null || $hasTernary || !$isOnly || $first === null) {
            return null;
        }

        $isMultiLine = $this->ignoreMultiLine
            && SlevomatTokenHelper::findNextContent(
                $phpcsFile,
                T_WHITESPACE,
                $phpcsFile->eolChar,
                $first + 1,
                $semicolon,
            ) !== null;

        return $isMultiLine ? null : [$first, $semicolon];
    }

    /**
     * Find a `return` statement's value.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $returnPointer The position of the `return`.
     * @param int $semicolon The position of its `;`.
     * @return ?array{int, int} The value's first position and the `;`, or null for a `return` with no value.
     */
    private static function findReturnValue(File $phpcsFile, int $returnPointer, int $semicolon): ?array
    {
        $first = SlevomatTokenHelper::findNextEffective($phpcsFile, $returnPointer + 1);

        return $first === null || $first >= $semicolon ? null : [$first, $semicolon];
    }

    /**
     * Find what an assignment with `=` assigns to, and its value, as the parent reads it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the statement's first token.
     * @param int $semicolon The position of its `;`.
     * @return ?array{string, array{int, int}} The variable, as written, then the value's first position and the `;`,
     *     or null if the statement isn't an assignment the parent reads, or assigns by reference.
     */
    private static function findAssignedValue(File $phpcsFile, int $first, int $semicolon): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $end = IdentificatorHelper::findEndPointer($phpcsFile, $first);
        $equals = $end === null ? null : SlevomatTokenHelper::findNextEffective($phpcsFile, $end + 1);
        if ($end === null || $equals === null || $tokens[$equals]['code'] !== T_EQUAL) {
            return null;
        }

        $value = SlevomatTokenHelper::findNextEffective($phpcsFile, $equals + 1);
        if ($value === null || $value >= $semicolon || $tokens[$value]['code'] === T_BITWISE_AND) {
            return null;
        }

        return [SlevomatTokenHelper::getContent($phpcsFile, $first, $end), [$value, $semicolon]];
    }

    /**
     * Check whether a range has a token that binds more loosely than a ternary, outside any brackets in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The first position to check.
     * @param int $end The position to stop before.
     * @return bool True if it has.
     */
    private static function hasLooseToken(File $phpcsFile, int $start, int $end): bool
    {
        $loose = Tokens::ASSIGNMENT_TOKENS + array_fill_keys(self::LOOSE_TOKENS, true);
        $found = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $start,
            $end,
            static fn(array $token): bool
                => (is_int($token['code']) || is_string($token['code'])) && isset($loose[$token['code']]),
        );

        return $found !== null;
    }

    /**
     * Check whether the function an `if` is in returns by reference, as in `function &find()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     * @return bool True if it does.
     */
    private static function returnsByReference(File $phpcsFile, int $ifPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_reverse($tokens[$ifPointer]['conditions'], true) as $pointer => $code) {
            if ($code === T_FUNCTION || $code === T_CLOSURE) {
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $pointer + 1, null, true);

                return $next !== false && $tokens[$next]['code'] === T_BITWISE_AND;
            }
        }

        return false;
    }

    /**
     * Check whether a comment is where the parent's fix deletes it: between the `if` and its `{`, or between its `}`
     * and the `else`'s `{`. The parent leaves one inside a branch unfixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ifPointer The position of the `if` keyword.
     * @return bool True if one is.
     */
    private static function hasCommentInGaps(File $phpcsFile, int $ifPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $ifOpener = (int) $tokens[$ifPointer]['scope_opener'];
        $ifCloser = (int) $tokens[$ifPointer]['scope_closer'];
        $elsePointer = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $ifCloser + 1);
        $elseOpener = (int) $tokens[$elsePointer]['scope_opener'];
        $condition = [(int) $tokens[$ifPointer]['parenthesis_opener'], (int) $tokens[$ifPointer]['parenthesis_closer']];

        foreach ([[$ifPointer, $ifOpener], [$ifCloser, $elseOpener]] as [$from, $to]) {
            for ($i = $from + 1; $i < $to; $i++) {
                // A comment inside the condition stays with it.
                if ($i > $condition[0] && $i < $condition[1]) {
                    continue;
                }

                if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']])) {
                    return true;
                }
            }
        }

        return false;
    }
}
