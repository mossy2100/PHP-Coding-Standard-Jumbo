<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Tokens\Collections;

/**
 * Helper class for moving between tokens: a bracket's partner, the bracket a token is inside, the end of a `new`
 * expression, a closure or an arrow function, the argument list of `clone`, the `...` of a first-class callable, and
 * the next token at the same level. It also tells a call's argument list from parentheses that group an expression,
 * whether an expression is a statement of its own, and whether a block is the whole of a `case`'s body.
 */
class TokenHelper
{
    /**
     * Tokens that can start a simple operand, such as the class in a `new` expression: a variable, a name, or `self`,
     * `static` or `parent`.
     *
     * @var list<int|string>
     */
    public const array CLASS_REFERENCE = [
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_VARIABLE,
        T_SELF,
        T_STATIC,
        T_PARENT,
    ];

    /**
     * Tokens that dereference the expression before them.
     *
     * @var list<int|string>
     */
    public const array DEREFERENCE = [
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_PARENTHESIS,
    ];

    /**
     * Tokens the class in a `new` expression can be made of, outside any brackets.
     *
     * @var list<int|string>
     */
    private const array CLASS_EXPRESSION = [
        ...self::CLASS_REFERENCE,
        T_DOLLAR,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
    ];

    /**
     * Tokens that close a pair of parentheses, brackets or braces, or an attribute.
     *
     * @var list<int|string>
     */
    private const array CLOSERS = [
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_SHORT_ARRAY,
        T_CLOSE_CURLY_BRACKET,
        T_CLOSE_USE_GROUP,
        T_ATTRIBUTE_END,
    ];

    /**
     * Tokens that, before a `(` with no owner, make it an argument list: the end of an expression that can be called,
     * or a construct that takes arguments. PHPCSUtils' parameterPassingTokens() covers a name, a variable, `isset`,
     * `unset` and `array`.
     *
     * @var list<int|string>
     */
    private const array BEFORE_ARGUMENTS = [
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_SHORT_ARRAY,
        T_CONSTANT_ENCAPSED_STRING,
        T_DOUBLE_QUOTED_STRING,
        T_CLONE,
        T_EXIT,
        T_EMPTY,
        T_EVAL,
        T_LIST,
        T_ANON_CLASS,
        T_FN,
        T_CLOSURE,
        T_USE,
        T_DECLARE,
        T_CATCH,
    ];

    /**
     * Tokens that can come between `new` and an anonymous class's `class`, besides attributes.
     *
     * @var array<int|string>
     */
    private const array BEFORE_ANON_CLASS = [...Tokens::EMPTY_TOKENS, T_READONLY];

