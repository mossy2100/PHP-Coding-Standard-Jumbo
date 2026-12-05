<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Operators;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires parentheses where different boolean operators are mixed in an expression, and fixes a mix of `&&` and `||`
 * by wrapping each `&&` group in parentheses.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule. It replaces
 * Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence, which reports the same operators, with the same
 * message and code, but has no fix.
 *
 * `&&` binds tighter than `||`, so `$a && $b || $c` is already `($a && $b) || $c`, and the fix only makes that visible.
 * It's made only when every token in the expression binds tighter than `&&`, such as a variable, a call, a comparison
 * or `!`, with anything in brackets taken as one operand. The expression ends at an operator that binds more loosely
 * than `||`, such as `??`, `?`, `=`, or `and`, or at a comma, a semicolon or a bracket around it. An assignment after
 * the operators, as in `$a || $b && $c = 1`, takes everything after it as its value, so that's left reported. So is a
 * mix that includes `and`, `or` or `xor`, which Squiz.Operators.ValidLogicalOperators reports anyway.
 */
class BooleanOperatorPrecedenceSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING_PARENTHESES = 'MissingParentheses';

    /**
     * The tokens that end the expression on either side: operators that bind more loosely than `||`, and the tokens
     * around an expression.
     */
    private const array BOUNDARIES = [
        T_SEMICOLON => T_SEMICOLON,
        T_COMMA => T_COMMA,
        T_INLINE_THEN => T_INLINE_THEN,
        T_INLINE_ELSE => T_INLINE_ELSE,
        T_COALESCE => T_COALESCE,
        T_DOUBLE_ARROW => T_DOUBLE_ARROW,
        T_MATCH_ARROW => T_MATCH_ARROW,
        T_FN_ARROW => T_FN_ARROW,
        T_COLON => T_COLON,
        T_LOGICAL_AND => T_LOGICAL_AND,
        T_LOGICAL_OR => T_LOGICAL_OR,
        T_LOGICAL_XOR => T_LOGICAL_XOR,
        T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS,
        T_CLOSE_PARENTHESIS => T_CLOSE_PARENTHESIS,
        T_OPEN_SHORT_ARRAY => T_OPEN_SHORT_ARRAY,
        T_CLOSE_SHORT_ARRAY => T_CLOSE_SHORT_ARRAY,
        T_OPEN_SQUARE_BRACKET => T_OPEN_SQUARE_BRACKET,
        T_CLOSE_SQUARE_BRACKET => T_CLOSE_SQUARE_BRACKET,
        T_OPEN_CURLY_BRACKET => T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET => T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG => T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO => T_OPEN_TAG_WITH_ECHO,
        T_CLOSE_TAG => T_CLOSE_TAG,
        T_RETURN => T_RETURN,
        T_ECHO => T_ECHO,
        T_PRINT => T_PRINT,
        T_YIELD => T_YIELD,
        T_THROW => T_THROW,
        T_CASE => T_CASE,
    ];

    /**
     * The tokens, other than brackets and empty tokens, that bind tighter than `&&`, so can be in an operand.
     */
    private const array OPERAND_TOKENS = Tokens::NAME_TOKENS + Tokens::ARITHMETIC_TOKENS + Tokens::CAST_TOKENS
        + Tokens::EQUALITY_TOKENS + Tokens::MAGIC_CONSTANTS + [
            T_VARIABLE => T_VARIABLE,
            T_DOLLAR => T_DOLLAR,
            T_LNUMBER => T_LNUMBER,
            T_DNUMBER => T_DNUMBER,
            T_CONSTANT_ENCAPSED_STRING => T_CONSTANT_ENCAPSED_STRING,
            T_DOUBLE_QUOTED_STRING => T_DOUBLE_QUOTED_STRING,
            T_TRUE => T_TRUE,
            T_FALSE => T_FALSE,
            T_NULL => T_NULL,
            T_SELF => T_SELF,
            T_STATIC => T_STATIC,
            T_PARENT => T_PARENT,
            T_OBJECT_OPERATOR => T_OBJECT_OPERATOR,
            T_NULLSAFE_OBJECT_OPERATOR => T_NULLSAFE_OBJECT_OPERATOR,
            T_DOUBLE_COLON => T_DOUBLE_COLON,
            T_ISSET => T_ISSET,
            T_EMPTY => T_EMPTY,
            T_ARRAY => T_ARRAY,
            T_NEW => T_NEW,
            T_CLONE => T_CLONE,
            T_INSTANCEOF => T_INSTANCEOF,
            T_BOOLEAN_NOT => T_BOOLEAN_NOT,
            T_LESS_THAN => T_LESS_THAN,
            T_GREATER_THAN => T_GREATER_THAN,
            T_SPACESHIP => T_SPACESHIP,
            T_STRING_CONCAT => T_STRING_CONCAT,
            T_BITWISE_AND => T_BITWISE_AND,
            T_BITWISE_OR => T_BITWISE_OR,
            T_BITWISE_XOR => T_BITWISE_XOR,
            T_BITWISE_NOT => T_BITWISE_NOT,
            T_SL => T_SL,
            T_SR => T_SR,
            T_INC => T_INC,
            T_DEC => T_DEC,
            T_ASPERAND => T_ASPERAND,
        ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return Tokens::BOOLEAN_OPERATORS;
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // As in the Generic sniff: the nearest boolean operator before this one in the statement, skipping brackets,
        // or a ternary's ? or :, which starts a new expression.
        $tokens = $phpcsFile->getTokens();
        $find = Tokens::BOOLEAN_OPERATORS + [T_INLINE_THEN => T_INLINE_THEN, T_INLINE_ELSE => T_INLINE_ELSE];
        $start = $phpcsFile->findStartOfStatement($stackPtr);
        $previous = $phpcsFile->findPrevious($find, ($stackPtr - 1), $start, false, null, true);
        if ($previous === false || $tokens[$previous]['code'] === $tokens[$stackPtr]['code']) {
            return;
        }

        if (in_array($tokens[$previous]['code'], [T_INLINE_THEN, T_INLINE_ELSE], true)) {
            return;
        }

        $error = 'Mixing different binary boolean operators within an expression without using parentheses to clarify '
            . 'precedence is not allowed.';
        $groups = self::findAndGroups($phpcsFile, $stackPtr);
        if ($groups === null) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_MISSING_PARENTHESES);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_MISSING_PARENTHESES)) {
            return;
        }

        // The whole expression is fixed from its first reported operator, so a later one doesn't add more parentheses.
        if ($groups['first'] !== $stackPtr) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($groups['groups'] as [$first, $last]) {
            $phpcsFile->fixer->addContentBefore($first, '(');
            $phpcsFile->fixer->addContent($last, ')');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the `&&` groups to wrap in the expression around an operator, if it can be fixed: a mix of `&&` and `||`
     * only, with every token in it able to be in an operand.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the reported operator.
     * @return ?array{first: int, groups: list<array{int, int}>} The expression's first reported operator, and the first
     *     and last tokens of each group, or null if it can't be fixed.
     */
    private static function findAndGroups(File $phpcsFile, int $stackPtr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        if (!in_array($tokens[$stackPtr]['code'], [T_BOOLEAN_AND, T_BOOLEAN_OR], true)) {
            return null;
        }

        $start = self::findEnd($phpcsFile, $stackPtr, -1);
        $end = self::findEnd($phpcsFile, $stackPtr, 1);
        if ($start === null || $end === null || isset(Tokens::ASSIGNMENT_TOKENS[$tokens[$end + 1]['code']])) {
            return null;
        }

        // Split the expression at each || outside brackets, noting the first operator that differs from the one
        // before it, which is the first the process() reports.
        $operands = [];
        $operandStart = $start;
        $hasAnd = false;
        $first = null;
        $previousCode = null;
        for ($i = $start; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_BOOLEAN_AND || $code === T_BOOLEAN_OR) {
                if ($first === null && $previousCode !== null && $previousCode !== $code) {
                    $first = $i;
                }

                $previousCode = $code;
            }

            if ($code === T_BOOLEAN_OR) {
                $operands[] = [$operandStart, ($i - 1), $hasAnd];
                $operandStart = ($i + 1);
                $hasAnd = false;
            } elseif ($code === T_BOOLEAN_AND) {
                $hasAnd = true;
            }

            $i = self::skipBrackets($tokens, $i);
        }

        $operands[] = [$operandStart, $end, $hasAnd];
        $groups = [];
        foreach ($operands as [$from, $to, $isGroup]) {
            if ($isGroup) {
                $groups[] = [
                    (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $from, ($to + 1), true),
                    (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $to, ($from - 1), true),
                ];
            }
        }

        return ($first === null || $groups === []) ? null : ['first' => $first, 'groups' => $groups];
    }

    /**
     * Find the first or last token of the expression around an operator, walking out from it and skipping anything in
     * brackets, until a boundary.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param int $step -1 to walk back to the start, 1 to walk on to the end.
     * @return ?int The position of the first or last token inside the boundary, or null if a token can't be in an
     *     operand.
     */
    private static function findEnd(File $phpcsFile, int $stackPtr, int $step): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $count = count($tokens);
        for ($i = ($stackPtr + $step); $i >= 0 && $i < $count; $i += $step) {
            $code = $tokens[$i]['code'];

            // A bracket that opens before the operator when walking back, or closes after it when walking on, is
            // around the expression. One that opens after it, or closes before it, is skipped whole.
            $match = ($step === 1) ? self::findCloser($tokens, $i) : self::findOpener($tokens, $i);
            if ($match !== null) {
                $i = $match;
                continue;
            }

            if (isset(self::BOUNDARIES[$code]) || isset(Tokens::ASSIGNMENT_TOKENS[$code])) {
                return $i - $step;
            }

            if (
                !isset(self::OPERAND_TOKENS[$code]) && !isset(Tokens::EMPTY_TOKENS[$code]) && $code !== T_BOOLEAN_AND
                && $code !== T_BOOLEAN_OR
            ) {
                return null;
            }
        }

        return null;
    }

    /**
     * Get the closing bracket of an opening bracket.
     *
     * @param array<int, array<string, mixed>> $tokens The token stack.
     * @param int $pointer The position of the token.
     * @return ?int The position of its closing bracket, or null if it isn't an opening bracket.
     */
    private static function findCloser(array $tokens, int $pointer): ?int
    {
        foreach (['parenthesis_closer', 'bracket_closer', 'scope_closer'] as $key) {
            $closer = $tokens[$pointer][$key] ?? null;
            if (is_int($closer) && $closer > $pointer) {
                return $closer;
            }
        }

        return null;
    }

    /**
     * Get the opening bracket of a closing bracket.
     *
     * @param array<int, array<string, mixed>> $tokens The token stack.
     * @param int $pointer The position of the token.
     * @return ?int The position of its opening bracket, or null if it isn't a closing bracket.
     */
    private static function findOpener(array $tokens, int $pointer): ?int
    {
        foreach (['parenthesis_opener', 'bracket_opener', 'scope_opener'] as $key) {
            $opener = $tokens[$pointer][$key] ?? null;
            if (is_int($opener) && $opener < $pointer) {
                return $opener;
            }
        }

        return null;
    }

    /**
     * Skip past a bracketed part of the expression.
     *
     * @param array<int, array<string, mixed>> $tokens The token stack.
     * @param int $pointer The position of the token.
     * @return int The position of its closing bracket, or the token's own position if it isn't an opening bracket.
     */
    private static function skipBrackets(array $tokens, int $pointer): int
    {
        return self::findCloser($tokens, $pointer) ?? $pointer;
    }
}
