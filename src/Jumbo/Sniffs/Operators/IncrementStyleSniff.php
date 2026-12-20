<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Operators;

use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Lists;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;

/**
 * Requires a standalone increment or decrement to be written after its variable: `$i++;`, not `++$i;`, and an increment
 * or decrement in place of adding or subtracting 1: `$i++;`, not `$i += 1;`.
 *
 * PER Coding Style 3.1 has no rule for these, so they're extra rules. Each has its own code:
 * - PreIncrement: from Laravel Pint's `increment_style` (post). A standalone one is a statement of its own, or a `for`
 *   loop's step, where its value isn't used, so the two forms do the same. One whose value is used, as in
 *   `$x = ++$i`, is left alone. Fixed.
 * - IncrementAssignment: `$i += 1`, `$i -= 1`, `$i = $i + 1` or `$i = $i - 1`, for a variable. It replaces
 *   Squiz.Operators.IncrementDecrementUsage's Found code, which reports the same, but has no fix. It's fixed only when
 *   standalone, and when `$i` is certainly a number, as `++` does nothing to a `bool` or `null` where `+= 1` gives `1`
 *   or `2`, and increments the letters of a string. That's when `$i` is a parameter typed `int` or `float`, or every
 *   write to it in the function is a number: a numeric literal, or arithmetic on `$i` and numeric literals. Nothing
 *   else may write to it: not `&`, `global`, `static`, `foreach`, `list()`, a call that may take it by reference, or
 *   `extract()`, `eval()`, `include` or a variable variable in the function. A decrement also needs `$i` to be
 *   defined, as `--` does nothing to `null` where `-= 1` gives `-1`: a typed parameter, or a first use that assigns it
 *   a number, directly in the function's body.
 * - NotStandalone: an increment or decrement whose value is used, as in `$items[$i++] = $value;`. It replaces
 *   SlevomatCodingStandard.Operators.RequireOnlyStandaloneIncrementAndDecrementOperators, which reports the same, but
 *   has no fix. A prefix one is fixed by moving it to a statement before, and a postfix one to a statement after, so
 *   the example becomes `$items[$i] = $value;` and `$i++;`. That's done only for a plain variable in a function,
 *   named only once in the statement, which is a whole statement of its own, not `return`, `throw` or a control
 *   structure's header, with nothing in it that may skip the increment, as `&&`, `??`, `?:`, `?->` or `match` can, or
 *   reach the variable another way, as a closure, `compact()` or a variable variable can. The function can't make the
 *   variable a reference or a global either. Unlike Slevomat's, a `for` loop's step with several, as in `$i++, $j--`,
 *   counts as standalone, as their values aren't used.
 */
class IncrementStyleSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_PRE_INCREMENT = 'PreIncrement';
    public const string CODE_INCREMENT_ASSIGNMENT = 'IncrementAssignment';
    public const string CODE_NOT_STANDALONE = 'NotStandalone';

    /**
     * The tokens after which a standalone increment starts, as Slevomat's sniff reads it.
     */
    private const array STANDALONE_STARTS = [
        T_SEMICOLON => T_SEMICOLON,
        T_COLON => T_COLON,
        T_OPEN_CURLY_BRACKET => T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET => T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG => T_OPEN_TAG,
    ];

    /**
     * The tokens in a statement that may skip an increment, or reach its variable another way.
     */
    private const array UNSAFE_IN_STATEMENT = Tokens::INCLUDE_TOKENS + [
        T_BOOLEAN_AND => T_BOOLEAN_AND,
        T_BOOLEAN_OR => T_BOOLEAN_OR,
        T_LOGICAL_AND => T_LOGICAL_AND,
        T_LOGICAL_OR => T_LOGICAL_OR,
        T_LOGICAL_XOR => T_LOGICAL_XOR,
        T_COALESCE => T_COALESCE,
        T_COALESCE_EQUAL => T_COALESCE_EQUAL,
        T_INLINE_THEN => T_INLINE_THEN,
        T_INLINE_ELSE => T_INLINE_ELSE,
        T_NULLSAFE_OBJECT_OPERATOR => T_NULLSAFE_OBJECT_OPERATOR,
        T_MATCH => T_MATCH,
        T_FN => T_FN,
        T_CLOSURE => T_CLOSURE,
        T_ANON_CLASS => T_ANON_CLASS,
        T_YIELD => T_YIELD,
        T_YIELD_FROM => T_YIELD_FROM,
        T_EVAL => T_EVAL,
        T_DOLLAR => T_DOLLAR,
        T_HEREDOC => T_HEREDOC,
    ];

    /**
     * The keywords a statement can't start with, as nothing can come after it, it isn't an expression, or it's the body
     * of a control structure without braces.
     */
    private const array UNMOVABLE_STARTS = [
        T_RETURN => T_RETURN,
        T_THROW => T_THROW,
        T_EXIT => T_EXIT,
        T_BREAK => T_BREAK,
        T_CONTINUE => T_CONTINUE,
        T_GOTO => T_GOTO,
        T_GLOBAL => T_GLOBAL,
        T_STATIC => T_STATIC,
        T_UNSET => T_UNSET,
        T_IF => T_IF,
        T_ELSEIF => T_ELSEIF,
        T_ELSE => T_ELSE,
        T_FOR => T_FOR,
        T_FOREACH => T_FOREACH,
        T_WHILE => T_WHILE,
        T_DO => T_DO,
    ];

    /**
     * The tokens a numeric value can be made of, given numeric variables, other than empty tokens.
     */
    private const array NUMERIC_TOKENS = Tokens::ARITHMETIC_TOKENS + [
        T_LNUMBER => T_LNUMBER,
        T_DNUMBER => T_DNUMBER,
        T_VARIABLE => T_VARIABLE,
        T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS,
        T_CLOSE_PARENTHESIS => T_CLOSE_PARENTHESIS,
    ];

    /**
     * The assignment operators that keep a number a number, given a numeric value.
     */
    private const array NUMERIC_ASSIGNMENTS = [
        T_EQUAL => T_EQUAL,
        T_PLUS_EQUAL => T_PLUS_EQUAL,
        T_MINUS_EQUAL => T_MINUS_EQUAL,
        T_MUL_EQUAL => T_MUL_EQUAL,
        T_DIV_EQUAL => T_DIV_EQUAL,
        T_MOD_EQUAL => T_MOD_EQUAL,
        T_POW_EQUAL => T_POW_EQUAL,
    ];

    /**
     * The tokens before a variable that may write to it.
     */
    private const array WRITING_BEFORE = [
        T_BITWISE_AND => T_BITWISE_AND,
        T_GLOBAL => T_GLOBAL,
        T_STATIC => T_STATIC,
        T_AS => T_AS,
        T_DOUBLE_ARROW => T_DOUBLE_ARROW,
    ];

    /**
     * The tokens after a variable that use it as an array or object, which a number isn't.
     */
    private const array NOT_NUMERIC_AFTER = [
        T_OPEN_SQUARE_BRACKET => T_OPEN_SQUARE_BRACKET,
        T_OPEN_CURLY_BRACKET => T_OPEN_CURLY_BRACKET,
        T_OBJECT_OPERATOR => T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR => T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON => T_DOUBLE_COLON,
        T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS,
    ];

    /**
     * The tokens a variable can be made of, after its first token.
     *
     * @var list<int|string>
     */
    private const array VARIABLE_TOKENS = [
        T_VARIABLE,
        T_STRING,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_CURLY_BRACKET,
    ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_INC, T_DEC, T_EQUAL, T_PLUS_EQUAL, T_MINUS_EQUAL];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if (!in_array($tokens[$stackPtr]['code'], [T_INC, T_DEC], true)) {
            self::checkAssignment($phpcsFile, $stackPtr);
            return;
        }

        if (self::checkStandalone($phpcsFile, $stackPtr)) {
            return;
        }

        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if (
            $start === false
            || !in_array($tokens[$start]['code'], [T_VARIABLE, T_STRING, T_SELF, T_STATIC, T_PARENT], true)
        ) {
            return;
        }

        $end = self::findVariableEnd($phpcsFile, $start);
        if (
            !FunctionCallHelper::isStatement($phpcsFile, $stackPtr, $end)
            && !self::isForStep($phpcsFile, $stackPtr, $end)
        ) {
            return;
        }

        $operator = $tokens[$stackPtr]['content'];
        $variable = $phpcsFile->getTokensAsString($start, $end - $start + 1);
        $error = 'Write a standalone increment or decrement after its variable; expected %s but found %s';
        $data = ["{$variable}{$operator}", "{$operator}{$variable}"];
        if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $stackPtr + 1, $start) !== false) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_PRE_INCREMENT, $data);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_PRE_INCREMENT, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $stackPtr; $i < $start; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->addContent($end, $operator);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report an increment or decrement whose value is used, as Slevomat's
     * RequireOnlyStandaloneIncrementAndDecrementOperators does, and fix it where that's safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @return bool True if it was reported, so it isn't standalone.
     */
    private static function checkStandalone(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        $variableEnd = IdentificatorHelper::findEndPointer($phpcsFile, $next);
        $isPost = $variableEnd === null;
        if ($isPost) {
            $variableEnd = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
            $variableStart = IdentificatorHelper::findStartPointer($phpcsFile, $variableEnd) ?? $variableEnd;
            [$start, $end] = [$variableStart, $stackPtr];
        } else {
            $variableStart = $next;
            [$start, $end] = [$stackPtr, $variableEnd];
        }

        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);
        $afterOwner = ($after === false) ? null : ($tokens[$after]['parenthesis_owner'] ?? null);
        $isStandalone = $before !== false && isset(self::STANDALONE_STARTS[$tokens[$before]['code']])
            && $after !== false
            && ($tokens[$after]['code'] === T_SEMICOLON
                || ($tokens[$after]['code'] === T_CLOSE_PARENTHESIS && is_int($afterOwner)
                    && in_array($tokens[$afterOwner]['code'], [T_FOR, T_WHILE], true)));
        if ($isStandalone || self::isForStep($phpcsFile, $start, $end)) {
            return false;
        }

        $kind = ($isPost ? 'Post' : 'Pre') . (($tokens[$stackPtr]['code'] === T_INC) ? '-increment' : '-decrement');
        $error = '%s operator should be used only as single instruction.';
        [$from, $to] = $isPost ? [$variableEnd + 1, $stackPtr - 1] : [$stackPtr + 1, $variableStart - 1];
        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $from, $to + 1) !== false;
        $statement = $variableStart === $variableEnd && !$hasComment
            ? self::findMovableStatement($phpcsFile, $variableStart)
            : null;
        if ($statement === null) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_NOT_STANDALONE, [$kind]);
            return true;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_NOT_STANDALONE, [$kind])) {
            return true;
        }

        [$statementStart, $semicolon, $indent] = $statement;
        $increment = "{$tokens[$variableStart]['content']}{$tokens[$stackPtr]['content']};";
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stackPtr, '');
        for ($i = $from; $i <= $to; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        if ($isPost) {
            $phpcsFile->fixer->addContent($semicolon, "{$phpcsFile->eolChar}{$indent}{$increment}");
        } else {
            $phpcsFile->fixer->addContentBefore($statementStart, "{$increment}{$phpcsFile->eolChar}{$indent}");
        }

        $phpcsFile->fixer->endChangeset();

        return true;
    }

    /**
     * Find the statement an increment of a plain variable is in, if the increment can be moved out of it safely.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $variable The position of the variable.
     * @return ?array{int, int, string} The statement's first token, its semicolon, and the indent of its line; or null
     *     if the increment can't be moved.
     */
    private static function findMovableStatement(File $phpcsFile, int $variable): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $name = $tokens[$variable]['content'];
        $function = self::findFunction($tokens[$variable]);
        if ($tokens[$variable]['code'] !== T_VARIABLE || $name === '$this' || $function === null) {
            return null;
        }

        $start = self::findStatementEdge($phpcsFile, $variable, -1);
        $semicolon = self::findStatementEdge($phpcsFile, $variable, 1);
        if (
            $start === null || $semicolon === null || $tokens[$semicolon]['code'] !== T_SEMICOLON
            || isset(self::UNMOVABLE_STARTS[$tokens[$start]['code']])
            || !self::isAlone($phpcsFile, $start, $semicolon, $name)
            || !self::isPlainLocal($phpcsFile, $function, $name)
        ) {
            return null;
        }

        // The statement starts its line, and nothing but the line break follows its semicolon.
        $lineStart = $start;
        while ($lineStart > 0 && $tokens[$lineStart - 1]['line'] === $tokens[$start]['line']) {
            $lineStart--;
        }

        $afterSemicolon = $phpcsFile->findNext(T_WHITESPACE, $semicolon + 1, null, true);
        $isLineStart
            = $lineStart === $start || ($tokens[$lineStart]['code'] === T_WHITESPACE && $lineStart + 1 === $start);
        if (
            !$isLineStart
            || ($afterSemicolon !== false && $tokens[$afterSemicolon]['line'] === $tokens[$semicolon]['line'])
        ) {
            return null;
        }

        $indent = ($tokens[$lineStart]['code'] === T_WHITESPACE) ? $tokens[$lineStart]['content'] : '';

        return [$start, $semicolon, $indent];
    }

    /**
     * Find the first token or the semicolon of the statement a token is in, skipping anything in brackets. A token in a
     * control structure's header has no statement to move out of.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param int $step -1 for the first token, 1 for the semicolon.
     * @return ?int The position, or null if there's no such statement.
     */
    private static function findStatementEdge(File $phpcsFile, int $stackPtr, int $step): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $count = count($tokens);
        $closerKeys = ['parenthesis_closer', 'bracket_closer'];
        $openerKeys = ['parenthesis_opener', 'bracket_opener'];
        for ($i = $stackPtr + $step; $i >= 0 && $i < $count; $i += $step) {
            $token = $tokens[$i];
            $code = $token['code'];
            $isBlockBrace = in_array($code, [T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET], true)
                && isset($token['scope_condition']);
            $isBoundary = in_array($code, [T_SEMICOLON, T_OPEN_TAG, T_CLOSE_TAG], true) || $isBlockBrace
                || ($code === T_COLON && isset($token['scope_condition']));
            if ($isBoundary && $step === 1) {
                return $i;
            }

            if ($isBoundary) {
                $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, null, true);

                return ($first === false) ? null : $first;
            }

            // A bracket on the far side of the token is skipped whole. One around it is passed, unless it's a control
            // structure's header.
            foreach ($step === 1 ? $closerKeys : $openerKeys as $key) {
                $match = $token[$key] ?? null;
                if (is_int($match) && ($step === 1 ? $match > $i : $match < $i)) {
                    $i = $match;
                    continue 2;
                }
            }

            if (isset($token['parenthesis_owner']) && $token['parenthesis_owner'] !== $i) {
                return null;
            }
        }

        return null;
    }

    /**
     * Check that a statement names a variable only once, and has nothing that may skip an increment or reach the
     * variable another way.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of its semicolon.
     * @param string $name The variable's name.
     * @return bool True if it does.
     */
    private static function isAlone(File $phpcsFile, int $start, int $end, string $name): bool
    {
        $tokens = $phpcsFile->getTokens();
        $uses = 0;
        for ($i = $start; $i < $end; $i++) {
            $code = $tokens[$i]['code'];
            if (isset(self::UNSAFE_IN_STATEMENT[$code])) {
                return false;
            }

            $isNameCall = $code === T_STRING
                && in_array(strtolower($tokens[$i]['content']), ['compact', 'extract', 'get_defined_vars'], true);
            if ($isNameCall) {
                return false;
            }

            if ($code === T_VARIABLE && $tokens[$i]['content'] === $name) {
                $uses++;
            } elseif (
                $code === T_DOUBLE_QUOTED_STRING
                && preg_match('/\\$' . preg_quote(substr($name, 1), '/') . '\\b/', $tokens[$i]['content']) === 1
            ) {
                $uses++;
            }
        }

        return $uses === 1;
    }

    /**
     * Check that nothing in a function can make a variable a reference or a global, so no call can reach it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function's or closure's keyword.
     * @param string $name The variable's name.
     * @return bool True if nothing can.
     */
    private static function isPlainLocal(File $phpcsFile, int $function, string $name): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach ($phpcsFile->getMethodParameters($function) as $parameter) {
            if ($parameter['name'] === $name && $parameter['pass_by_reference']) {
                return false;
            }
        }

        $opener = $tokens[$function]['parenthesis_opener'] ?? $function;
        for ($i = $opener; $i < $tokens[$function]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] !== T_VARIABLE || $tokens[$i]['content'] !== $name) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
            if (
                $previous !== false && in_array($tokens[$previous]['code'], [T_BITWISE_AND, T_GLOBAL, T_STATIC], true)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Report adding or subtracting 1 from a variable, as Squiz.Operators.IncrementDecrementUsage does, and fix it to an
     * increment or decrement where that's safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the assignment operator.
     */
    private static function checkAssignment(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $variable = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($variable === false || $tokens[$variable]['code'] !== T_VARIABLE) {
            return;
        }

        // A variable's whole name may start before it, as in `self::$count`. In `$$name`, it's the name of another.
        $start = IdentificatorHelper::findStartPointer($phpcsFile, $variable) ?? $variable;
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $isPlain = $start === $variable;
        if (
            ($previous !== false && $tokens[$previous]['code'] === T_DOLLAR)
            || (!$isPlain && $tokens[$stackPtr]['code'] === T_EQUAL)
        ) {
            return;
        }

        $closers = [T_SEMICOLON, T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_CURLY_BRACKET];
        $end = $phpcsFile->findNext($closers, $stackPtr);
        $operator = ($end === false) ? null : self::readStep($phpcsFile, $stackPtr, $variable, $end);
        if ($end === false || $operator === null) {
            return;
        }

        $name = $phpcsFile->getTokensAsString($start, $variable - $start + 1);
        $last = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $end - 1, null, true);
        $isStandalone
            = FunctionCallHelper::isStatement($phpcsFile, $start, $last) || self::isForStep($phpcsFile, $start, $last);
        $expected = $isStandalone ? "{$name}{$operator}{$operator}" : "{$operator}{$operator}{$name}";
        $kind = ($operator === '+') ? 'Increment' : 'Decrement';
        $error = '%s operators should be used where possible; found "%s" but expected "%s"';
        $data = [$kind, $phpcsFile->getTokensAsString($start, $last - $start + 1), $expected];
        $isSimple = $isPlain && self::isSimpleStep($phpcsFile, $stackPtr, $variable, $last);
        if (!$isStandalone || !$isSimple || !self::isCertainlyNumber($phpcsFile, $variable, $operator === '-')) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_INCREMENT_ASSIGNMENT, $data);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_INCREMENT_ASSIGNMENT, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($variable, $expected);
        for ($i = $variable + 1; $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Read the step of an assignment that adds or subtracts 1 from its variable, as Squiz's sniff reads it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the assignment operator.
     * @param int $variable The position of the variable assigned to.
     * @param int $end The position of the token that ends the value.
     * @return ?string `+` or `-`, or null if it's anything else.
     */
    private static function readStep(File $phpcsFile, int $stackPtr, int $variable, int $end): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $allowed = Tokens::EMPTY_TOKENS + [T_LNUMBER => T_LNUMBER, T_VARIABLE => T_VARIABLE, T_PLUS => T_PLUS]
            + [T_MINUS => T_MINUS, T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS];
        if ($phpcsFile->findNext($allowed, $stackPtr + 1, $end, true) !== false) {
            return null;
        }

        $variables = [];
        $numbers = [];
        for ($i = $stackPtr + 1; $i < $end; $i++) {
            if ($tokens[$i]['code'] === T_VARIABLE) {
                $variables[] = $i;
            } elseif ($tokens[$i]['code'] === T_LNUMBER) {
                $numbers[] = $i;
            }
        }

        $isEqual = $tokens[$stackPtr]['code'] === T_EQUAL;
        $isSameVariable = $isEqual
            ? count($variables) === 1 && $tokens[$variables[0]]['content'] === $tokens[$variable]['content']
            : $variables === [];
        if (!$isSameVariable || count($numbers) !== 1 || $tokens[$numbers[0]]['content'] !== '1') {
            return null;
        }

        $operatorPtr = $stackPtr;
        if ($isEqual && isset($variables[0])) {
            $sign = $phpcsFile->findNext([T_PLUS, T_MINUS], $variables[0] + 1, $numbers[0]);
            $isNegated = $phpcsFile->findNext(T_MINUS, $stackPtr + 1, $variables[0]) !== false;
            if ($sign === false || $isNegated) {
                return null;
            }

            $operatorPtr = $sign;
        }

        // Each minus sign on the 1 turns the step round, as in `$i - -1`.
        $operator = $tokens[$operatorPtr]['content'][0];
        $isNegative = false;
        for ($i = $operatorPtr + 1; $i < $numbers[0]; $i++) {
            $isNegative = $tokens[$i]['code'] === T_MINUS ? !$isNegative : $isNegative;
        }

        return $isNegative ? (($operator === '+') ? '-' : '+') : $operator;
    }

    /**
     * Check whether a step is written simply, so the fix can be trusted: `$i += 1`, `$i -= 1`, `$i = $i + 1` or
     * `$i = $i - 1`, with no parentheses, sign or comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the assignment operator.
     * @param int $variable The position of the variable assigned to.
     * @param int $last The position of the value's last token.
     * @return bool True if it is.
     */
    private static function isSimpleStep(File $phpcsFile, int $stackPtr, int $variable, int $last): bool
    {
        $tokens = $phpcsFile->getTokens();
        $codes = [];
        for ($i = $variable + 1; $i <= $last; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']])) {
                return false;
            }

            if ($tokens[$i]['code'] !== T_WHITESPACE && $i !== $stackPtr) {
                $codes[] = $tokens[$i]['code'];
            }
        }

        return $codes === [T_LNUMBER]
            || ($tokens[$stackPtr]['code'] === T_EQUAL && count($codes) === 3 && $codes[0] === T_VARIABLE
                && in_array($codes[1], [T_PLUS, T_MINUS], true) && $codes[2] === T_LNUMBER);
    }

    /**
     * Check whether a variable is certainly a number where it's used: a parameter typed `int` or `float`, or a variable
     * every write to which in its function is a number.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $variable The position of the variable.
     * @param bool $mustBeDefined Whether it must also be defined, as for a decrement.
     * @return bool True if it is.
     */
    private static function isCertainlyNumber(File $phpcsFile, int $variable, bool $mustBeDefined): bool
    {
        $tokens = $phpcsFile->getTokens();
        $function = self::findFunction($tokens[$variable]);
        if ($function === null || !isset($tokens[$function]['scope_opener'], $tokens[$function]['scope_closer'])) {
            return false;
        }

        $name = $tokens[$variable]['content'];
        $isDefined = false;
        foreach ($phpcsFile->getMethodParameters($function) as $parameter) {
            if ($parameter['name'] !== $name) {
                continue;
            }

            if (
                !in_array(strtolower($parameter['type_hint']), ['int', 'float'], true) || $parameter['nullable_type']
                || $parameter['pass_by_reference'] || $parameter['variable_length']
                || strtolower(ltrim($parameter['default'] ?? '', '\\')) === 'null'
            ) {
                return false;
            }

            $isDefined = true;
        }

        $opener = $tokens[$function]['scope_opener'];
        $closer = $tokens[$function]['scope_closer'];
        $isFirst = true;
        for ($i = $opener + 1; $i < $closer; $i++) {
            if (!self::isSafeToken($phpcsFile, $i)) {
                return false;
            }

            if ($tokens[$i]['code'] !== T_VARIABLE || $tokens[$i]['content'] !== $name) {
                continue;
            }

            if (self::findFunction($tokens[$i]) !== $function) {
                continue;
            }

            if (!self::isNumericUse($phpcsFile, $i)) {
                return false;
            }

            if ($isFirst) {
                $isFirst = false;
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, null, true);
                $conditions = array_keys($tokens[$i]['conditions']);
                $isDefined = $isDefined
                    || ($next !== false && $tokens[$next]['code'] === T_EQUAL && end($conditions) === $function
                        && !isset($tokens[$i]['nested_parenthesis']));
            }
        }

        return $isDefined || !$mustBeDefined;
    }

    /**
     * Check that a token in a function can't write to a variable by its name: `extract()`, `eval()`, `include`,
     * `require`, a variable variable or `goto`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it can't.
     */
    private static function isSafeToken(File $phpcsFile, int $stackPtr): bool
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        $unsafe = Tokens::INCLUDE_TOKENS + [T_EVAL => T_EVAL, T_DOLLAR => T_DOLLAR, T_GOTO => T_GOTO];
        if (isset($unsafe[$token['code']])) {
            return false;
        }

        return $token['code'] !== T_STRING || strtolower($token['content']) !== 'extract'
            || FunctionCallHelper::globalFunctionName($phpcsFile, $stackPtr) !== 'extract';
    }

    /**
     * Check that a use of a variable keeps it a number: a read, or a write of a number, and not a use that could write
     * anything else to it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it does.
     */
    private static function isNumericUse(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if (
            ($previous !== false && isset(self::WRITING_BEFORE[$tokens[$previous]['code']]))
            || ($next !== false && isset(self::NOT_NUMERIC_AFTER[$tokens[$next]['code']]))
        ) {
            return false;
        }

        // An element of a short list is written to.
        $container = TokenHelper::findContainer($phpcsFile, $stackPtr);
        if (
            $container !== null && $tokens[$container]['code'] === T_OPEN_SHORT_ARRAY
            && Lists::isShortList($phpcsFile, $container)
        ) {
            return false;
        }

        // In a call's parentheses, it may be taken by reference, and in a list or foreach, written to.
        $parentheses = $tokens[$stackPtr]['nested_parenthesis'] ?? [];
        foreach (is_array($parentheses) ? array_keys($parentheses) : [] as $parenthesis) {
            if (!is_int($parenthesis)) {
                continue;
            }

            $owner = $tokens[$parenthesis]['parenthesis_owner'] ?? null;
            $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $parenthesis - 1, null, true);
            $beforeCode = ($before === false) ? null : $tokens[$before]['code'];
            if (is_int($owner) ? $tokens[$owner]['code'] === T_FOREACH : !self::isGroupingBefore($beforeCode)) {
                return false;
            }
        }

        $nextCode = ($next === false) ? null : $tokens[$next]['code'];
        if ((!is_int($nextCode) && !is_string($nextCode)) || !isset(Tokens::ASSIGNMENT_TOKENS[$nextCode])) {
            return true;
        }

        return isset(self::NUMERIC_ASSIGNMENTS[$nextCode])
            && self::isNumericValue($phpcsFile, $next, $tokens[$stackPtr]['content']);
    }

    /**
     * Check whether the token before an opening parenthesis makes it a grouping, a condition, `isset()` or `empty()`,
     * not a call, `list()`, `unset()` or `array()`.
     *
     * @param int|string|null $code The code of the token before it.
     * @return bool True if it does.
     */
    private static function isGroupingBefore(int|string|null $code): bool
    {
        $calls = Tokens::NAME_TOKENS + [T_VARIABLE => T_VARIABLE, T_CLOSE_PARENTHESIS => T_CLOSE_PARENTHESIS]
            + [T_CLOSE_SQUARE_BRACKET => T_CLOSE_SQUARE_BRACKET, T_CLOSE_CURLY_BRACKET => T_CLOSE_CURLY_BRACKET]
            + [T_UNSET => T_UNSET, T_LIST => T_LIST, T_ARRAY => T_ARRAY, T_SELF => T_SELF, T_STATIC => T_STATIC]
            + [T_PARENT => T_PARENT, T_NEW => T_NEW, T_USE => T_USE];

        return $code !== null && !isset($calls[$code]);
    }

    /**
     * Check whether the value of an assignment is a number, given that its variable is: numeric literals, the variable
     * itself, arithmetic and parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $assignment The position of the assignment operator.
     * @param string $name The variable's name.
     * @return bool True if it is.
     */
    private static function isNumericValue(File $phpcsFile, int $assignment, string $name): bool
    {
        $tokens = $phpcsFile->getTokens();
        $depth = 0;
        $count = 0;
        for ($i = $assignment + 1; isset($tokens[$i]); $i++) {
            $code = $tokens[$i]['code'];
            if ($depth === 0 && in_array($code, [T_SEMICOLON, T_COMMA, T_CLOSE_PARENTHESIS], true)) {
                return $count > 0;
            }

            if (isset(Tokens::EMPTY_TOKENS[$code])) {
                continue;
            }

            if (!isset(self::NUMERIC_TOKENS[$code]) || ($code === T_VARIABLE && $tokens[$i]['content'] !== $name)) {
                return false;
            }

            $depth += ($code === T_OPEN_PARENTHESIS) ? 1 : (($code === T_CLOSE_PARENTHESIS) ? -1 : 0);
            $count++;
        }

        return false;
    }

    /**
     * Find the function or closure a token's variables belong to.
     *
     * @param array<string, mixed> $token The token.
     * @return ?int The position of the function's or closure's keyword, or null at file scope.
     */
    private static function findFunction(array $token): ?int
    {
        $function = null;
        foreach (is_array($token['conditions'] ?? null) ? $token['conditions'] : [] as $pointer => $code) {
            if (in_array($code, [T_FUNCTION, T_CLOSURE], true)) {
                $function = $pointer;
            }
        }

        return is_int($function) ? $function : null;
    }

    /**
     * Find the last token of the variable an increment applies to, such as the `]` of `$a['b']`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the variable's first token.
     * @return int The position of its last token.
     */
    private static function findVariableEnd(File $phpcsFile, int $start): int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $start;
        for ($i = $start + 1; isset($tokens[$i]); $i++) {
            if (!in_array($tokens[$i]['code'], self::VARIABLE_TOKENS, true)) {
                break;
            }

            $end = $tokens[$i]['bracket_closer'] ?? $i;
            $i = $end;
        }

        return $end;
    }

    /**
     * Check whether an increment is a whole expression in a `for` loop's step, where its value isn't used.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return bool True if it is.
     */
    private static function isForStep(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $openers = array_keys($tokens[$start]['nested_parenthesis'] ?? []);
        $opener = end($openers);
        $owner = is_int($opener) ? ($tokens[$opener]['parenthesis_owner'] ?? null) : null;
        if (!is_int($opener) || !is_int($owner) || $tokens[$owner]['code'] !== T_FOR) {
            return false;
        }

        $semicolons = 0;
        for ($i = $opener + 1; $i < $start; $i++) {
            $semicolons += $tokens[$i]['code'] === T_SEMICOLON ? 1 : 0;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);

        return $semicolons === 2 && $previous !== false && $next !== false
            && in_array($tokens[$previous]['code'], [T_SEMICOLON, T_COMMA], true)
            && in_array($tokens[$next]['code'], [T_COMMA, T_CLOSE_PARENTHESIS], true);
    }
}
