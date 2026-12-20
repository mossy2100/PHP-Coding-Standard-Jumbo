<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\VariableUseHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks where an assignment is: one in a condition, which may be a typo for a comparison, and one inside a statement
 * or a larger expression, which is easy to miss.
 *
 * Each place has its own code, and a property to turn its check off:
 *
 * - InCondition (`checkInCondition`): a warning for an assignment to a variable, element, or property in the condition
 *   of an `if`, `elseif`, `switch`, `match` or `case`, or in a `for` loop's middle part. It's moved to a statement
 *   before the structure where that's safe: an `if`, `switch` or `match` that starts its statement, or a `match` after
 *   `return` or `$variable =`, an assignment to a plain variable that's the whole condition or its leftmost operand, so
 *   nothing runs before it and nothing can skip it, with no `and`, `or` or `xor` after its value, no comment in it, and
 *   nothing later in the condition that writes to the variable. So `if (($user = $repository->find($id)) !== null) {`
 *   becomes `$user = $repository->find($id);`, then `if ($user !== null) {`.
 * - InWhileCondition (`checkInWhileCondition`): a warning for one in a `while` or `do ... while` condition, where it
 *   runs on each pass. Not fixed. It has its own code, as `while ($line = fgets($handle))` is an idiom some allow.
 * - InStatement (`checkInStatement`): an assignment after `return`, `echo`, `print`, `throw`, `yield` or
 *   `yield from`, as in `return $total = 5;`. It's moved to a statement before, leaving its variable in its place:
 *   `$total = 5;`, then `return $total;`. It runs first and always, so that's safe where the keyword starts a
 *   statement of its own line, ending with `;`, the target is a plain variable, so reading it again gives the value
 *   assigned, the value ends at the `;` or at a comma in `echo`, not at `and`, `or` or `xor`, and there's no comment
 *   in it.
 * - InExpression (`checkInExpression`): any other assignment that doesn't start its statement, as in
 *   `$a = $b = foo();`, `foo($a = 1)` or `[$b = 1]`. A chain that's a whole statement, on lines of its own, is split
 *   from the innermost out, `$b = foo();` then `$a = $b;`, where every target but the first is a plain variable, so
 *   reading it again gives the value assigned, the first is a variable or a property read through names, and no
 *   comment is between the targets.
 *
 * As before, an assignment in a `for` loop's first or last part, a default value, a property's declaration, or after a
 * ternary's `?` or `:` is allowed. An assignment in a condition is only ever reported as InCondition or
 * InWhileCondition.
 *
 * PER Coding Style 3.1 has no rule for these, so this is an extra rule. It replaces
 * Generic.CodeAnalysis.AssignmentInCondition and Squiz.PHP.DisallowMultipleAssignments, neither of which has a fix, and
 * which both reported an assignment in an `if` condition.
 *
 * @phpstan-type Chain array{
 *     targets: list<array{int, int}>,
 *     value: array{int, int},
 *     start: int,
 *     semicolon: int,
 *     indent: int,
 * }
 */
class AssignmentPlacementSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_IN_CONDITION = 'InCondition';
    public const string CODE_IN_WHILE_CONDITION = 'InWhileCondition';
    public const string CODE_IN_STATEMENT = 'InStatement';
    public const string CODE_IN_EXPRESSION = 'InExpression';

    /**
     * The tokens a statement can start after. A `:` is the end of a `case`'s label.
     */
    private const array STATEMENT_STARTS = [
        T_SEMICOLON => T_SEMICOLON,
        T_OPEN_CURLY_BRACKET => T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET => T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG => T_OPEN_TAG,
        T_COLON => T_COLON,
    ];

    /**
     * The tokens that can be part of a variable's name, before it, as the Squiz sniff reads them.
     */
    private const array NAME_PARTS = Tokens::EMPTY_TOKENS + Tokens::NAME_TOKENS + [
        T_DOUBLE_COLON => T_DOUBLE_COLON,
        T_ASPERAND => T_ASPERAND,
        T_DOLLAR => T_DOLLAR,
        T_SELF => T_SELF,
        T_PARENT => T_PARENT,
        T_STATIC => T_STATIC,
    ];

    /**
     * The tokens that can come before an assignment that's first on its line, as the Squiz sniff reads them.
     */
    private const array FIRST_BEFORE = [
        T_VARIABLE => T_VARIABLE,
        T_OPEN_TAG => T_OPEN_TAG,
        T_GOTO_COLON => T_GOTO_COLON,
        T_INLINE_THEN => T_INLINE_THEN,
        T_INLINE_ELSE => T_INLINE_ELSE,
        T_SEMICOLON => T_SEMICOLON,
        T_CLOSE_PARENTHESIS => T_CLOSE_PARENTHESIS,
        T_ELSE => T_ELSE,
        T_DO => T_DO,
    ];

    /**
     * The tokens a chain's first target can be made of, other than empty tokens.
     */
    private const array FIRST_TARGET_TOKENS = [
        T_VARIABLE => T_VARIABLE,
        T_STRING => T_STRING,
        T_OBJECT_OPERATOR => T_OBJECT_OPERATOR,
        T_DOUBLE_COLON => T_DOUBLE_COLON,
        T_SELF => T_SELF,
        T_STATIC => T_STATIC,
        T_PARENT => T_PARENT,
    ];

    /**
     * The keywords an assignment can follow to be InStatement.
     */
    private const array STATEMENT_KEYWORDS = [
        T_RETURN => T_RETURN,
        T_ECHO => T_ECHO,
        T_PRINT => T_PRINT,
        T_THROW => T_THROW,
        T_YIELD => T_YIELD,
        T_YIELD_FROM => T_YIELD_FROM,
    ];

    /**
     * The operators that bind more loosely than `=`, so an assignment's value ends before one.
     */
    private const array LOOSER_THAN_ASSIGNMENT
        = [T_LOGICAL_AND => T_LOGICAL_AND, T_LOGICAL_OR => T_LOGICAL_OR, T_LOGICAL_XOR => T_LOGICAL_XOR];

    /**
     * Whether to report an assignment in the condition of an `if`, `elseif`, `switch`, `match` or `case`, or in a `for`
     * loop's middle part.
     */
    public bool $checkInCondition = true;

    /**
     * Whether to report an assignment in a `while` or `do ... while` condition.
     */
    public bool $checkInWhileCondition = true;

    /**
     * Whether to report an assignment after `return`, `echo`, `print`, `throw`, `yield` or `yield from`.
     */
    public bool $checkInStatement = true;

    /**
     * Whether to report any other assignment that doesn't start its statement.
     */
    public bool $checkInExpression = true;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_IF, T_ELSEIF, T_FOR, T_SWITCH, T_CASE, T_WHILE, T_MATCH, T_EQUAL];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_EQUAL) {
            $this->checkExpression($phpcsFile, $stackPtr);
        } else {
            $this->checkCondition($phpcsFile, $stackPtr);
        }
    }

    /**
     * Report each assignment in a structure's condition, as Generic.CodeAnalysis.AssignmentInCondition does, and also
     * one to a property. One in a function inside the condition isn't in the condition itself.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the structure's keyword.
     */
    private function checkCondition(File $phpcsFile, int $stackPtr): void
    {
        $isWhile = $phpcsFile->getTokens()[$stackPtr]['code'] === T_WHILE;
        if ($isWhile ? !$this->checkInWhileCondition : !$this->checkInCondition) {
            return;
        }

        $range = self::findCondition($phpcsFile, $stackPtr);
        if ($range === null) {
            return;
        }

        [$opener, $closer] = $range;
        $tokens = $phpcsFile->getTokens();
        $assignments = Tokens::ASSIGNMENT_TOKENS;
        unset($assignments[T_DOUBLE_ARROW]);
        $starts = Tokens::BOOLEAN_OPERATORS + [T_SEMICOLON => T_SEMICOLON, T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS];
        $code = $isWhile ? self::CODE_IN_WHILE_CONDITION : self::CODE_IN_CONDITION;
        $error = 'Variable assignment found within a condition. Did you mean to do a comparison ?';

        $startPos = $opener;
        $assignment = $phpcsFile->findNext($assignments, $opener + 1, $closer);
        while ($assignment !== false) {
            $conditionStart = $phpcsFile->findPrevious($starts, $assignment - 1, $startPos);
            $conditionStart = ($conditionStart === false) ? $startPos : $conditionStart;
            $target = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $assignment - 1, $conditionStart, true);
            $isReported = $target !== false && self::endsTarget($phpcsFile, $target)
                && !self::isInNestedFunction($phpcsFile, $assignment, $opener);
            if ($isReported) {
                $move = self::findMove($phpcsFile, $stackPtr, $opener, $assignment, $target);
                if ($move === null) {
                    $phpcsFile->addWarning($error, $assignment, $code);
                } elseif ($phpcsFile->addFixableWarning($error, $assignment, $code)) {
                    self::move($phpcsFile, $stackPtr, $target, $move);
                }
            }

            $startPos = $assignment;
            $assignment = $phpcsFile->findNext($assignments, $assignment + 1, $closer);
        }
    }

    /**
     * Check whether a token ends what an assignment is to: a variable, a `]`, or a property's name, as in `$a->b` or
     * `$a->{$b}`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it does.
     */
    private static function endsTarget(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];
        if ($code === T_CLOSE_CURLY_BRACKET) {
            return TokenHelper::isNameBrace($phpcsFile, $stackPtr);
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);

        return $code === T_VARIABLE || $code === T_CLOSE_SQUARE_BRACKET
            || ($code === T_STRING && $previous !== false
                && in_array($tokens[$previous]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true));
    }

    /**
     * Check whether a token is in a closure's or anonymous class's body, or any function's parameter list, that's
     * inside a condition.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param int $conditionStart The position of the token before the condition.
     * @return bool True if it is.
     */
    private static function isInNestedFunction(File $phpcsFile, int $stackPtr, int $conditionStart): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach ($tokens[$stackPtr]['conditions'] as $scope => $code) {
            if ($scope > $conditionStart && ($code === T_CLOSURE || $code === T_ANON_CLASS)) {
                return true;
            }
        }

        foreach (array_keys($tokens[$stackPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            $isParameterList = is_int($owner) && in_array($tokens[$owner]['code'], [T_FN, T_CLOSURE, T_FUNCTION], true);
            if ($opener > $conditionStart && $isParameterList) {
                return true;
            }
        }

        return false;
    }

    /**
     * Report an assignment that doesn't start its statement, as Squiz.PHP.DisallowMultipleAssignments does, unless it's
     * in a condition, which checkCondition() reports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     */
    private function checkExpression(File $phpcsFile, int $stackPtr): void
    {
        if (self::isAllowedPlace($phpcsFile, $stackPtr) || self::isInCondition($phpcsFile, $stackPtr)) {
            return;
        }

        $variable = self::findVariable($phpcsFile, $stackPtr);
        if ($variable === null) {
            return;
        }

        // As in the Squiz sniff: what's before the variable must start the statement, or be one of a few tokens.
        $tokens = $phpcsFile->getTokens();
        $start = $phpcsFile->findStartOfStatement($variable);
        $before = (int) $phpcsFile->findPrevious(self::NAME_PARTS, $variable - 1, null, true);
        if (
            $before < $start && $tokens[$before]['code'] !== T_OPEN_PARENTHESIS
            && $tokens[$before]['code'] !== T_OPEN_SQUARE_BRACKET
        ) {
            $before = $start;
        }

        $owner = $tokens[$before]['parenthesis_owner'] ?? null;
        if ($tokens[$before]['code'] === T_OPEN_PARENTHESIS && is_int($owner) && $tokens[$owner]['code'] === T_FOR) {
            return;
        }

        // PHP_CodeSniffer gives a function no scope when a parameter's default is a heredoc, so its `}` isn't taken for
        // the end of a statement.
        $isAfterBlock
            = $tokens[$before]['code'] === T_CLOSE_CURLY_BRACKET && !TokenHelper::isNameBrace($phpcsFile, $before);
        if (
            $isAfterBlock || isset(self::FIRST_BEFORE[$tokens[$before]['code']])
            || isset(self::NAME_PARTS[$tokens[$before]['code']])
        ) {
            return;
        }

        if (isset(self::STATEMENT_KEYWORDS[$tokens[$before]['code']])) {
            if ($this->checkInStatement) {
                self::reportInStatement($phpcsFile, $stackPtr, $before, $variable);
            }

            return;
        }

        if (!$this->checkInExpression) {
            return;
        }

        $chain = self::findChain($phpcsFile, $stackPtr);
        $error = 'The assignment to %s is inside a larger expression. Make it a statement of its own.';
        $data = [self::targetCode($phpcsFile, $variable, $stackPtr)];
        $code = self::CODE_IN_EXPRESSION;
        $fix = FixerHelper::addFixableErrorIf($phpcsFile, $chain !== null, $error, $stackPtr, $code, $data);
        if ($fix && $chain !== null) {
            self::split($phpcsFile, $chain);
        }
    }

    /**
     * Report an assignment after a statement keyword, and move it to a statement before where that's safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @param int $keyword The position of the keyword.
     * @param int $variable The position of the variable assigned to.
     */
    private static function reportInStatement(File $phpcsFile, int $stackPtr, int $keyword, int $variable): void
    {
        $error = 'The assignment to %s follows %s. Make it a statement of its own.';
        $data = [
            self::targetCode($phpcsFile, $variable, $stackPtr),
            strtolower($phpcsFile->getTokens()[$keyword]['content']),
        ];
        $valueEnd = self::findStatementValueEnd($phpcsFile, $stackPtr, $keyword, $variable);
        $code = self::CODE_IN_STATEMENT;
        $fix = FixerHelper::addFixableErrorIf($phpcsFile, $valueEnd !== null, $error, $stackPtr, $code, $data);
        if (!$fix || $valueEnd === null) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $keyword));
        $assignment = $phpcsFile->getTokensAsString($variable, $valueEnd - $variable + 1);
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($keyword, "{$assignment};{$phpcsFile->eolChar}{$indent}");
        FixerHelper::blankBetween($phpcsFile, $variable, $valueEnd + 1);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Get the code of what an assignment is to, on one line, for a message.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $variable The position of the variable it starts with.
     * @param int $stackPtr The position of the `=`.
     * @return string The code, such as `$total` or `$this->total`.
     */
    private static function targetCode(File $phpcsFile, int $variable, int $stackPtr): string
    {
        $code = $phpcsFile->getTokensAsString($variable, $stackPtr - $variable);

        return trim((string) preg_replace('/\s+/', ' ', $code));
    }

    /**
     * Find the last token of the value of an assignment after a statement keyword, if it can be moved to a statement
     * before: the keyword starts a statement of its own line, ending with `;`, the target is a plain variable, and the
     * value ends at the `;`, or at a comma in `echo`, not at a `=>` or an `and`, with no comment in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @param int $keyword The position of the keyword.
     * @param int $variable The position of the variable assigned to.
     * @return ?int The position of the value's last token, or null if it can't be moved.
     */
    private static function findStatementValueEnd(File $phpcsFile, int $stackPtr, int $keyword, int $variable): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $keyword - 1, null, true);
        $afterVariable = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $variable + 1, null, true);
        $beforeVariable = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $variable - 1, null, true);
        $valueStart = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if (
            ($previous !== false && !isset(self::STATEMENT_STARTS[$tokens[$previous]['code']]))
            || !LayoutHelper::startsLine($phpcsFile, $keyword) || $tokens[$variable]['content'] === '$this'
            || $afterVariable !== $stackPtr || $beforeVariable !== $keyword || $valueStart === false
            || $tokens[$valueStart]['code'] === T_BITWISE_AND
        ) {
            return null;
        }

        // The value runs to the `;`, or to a comma in `echo`, skipping brackets. The statement must end with `;`.
        $isEcho = $tokens[$keyword]['code'] === T_ECHO;
        $end = null;
        $count = count($tokens);
        for ($i = $stackPtr + 1; $i < $count; $i++) {
            $code = $tokens[$i]['code'];
            if ($end === null && ($code === T_SEMICOLON || ($isEcho && $code === T_COMMA))) {
                $end = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
                if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $stackPtr + 1, $i) !== false) {
                    return null;
                }
            }

            if ($code === T_SEMICOLON) {
                return $end;
            }

            $endsValue = $code === T_COMMA || $code === T_DOUBLE_ARROW || isset(self::LOOSER_THAN_ASSIGNMENT[$code]);
            if ($end === null && $endsValue) {
                return null;
            }

            if ($code === T_CLOSE_TAG) {
                return null;
            }

            $closer = $tokens[$i]['parenthesis_closer'] ?? $tokens[$i]['bracket_closer'] ?? $tokens[$i]['scope_closer']
                ?? null;
            if (is_int($closer) && $closer > $i) {
                $i = $closer;
            }
        }

        return null;
    }

    /**
     * Check whether an assignment is in a condition that checkCondition() reads: an `if`, `elseif`, `switch`, `match`
     * or `while` condition, a `for` loop's middle part, or between a `case` and its `:`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return bool True if it is.
     */
    private static function isInCondition(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_keys($tokens[$stackPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (!is_int($owner) || !is_int($opener) || self::isInNestedFunction($phpcsFile, $stackPtr, $opener)) {
                continue;
            }

            if (in_array($tokens[$owner]['code'], [T_IF, T_ELSEIF, T_SWITCH, T_MATCH, T_WHILE], true)) {
                return true;
            }

            $range = ($tokens[$owner]['code'] === T_FOR) ? self::findCondition($phpcsFile, $owner) : null;
            if ($range !== null && $stackPtr > $range[0] && $stackPtr < $range[1]) {
                return true;
            }
        }

        $find = [T_CASE, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_COLON];
        $case = $phpcsFile->findPrevious($find, $stackPtr - 1);
        $caseOpener = ($case === false) ? null : ($tokens[$case]['scope_opener'] ?? null);

        return $case !== false && $tokens[$case]['code'] === T_CASE && is_int($caseOpener) && $caseOpener > $stackPtr;
    }

    /**
     * Find the tokens either side of a structure's condition, as the Generic sniff reads them: a `for` loop's second
     * expression, from a `case` to its `:`, and otherwise the parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the structure's keyword.
     * @return ?array{int, int} The positions of the tokens before and after the condition, or null if it has none.
     */
    private static function findCondition(File $phpcsFile, int $stackPtr): ?array
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        if ($token['code'] === T_CASE) {
            return isset($token['scope_opener']) ? [$stackPtr, $token['scope_opener']] : null;
        }

        if (!isset($token['parenthesis_opener'], $token['parenthesis_closer'])) {
            return null;
        }

        if ($token['code'] !== T_FOR) {
            return [$token['parenthesis_opener'], $token['parenthesis_closer']];
        }

        $first = $phpcsFile->findNext(T_SEMICOLON, $token['parenthesis_opener'] + 1, $token['parenthesis_closer']);
        $second
            = ($first === false) ? false : $phpcsFile->findNext(T_SEMICOLON, $first + 1, $token['parenthesis_closer']);

        return ($first === false || $second === false) ? null : [$first, $second];
    }

    /**
     * Find what to move, if the assignment can be moved before the structure safely.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the structure's keyword.
     * @param int $opener The position of the condition's opening parenthesis.
     * @param int $assignment The position of the assignment operator.
     * @param int $target The position of the variable assigned to.
     * @return ?array{int, int, int} The first and last tokens of the parentheses around the assignment, or of the
     *     assignment itself if it's the whole condition, and the last token of its value; or null if it can't be moved.
     */
    private static function findMove(File $phpcsFile, int $stackPtr, int $opener, int $assignment, int $target): ?array
    {
        $tokens = $phpcsFile->getTokens();
        if (
            !in_array($tokens[$stackPtr]['code'], [T_IF, T_SWITCH, T_MATCH], true)
            || $tokens[$target]['code'] !== T_VARIABLE || !self::startsStatement($phpcsFile, $stackPtr)
        ) {
            return null;
        }

        // Only parentheses can come before the variable, and the innermost one holds the assignment.
        $group = $opener;
        for ($i = $opener + 1; $i < $target; $i++) {
            if ($tokens[$i]['code'] === T_OPEN_PARENTHESIS) {
                $group = $i;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                return null;
            }
        }

        $groupCloser = $tokens[$group]['parenthesis_closer'] ?? null;
        $valueEnd = is_int($groupCloser)
            ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $groupCloser - 1, $assignment, true)
            : false;
        $commentStart = $group === $opener ? $target : $group;
        if (
            !is_int($groupCloser) || $valueEnd === false || $valueEnd === $assignment
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $commentStart, $groupCloser) !== false
            || self::hasLooserOperator($phpcsFile, $assignment + 1, $groupCloser)
            || self::isWrittenLater($phpcsFile, $target, $groupCloser, (int) $tokens[$opener]['parenthesis_closer'])
        ) {
            return null;
        }

        // The whole condition: the assignment's own tokens. A leftmost operand: its parentheses too.
        return ($group === $opener) ? [$target, $valueEnd, $valueEnd] : [$group, $groupCloser, $valueEnd];
    }

    /**
     * Check whether an expression has an `and`, `or` or `xor` outside any brackets, which ends an assignment's value.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of the token after it.
     * @return bool True if it has.
     */
    private static function hasLooserOperator(File $phpcsFile, int $start, int $end): bool
    {
        $isLooser = static fn(array $token): bool => isset(self::LOOSER_THAN_ASSIGNMENT[$token['code']]);

        return TokenHelper::findNextAtLevel($phpcsFile, $start, $end, $isLooser) !== null;
    }

    /**
     * Check whether the rest of a condition writes to a variable. PHP may read the variable only after that, so
     * `($a = foo()) === ($a = foo())` compares the two values, and `$a === ($a = foo())` doesn't.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $variable The position of the variable.
     * @param int $start The position to start looking at.
     * @param int $end The position to stop before.
     * @return bool True if it does.
     */
    private static function isWrittenLater(File $phpcsFile, int $variable, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i < $end; $i++) {
            $isUse = $tokens[$i]['code'] === T_VARIABLE && $tokens[$i]['content'] === $tokens[$variable]['content'];
            if ($isUse && VariableUseHelper::isWritten($phpcsFile, $i, $i) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a structure starts its statement, or for a `match`, follows only `return` or `$variable =`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the structure's keyword.
     * @return bool True if it does.
     */
    private static function startsStatement(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($tokens[$stackPtr]['code'] === T_MATCH && $previous !== false) {
            if ($tokens[$previous]['code'] === T_RETURN) {
                $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $previous - 1, null, true);
            } elseif ($tokens[$previous]['code'] === T_EQUAL) {
                $variable = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $previous - 1, null, true);
                if ($variable === false || $tokens[$variable]['code'] !== T_VARIABLE) {
                    return false;
                }

                $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $variable - 1, null, true);
            }
        }

        return $previous === false || isset(self::STATEMENT_STARTS[$tokens[$previous]['code']]);
    }

    /**
     * Move an assignment to a statement before the one its structure starts, leaving its variable in its place.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the structure's keyword.
     * @param int $target The position of the variable assigned to.
     * @param array{int, int, int} $move The tokens to replace, and the last token of the value.
     */
    private static function move(File $phpcsFile, int $stackPtr, int $target, array $move): void
    {
        [$first, $last, $valueEnd] = $move;
        $tokens = $phpcsFile->getTokens();
        $statement = $phpcsFile->getTokensAsString($target, $valueEnd - $target + 1);

        // The statement the structure starts, back past `return` or `$variable =` for a `match`.
        $start = $phpcsFile->findStartOfStatement($stackPtr);
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $start));
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($start, "{$statement};{$phpcsFile->eolChar}{$indent}");
        $phpcsFile->fixer->replaceToken($first, $tokens[$target]['content']);
        FixerHelper::blankBetween($phpcsFile, $first, $last + 1);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether an assignment is in a place the Squiz sniff allows: a default value or a property's declaration.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return bool True if it is.
     */
    private static function isAllowedPlace(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $function = $phpcsFile->findPrevious([T_FUNCTION, T_CLOSURE, T_FN], $stackPtr - 1, null, false, null, true);
        if ($function !== false) {
            $opener = $tokens[$function]['parenthesis_opener'] ?? null;
            $closer = $tokens[$function]['parenthesis_closer'] ?? null;
            if (!is_int($opener) || !is_int($closer) || ($opener < $stackPtr && $closer > $stackPtr)) {
                return true;
            }
        }

        $conditions = array_keys($tokens[$stackPtr]['conditions']);
        $deepest = end($conditions);
        if (!is_int($deepest) || !isset(Tokens::OO_SCOPE_TOKENS[$tokens[$deepest]['code']])) {
            return false;
        }

        // PHP_CodeSniffer gives a property hook's body no scope, so code in one looks like it's directly in the class.
        foreach (PropertyHookHelper::findHookScopes($phpcsFile) as $opener => $closer) {
            if ($opener > $deepest && $opener < $stackPtr && $closer > $stackPtr) {
                return false;
            }
        }

        return true;
    }

    /**
     * Find the variable an assignment is to, as the Squiz sniff does: back along the statement, skipping brackets, to a
     * variable that isn't a dynamic property's name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return ?int The position of the variable, or null if there's none.
     */
    private static function findVariable(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $stackPtr - 1; $i > 0; $i--) {
            $code = $tokens[$i]['code'];
            if (in_array($code, [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_TAG], true)) {
                return null;
            }

            $opener = $tokens[$i]['parenthesis_opener'] ?? null;
            if (is_int($opener) && $opener < $i) {
                $i = $opener;
                continue;
            }

            if (isset($tokens[$i]['bracket_opener']) && is_int($tokens[$i]['bracket_opener'])) {
                $i = $tokens[$i]['bracket_opener'];
                continue;
            }

            if ($code === T_VARIABLE) {
                $previous = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
                if ($tokens[$previous]['code'] !== T_OBJECT_OPERATOR) {
                    return $i;
                }

                $i = $previous;
            }
        }

        return null;
    }

    /**
     * Find the chain of assignments a reported one is in, if it can be split safely.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the reported `=`.
     * @return ?Chain The first and last tokens of each target, in order, and of the value, the statement's first token
     *     and semicolon, and the indent of its line; or null if it can't be split.
     */
    private static function findChain(File $phpcsFile, int $stackPtr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $start = $phpcsFile->findStartOfStatement($stackPtr);
        $semicolon = $phpcsFile->findEndOfStatement($stackPtr);
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        if (
            $tokens[$semicolon]['code'] !== T_SEMICOLON
            || ($previous !== false && !isset(self::STATEMENT_STARTS[$tokens[$previous]['code']]))
        ) {
            return null;
        }

        // The targets: the first, of variable and name tokens, then each plain variable before an `=`.
        $targets = [];
        $equal = $phpcsFile->findNext(T_EQUAL, $start, $semicolon);
        if (
            $equal === false
            || $phpcsFile->findNext(self::FIRST_TARGET_TOKENS + Tokens::EMPTY_TOKENS, $start, $equal, true) !== false
        ) {
            return null;
        }

        $targets[] = [$start, (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $equal - 1, null, true)];
        while (true) {
            $next = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $equal + 1, null, true);
            $after = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next + 1, null, true);
            if ($tokens[$next]['code'] !== T_VARIABLE || $tokens[$after]['code'] !== T_EQUAL) {
                break;
            }

            if ($tokens[$next]['content'] === '$this') {
                return null;
            }

            $targets[] = [$next, $next];
            $equal = $after;
        }

        // A variable assigned to twice is probably a typo for another, which splitting the chain would hide.
        $names = array_map(
            static fn(array $target): string => $phpcsFile->getTokensAsString($target[0], $target[1] - $target[0] + 1),
            $targets,
        );
        if (array_unique($names) !== $names) {
            return null;
        }

        $valueStart = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $equal + 1, null, true);
        $valueEnd = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $semicolon - 1, null, true);
        if (
            count($targets) < 2 || $equal < $stackPtr || $tokens[$valueStart]['code'] === T_BITWISE_AND
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start, $valueStart) !== false
            || self::hasLooserOperator($phpcsFile, $valueStart, $semicolon)
        ) {
            return null;
        }

        // The statement starts its line, and nothing but the line break follows its semicolon.
        $afterSemicolon = $phpcsFile->findNext(T_WHITESPACE, $semicolon + 1, null, true);
        if (
            !LayoutHelper::startsLine($phpcsFile, $start)
            || ($afterSemicolon !== false && $tokens[$afterSemicolon]['line'] === $tokens[$semicolon]['line'])
        ) {
            return null;
        }

        return [
            'targets' => $targets,
            'value' => [$valueStart, $valueEnd],
            'start' => $start,
            'semicolon' => $semicolon,
            'indent' => LayoutHelper::lineIndent($phpcsFile, $start),
        ];
    }

    /**
     * Split a chain of assignments into one statement each, from the innermost out.
     *
     * @param File $phpcsFile The file being scanned.
     * @param Chain $chain The chain.
     */
    private static function split(File $phpcsFile, array $chain): void
    {
        $names = [];
        foreach ($chain['targets'] as [$first, $last]) {
            $names[] = $phpcsFile->getTokensAsString($first, $last - $first + 1);
        }

        [$valueStart, $valueEnd] = $chain['value'];
        $value = $phpcsFile->getTokensAsString($valueStart, $valueEnd - $valueStart + 1);
        $statements = [];
        for ($index = count($names) - 1; $index >= 0; $index--) {
            $statements[]
                = "{$names[$index]} = " . (($index === (count($names) - 1)) ? $value : $names[$index + 1]) . ';';
        }

        $break = $phpcsFile->eolChar . str_repeat(' ', $chain['indent']);
        FixerHelper::replaceRange($phpcsFile, $chain['start'], $chain['semicolon'], implode($break, $statements));
    }
}