    /**
     * Tokens that, before a `{`, make its braces hold a member's or a variable's name, as in `$a->{$name}`.
     *
     * @var list<int|string>
     */
    private const array BEFORE_NAME_BRACE = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_DOLLAR];

    /**
     * The tokens a statement can follow. A `:` ends a label, such as a `case`'s, as a ternary's has its own token.
     *
     * @var list<int|string>
     */
    private const array BEFORE_STATEMENT = [
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_COLON,
        T_GOTO_COLON,
    ];

    /**
     * The tokens a statement can start after.
     *
     * @var list<int|string>
     */
    private const array STATEMENT_STARTS = [
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_COLON,
    ];

    /**
     * Check whether an opening parenthesis holds arguments, as a call's does, and doesn't just group an expression.
     *
     * That's so after anything that can be called: a name, a variable, a `)`, a `]`, a string, as in `'strlen'(`, or
     * the brace of `->{$name}`. It's also so after a construct that takes arguments, such as `clone`, `isset` or
     * `new class`. A control structure's or a declaration's parentheses have an owner, and aren't an argument list. An
     * anonymous class's have one too, but are.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     * @return bool True if the parentheses hold arguments.
     */
    public static function isArgumentListOpener(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
        $isUnowned = ($tokens[$opener]['code'] ?? null) === T_OPEN_PARENTHESIS
            && (!is_int($owner) || $tokens[$owner]['code'] === T_ANON_CLASS);
        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        if (!$isUnowned || $before === false) {
            return false;
        }

        $code = $tokens[$before]['code'];
        if ($code === T_CLOSE_CURLY_BRACKET) {
            return self::isNameBrace($phpcsFile, $before);
        }

        // PHPCSUtils reads a short array's values as its parameters, but a `(` after its `[` groups the first value.
        return in_array($code, self::BEFORE_ARGUMENTS, true)
            || ($code !== T_OPEN_SHORT_ARRAY && isset(Collections::parameterPassingTokens()[$code]));
    }

    /**
     * Check whether a closing brace ends the braces of `->{$name}`, `::{$name}` or `${$name}`. A block's `}` doesn't,
     * and can come before a statement that starts with `(`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the closing brace.
     * @return bool True if the braces hold a name.
     */
    public static function isNameBrace(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $brace = $tokens[$closer]['bracket_opener'] ?? null;
        $owner = is_int($brace) ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $brace - 1, null, true) : false;

        return $owner !== false && in_array($tokens[$owner]['code'], self::BEFORE_NAME_BRACE, true);
    }

    /**
     * Find the closer that matches an opening parenthesis, bracket, brace or attribute.
     *
     * A keyword such as `function` has its parameter list's closer, not its body's. Every token inside an attribute has
     * the attribute's closer too, which only counts for the `#[` itself, so a walk forward that jumps to the closer
     * never leaves the attribute from inside it.
     *
     * @param array<string, mixed> $token The token.
     * @return ?int The closer's position, or null if the token doesn't open anything.
     */
    public static function findCloser(array $token): ?int
    {
        $closer = $token['parenthesis_closer'] ?? $token['bracket_closer'] ?? null;
        if ($closer === null && $token['code'] === T_ATTRIBUTE) {
            $closer = $token['attribute_closer'] ?? null;
        }

        return is_int($closer) ? $closer : null;
    }

    /**
     * Find the opener that matches a closing parenthesis, bracket, brace or attribute.
     *
     * Only a closing token has one. A keyword that owns parentheses, such as `fn` or `match`, has a parenthesis_opener
     * too, which is after it, and so does every token inside an attribute. Neither counts, so a walk back over tokens
     * that jumps to the opener can never move forward.
     *
     * @param array<string, mixed> $token The token.
     * @return ?int The opener's position, or null if the token doesn't close anything.
     */
    public static function findOpener(array $token): ?int
    {
        if (!in_array($token['code'], self::CLOSERS, true)) {
            return null;
        }

        $opener = $token['parenthesis_opener'] ?? $token['bracket_opener'] ?? $token['attribute_opener'] ?? null;

        return is_int($opener) ? $opener : null;
    }

    /**
     * Find the next token that matches, at the level the search starts on, skipping anything in nested parentheses,
     * brackets or braces, such as a closure or an array.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position to start at.
     * @param int $end The position to stop before.
     * @param callable(array<string, mixed>): bool $matches Whether a token is the one wanted.
     * @return ?int The token's position, or null if there's none.
     */
    public static function findNextAtLevel(File $phpcsFile, int $start, int $end, callable $matches): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i < $end; $i++) {
            if ($matches($tokens[$i])) {
                return $i;
            }

            $nestedCloser = self::findCloser($tokens[$i]);
            if ($nestedCloser !== null && $nestedCloser > $i) {
                $i = $nestedCloser;
            }
        }

        return null;
    }

    /**
     * Find the innermost bracket, parenthesis or brace that a token is inside, within its statement.
     *
     * Walking back, any complete bracketed group is skipped, such as an earlier element. The walk stops at a `;` or a
     * PHP opening tag, the start of the statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return ?int The position of the opener: `(`, `[` or `{`, or null if the token isn't inside one.
     */
    public static function findContainer(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $openers = [T_OPEN_PARENTHESIS, T_OPEN_SQUARE_BRACKET, T_OPEN_SHORT_ARRAY, T_OPEN_CURLY_BRACKET];
        for ($i = $ptr - 1; $i >= 0; $i--) {
            $code = $tokens[$i]['code'];
            if (in_array($code, $openers, true)) {
                return $i;
            }

            if (in_array($code, [T_SEMICOLON, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], true)) {
                return null;
            }

            $opener = self::findOpener($tokens[$i]) ?? $tokens[$i]['scope_opener'] ?? null;
            if (is_int($opener) && $opener < $i) {
                $i = $opener;
            }
        }

        return null;
    }

    /**
     * Find the last token of a `new` expression: its argument list's `)`, or an anonymous class's `}`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $newPtr The position of `new`.
     * @param ?int $limit A position the expression must end before, or null for the end of the file.
     * @return ?int The position, or null if there's no argument list, or it ends at or after the limit.
     */
    public static function findNewExpressionEnd(File $phpcsFile, int $newPtr, ?int $limit = null): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $limit ??= $phpcsFile->numTokens;
        $next = $phpcsFile->findNext(self::BEFORE_ANON_CLASS, $newPtr + 1, $limit, true);
        while ($next !== false && $tokens[$next]['code'] === T_ATTRIBUTE) {
            $attributeCloser = $tokens[$next]['attribute_closer'] ?? null;
            $next = is_int($attributeCloser)
                ? $phpcsFile->findNext(self::BEFORE_ANON_CLASS, $attributeCloser + 1, $limit, true)
                : false;
        }

        if ($next === false) {
            return null;
        }

        if ($tokens[$next]['code'] === T_ANON_CLASS) {
            $end = $tokens[$next]['scope_closer'] ?? null;

            return is_int($end) && $end < $limit ? $end : null;
        }

        // Parentheses straight after `new` hold the class, and the argument list follows them.
        if ($tokens[$next]['code'] === T_OPEN_PARENTHESIS) {
            $classCloser = self::findCloser($tokens[$next]);
            $next = $classCloser === null
                ? false
                : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $classCloser + 1, $limit, true);
            if ($next === false || $tokens[$next]['code'] !== T_OPEN_PARENTHESIS) {
                return null;
            }
        }

        // The class can also be a property or an array's value, as in `new $this->handlers['job']()`.
        for ($i = $next; $i < $limit; $i++) {
            $code = $tokens[$i]['code'];
            $closer = self::findCloser($tokens[$i]);
            if ($code === T_OPEN_PARENTHESIS) {
                return $closer !== null && $closer < $limit ? $closer : null;
            }

            if ($closer !== null && in_array($code, [T_OPEN_SQUARE_BRACKET, T_OPEN_CURLY_BRACKET], true)) {
                $i = $closer;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$code]) && !in_array($code, self::CLASS_EXPRESSION, true)) {
                return null;
            }
        }

        return null;
    }

    /**
     * Find the parentheses after `clone`, unless they may only group the object.
     *
     * Before PHP 8.5, `clone` is an operator, so in `clone ($a)->b` the parentheses group `$a`, and `$a->b` is cloned.
     * From PHP 8.5, `clone()` is a function. So parentheses followed by a dereference aren't read as an argument list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $clonePtr The position of `clone`.
     * @return array{int, int}|null The positions of the `(` and `)`, or null if there's no argument list.
     */
    public static function findCloneArguments(File $phpcsFile, int $clonePtr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $clonePtr + 1, null, true);
        if ($opener === false || $tokens[$opener]['code'] !== T_OPEN_PARENTHESIS) {
            return null;
        }

        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
        if (!is_int($closer)) {
            return null;
        }

        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        if ($after !== false && in_array($tokens[$after]['code'], self::DEREFERENCE, true)) {
            return null;
        }

        return [$opener, $closer];
    }

    /**
     * Find the `...` of a first-class callable, as in `foo(...)`, which makes a closure of the function. It's the only
     * thing in the parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the `(`.
     * @return ?int The position of the `...`, or null if the parentheses hold anything else.
     */
    public static function findCallableEllipsis(File $phpcsFile, int $opener): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
        if (!is_int($closer)) {
            return null;
        }

        $ellipsis = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true);
        if ($ellipsis === false || $tokens[$ellipsis]['code'] !== T_ELLIPSIS) {
            return null;
        }

        return $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $ellipsis + 1, $closer, true) === false ? $ellipsis : null;
    }

    /**
     * Check whether a block straight after a label wraps the whole of the case's body: the next thing after its `}`,
     * apart from white space and comments, is another label or the switch's `}`. A block followed by anything else,
     * even a `break`, is a block inside the body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the block's `{`.
     * @return bool True if the block is the whole body.
     */
    public static function wrapsCaseBody(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();

        // PHP_CodeSniffer gives a case's braces a scope, but not a bracket_closer.
        $closer = $tokens[$opener]['scope_closer'] ?? null;
        if (!is_int($closer)) {
            return true;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);

        return $next === false || in_array($tokens[$next]['code'], [T_CASE, T_DEFAULT, T_CLOSE_CURLY_BRACKET], true);
    }

    /**
     * Find a closure's `function` or `fn` keyword, after any `static`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the closure's first token.
     * @return ?int The position of the keyword, or null if the token doesn't start a closure or arrow function.
     */
    public static function findClosureKeyword(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$ptr]['code'] === T_STATIC) {
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $ptr + 1, null, true);
            if ($next === false) {
                return null;
            }

            $ptr = $next;
        }

        return in_array($tokens[$ptr]['code'], [T_CLOSURE, T_FN], true) ? $ptr : null;
    }

    /**
     * Find a closure's last token: the closing brace of a closure's body, or the last token of an arrow function's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the closure's first token.
     * @return ?int The position of its last token, or null if it isn't a closure, or isn't closed.
     */
    public static function findClosureEnd(File $phpcsFile, int $ptr): ?int
    {
        $keywordPtr = self::findClosureKeyword($phpcsFile, $ptr);
        if ($keywordPtr === null) {
            return null;
        }

        $tokens = $phpcsFile->getTokens();
        if ($tokens[$keywordPtr]['code'] === T_FN) {
            return self::findArrowFunctionEnd($phpcsFile, $keywordPtr);
        }

        $closer = $tokens[$keywordPtr]['scope_closer'] ?? null;

        return is_int($closer) ? $closer : null;
    }

    /**
     * Find the last token of an arrow function's body. PHP_CodeSniffer's scope closer for `fn` is sometimes that token,
     * and sometimes the token that ends the body, such as a `;`, a `,`, or a bracket around the arrow function.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $fnPtr The position of `fn`.
     * @return ?int The position of the body's last token, or null if it isn't known.
     */
    public static function findArrowFunctionEnd(File $phpcsFile, int $fnPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$fnPtr]['scope_closer'] ?? null;
        if (!is_int($closer)) {
            return null;
        }

        $code = $tokens[$closer]['code'];
        $opener = $tokens[$closer]['parenthesis_opener'] ?? $tokens[$closer]['bracket_opener'] ?? null;
        $isEnd = in_array($code, [T_SEMICOLON, T_COMMA, T_CLOSE_TAG, T_DOUBLE_ARROW, T_INLINE_ELSE], true)
            || (is_int($opener) && $opener < $fnPtr);
        if (!$isEnd) {
            return $closer;
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, $fnPtr, true);

        return $last === false ? null : $last;
    }

    /**
     * Check whether an expression is a statement of its own, so its value isn't used.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return bool True if it is.
     */
    public static function isStatement(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);
        $isStart = $previous === false || in_array($tokens[$previous]['code'], self::BEFORE_STATEMENT, true);

        return $isStart && $next !== false && in_array($tokens[$next]['code'], [T_SEMICOLON, T_CLOSE_TAG], true);
    }

    /**
     * Find the closing brace of a block on its own, not a control structure's, function's or class's.
     *
     * PHP_CodeSniffer makes the braces after `case 1:` the case's scope. Braces that wrap the whole case body are
     * Jumbo.ControlStructures.SwitchDeclaration's, as CaseBodyInBraces. Others, followed by more of the body, are a
     * block on its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @return ?int The position, or null if the brace doesn't open such a block.
     */
    public static function findBareBlockEnd(File $phpcsFile, int $opener): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $condition = $tokens[$opener]['scope_condition'] ?? null;
        $isCaseBlock = is_int($condition) && in_array($tokens[$condition]['code'], [T_CASE, T_DEFAULT], true)
            && !self::wrapsCaseBody($phpcsFile, $opener);
        if ($tokens[$opener]['code'] !== T_OPEN_CURLY_BRACKET || ($condition !== null && !$isCaseBlock)) {
            return null;
        }

        $closer = $tokens[$opener]['bracket_closer'] ?? $tokens[$opener]['scope_closer'] ?? null;
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        $startsStatement = $previous === false || in_array($tokens[$previous]['code'], self::STATEMENT_STARTS, true);

        return $startsStatement && is_int($closer) && $tokens[$closer]['code'] === T_CLOSE_CURLY_BRACKET
            ? $closer
            : null;
    }

    /**
     * Check whether a token ends a `->__toString()` call.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the token.
     * @return bool True if it does.
     */
    public static function endsToStringCall(File $phpcsFile, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();

        return $end >= 4 && $tokens[$end]['code'] === T_CLOSE_PARENTHESIS
            && $tokens[$end - 1]['code'] === T_OPEN_PARENTHESIS && $tokens[$end - 2]['code'] === T_STRING
            && strtolower($tokens[$end - 2]['content']) === '__tostring'
            && $tokens[$end - 3]['code'] === T_OBJECT_OPERATOR;
    }
}
