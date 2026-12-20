<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Operators;

/**
 * Helper class for telling a unary operator from a binary one: a `+`, `-` or `&`, and a `?` that isn't an operator.
 */
class OperatorHelper
{
    /**
     * Tokens that can only come before a unary `+`, `-` or `&`, not a binary one.
     *
     * Operators::isUnaryPlusMinus() has a similar list, but only for `+` and `-`, so the `&` checks need this one.
     *
     * @var list<int|string>
     */
    private const array BEFORE_UNARY = [
        T_OPEN_PARENTHESIS,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_SHORT_ARRAY,
        T_COMMA,
        T_RETURN,
        T_ECHO,
        T_PRINT,
        T_YIELD,
        T_YIELD_FROM,
        T_THROW,
        T_INLINE_THEN,
        T_INLINE_ELSE,
        T_DOUBLE_ARROW,
        T_MATCH_ARROW,
        T_FN_ARROW,
        T_COLON,
        T_CASE,
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        // Another prefix operator, as in `!-$a`. PHP_CodeSniffer's operator tokens don't include these.
        T_BOOLEAN_NOT,
        T_BITWISE_NOT,
        T_ASPERAND,
    ];

    /**
     * Constructs whose closing brace ends an expression, so a `+` or `-` after it is binary.
     *
     * @var list<int|string>
     */
    private const array EXPRESSION_BODY_OWNERS = [T_MATCH, T_CLOSURE, T_ANON_CLASS];

    /**
     * The tokens a simple operand is made of, outside any brackets: a variable, a property or method chain, a call, a
     * name, a constant or a literal.
     *
     * @var list<int|string>
     */
    private const array SIMPLE_TOKENS = [
        T_VARIABLE,
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
        T_CONSTANT_ENCAPSED_STRING,
        T_DOUBLE_QUOTED_STRING,
        T_LNUMBER,
        T_DNUMBER,
        T_TRUE,
        T_FALSE,
        T_NULL,
        T_SELF,
        T_STATIC,
        T_PARENT,
        T_CLASS,
        T_OPEN_PARENTHESIS,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_SHORT_ARRAY,
        T_OPEN_CURLY_BRACKET,
    ];

    /**
     * Check whether a closing brace ends a statement: it closes a block, such as an `if`'s or a function's, and not the
     * body of a closure, anonymous class or `match`, which is part of an expression.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the closing brace.
     * @return bool True if it closes a block that ends a statement.
     */
    public static function closesStatementBlock(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $owner = $tokens[$closer]['scope_condition'] ?? null;

        return is_int($owner) && !in_array($tokens[$owner]['code'], self::EXPRESSION_BODY_OWNERS, true);
    }

    /**
     * Check whether a `&` is a reference, rather than a bitwise operator. PHP_CodeSniffer doesn't know a by-reference
     * hook's `&`, as in `&get`, so that's checked separately.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `&`.
     * @return bool True if the `&` is a reference.
     */
    public static function isReference(File $phpcsFile, int $stackPtr): bool
    {
        return Operators::isReference($phpcsFile, $stackPtr)
            || PropertyHookHelper::isHookReference($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a `+`, `-` or `&` is a prefix unary operator.
     *
     * A `&` is one if it's a reference. Otherwise a `+`, `-` or `&` is judged by the token before it, such as an
     * operator, a `(` or `,`, or the end of a statement or block.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @return bool True if nothing it could be a binary operator on comes before it.
     */
    public static function isUnary(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_BITWISE_AND && self::isReference($phpcsFile, $stackPtr)) {
            return true;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($previous === false) {
            return true;
        }

        $previousCode = $tokens[$previous]['code'];

        // A block's closing brace ends a statement, but one closing a closure, match or `${...}` ends an expression.
        if ($previousCode === T_CLOSE_CURLY_BRACKET) {
            return self::closesStatementBlock($phpcsFile, $previous);
        }

        $isPlusMinus = in_array($tokens[$stackPtr]['code'], [T_PLUS, T_MINUS], true);

        return in_array($previousCode, self::BEFORE_UNARY, true) || isset(Tokens::ASSIGNMENT_TOKENS[$previousCode])
            || isset(Tokens::COMPARISON_TOKENS[$previousCode]) || isset(Tokens::OPERATORS[$previousCode])
            || isset(Tokens::BOOLEAN_OPERATORS[$previousCode]) || isset(Tokens::CAST_TOKENS[$previousCode])
            || ($isPlusMinus && Operators::isUnaryPlusMinus($phpcsFile, $stackPtr));
    }

    /**
     * Check whether a `?` is a partial function application's placeholder, as in `foo(1, ?)` (PHP 8.6), rather than a
     * ternary's.
     *
     * PHP_CodeSniffer reads the placeholder as a ternary's `?`. It's always followed by a `,` or `)`, which never
     * follows a ternary's `?` or a nullable type's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it's a placeholder.
     */
    public static function isPlaceholder(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] !== T_INLINE_THEN) {
            return false;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);

        return $next !== false && in_array($tokens[$next]['code'], [T_COMMA, T_CLOSE_PARENTHESIS], true);
    }

    /**
     * Check whether a `|` or `>` is half of a pipe operator `|>`, which PHP before 8.5 reads as two tokens.
     *
     * On PHP 8.4, `|>` is a parse error, so PHP_CodeSniffer reads it as `|` and `>`. A `|` straight before a `>` is
     * never anything else, so it's always a pipe operator written for PHP 8.5.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it's half of a pipe operator, on PHP before 8.5.
     */
    public static function isSplitPipe(File $phpcsFile, int $stackPtr): bool
    {
        if (defined('T_PIPE')) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];

        return ($code === T_BITWISE_OR && ($tokens[$stackPtr + 1]['code'] ?? null) === T_GREATER_THAN)
            || ($code === T_GREATER_THAN && ($tokens[$stackPtr - 1]['code'] ?? null) === T_BITWISE_OR);
    }

    /**
     * Check whether an expression has a pipe operator `|>` that PHP before 8.5 reads as two tokens.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return bool True if it has, on PHP before 8.5.
     */
    public static function hasSplitPipe(File $phpcsFile, int $start, int $end): bool
    {
        if (defined('T_PIPE')) {
            return false;
        }

        for ($i = $start; $i <= $end; $i++) {
            if (self::isSplitPipe($phpcsFile, $i)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the binary operators the custom sniffs share: arithmetic, bitwise, comparison and boolean operators, `??`,
     * `.`, `instanceof`, and the pipe operator `|>` when PHP defines it. Each sniff adds any others it needs, such as
     * assignment operators.
     *
     * @return list<int|string> The token codes.
     */
    public static function binaryOperators(): array
    {
        $operators = Tokens::OPERATORS + Tokens::COMPARISON_TOKENS + Tokens::BOOLEAN_OPERATORS;

        return [...array_values($operators), T_STRING_CONCAT, T_INSTANCEOF, ...self::pipeOperator()];
    }

    /**
     * Get the pipe operator `|>`, if PHP defines it. PHP_CodeSniffer 4.0 doesn't define T_PIPE itself, but passes PHP's
     * own token through on PHP 8.5.
     *
     * @return list<int|string> The token code, or nothing before PHP 8.5.
     */
    public static function pipeOperator(): array
    {
        return defined('T_PIPE') ? [T_PIPE] : [];
    }

    /**
     * Check whether an expression is a simple operand, which needs no parentheses beside an operator: a variable, a
     * property or method chain, a call, a name, a constant or a literal.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return bool True if it is.
     */
    public static function isSimpleOperand(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_WHITESPACE) {
                continue;
            }

            if (!in_array($code, self::SIMPLE_TOKENS, true)) {
                return false;
            }

            $closer = $tokens[$i]['parenthesis_closer'] ?? $tokens[$i]['bracket_closer'] ?? null;
            if (is_int($closer) && $closer > $i) {
                $i = $closer;
            }
        }

        return true;
    }
}
