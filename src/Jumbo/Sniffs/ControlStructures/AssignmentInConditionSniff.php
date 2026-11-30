<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Warns about an assignment to a variable in a control structure's condition, which may be a typo for a comparison,
 * and moves it to a statement before the structure where that's safe.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule. It replaces
 * Generic.CodeAnalysis.AssignmentInCondition, which reports the same assignments, with the same message and codes,
 * Found and FoundInWhileCondition, but has no fix.
 *
 * The fix is made only where the assignment always runs, and runs first:
 * - The structure is an `if`, `switch` or `match`. In a `while` or `for`, it runs on each pass, and in an `elseif` or
 *   `case`, only when the branches before fail.
 * - The `if` or `switch` starts its statement, so not `else if`. A `match` starts its statement, or follows `return` or
 *   `$variable =`, so nothing else in the statement runs before it.
 * - The assignment is the whole condition, or its leftmost operand, in parentheses, so nothing runs before it, and it
 *   isn't after `&&`, `||` or `??`, which may skip it.
 * - The assignment is to a plain variable, which takes its place in the condition. Reading anything else again, such as
 *   `$items[next()]`, could have a side effect.
 * - There's no comment in the assignment's value.
 *
 * So `if (($user = $repository->find($id)) !== null && $user->isActive()) {` becomes
 * `$user = $repository->find($id);`, then `if ($user !== null && $user->isActive()) {`.
 */
class AssignmentInConditionSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_FOUND = 'Found';
    public const string CODE_FOUND_IN_WHILE_CONDITION = 'FoundInWhileCondition';

    /**
     * The tokens after which an `if`, `switch` or `match` starts its statement.
     */
    private const array STATEMENT_STARTS = [
        T_SEMICOLON => T_SEMICOLON,
        T_OPEN_CURLY_BRACKET => T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET => T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG => T_OPEN_TAG,
        T_COLON => T_COLON,
    ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_IF, T_ELSEIF, T_FOR, T_SWITCH, T_CASE, T_WHILE, T_MATCH];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $range = self::findCondition($phpcsFile, $stackPtr);
        if ($range === null) {
            return;
        }

        [$opener, $closer] = $range;
        $tokens = $phpcsFile->getTokens();
        $assignments = Tokens::ASSIGNMENT_TOKENS;
        unset($assignments[T_DOUBLE_ARROW]);
        $starts = Tokens::BOOLEAN_OPERATORS + [T_SEMICOLON => T_SEMICOLON, T_OPEN_PARENTHESIS => T_OPEN_PARENTHESIS];
        $code = ($tokens[$stackPtr]['code'] === T_WHILE) ? self::CODE_FOUND_IN_WHILE_CONDITION : self::CODE_FOUND;
        $error = 'Variable assignment found within a condition. Did you mean to do a comparison ?';

        // As in the Generic sniff: each assignment whose left side ends with a variable or `]`.
        $startPos = $opener;
        $assignment = $phpcsFile->findNext($assignments, ($opener + 1), $closer);
        while ($assignment !== false) {
            $conditionStart = $phpcsFile->findPrevious($starts, ($assignment - 1), $startPos);
            $conditionStart = ($conditionStart === false) ? $startPos : $conditionStart;
            $target = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($assignment - 1), $conditionStart, true);
            if ($target !== false && in_array($tokens[$target]['code'], [T_VARIABLE, T_CLOSE_SQUARE_BRACKET], true)) {
                $move = self::findMove($phpcsFile, $stackPtr, $opener, $assignment, $target);
                if ($move === null) {
                    $phpcsFile->addWarning($error, $assignment, $code);
                } elseif ($phpcsFile->addFixableWarning($error, $assignment, $code)) {
                    self::move($phpcsFile, $stackPtr, $target, $move);
                }
            }

            $startPos = $assignment;
            $assignment = $phpcsFile->findNext($assignments, ($assignment + 1), $closer);
        }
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

        $first = $phpcsFile->findNext(T_SEMICOLON, ($token['parenthesis_opener'] + 1), $token['parenthesis_closer']);
        $second = ($first === false)
            ? false
            : $phpcsFile->findNext(T_SEMICOLON, ($first + 1), $token['parenthesis_closer']);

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
        for ($i = ($opener + 1); $i < $target; $i++) {
            if ($tokens[$i]['code'] === T_OPEN_PARENTHESIS) {
                $group = $i;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                return null;
            }
        }

        $groupCloser = $tokens[$group]['parenthesis_closer'] ?? null;
        $valueEnd = is_int($groupCloser)
            ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($groupCloser - 1), $assignment, true)
            : false;
        if (
            !is_int($groupCloser) || $valueEnd === false || $valueEnd === $assignment
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($assignment + 1), $groupCloser) !== false
        ) {
            return null;
        }

        // The whole condition: the assignment's own tokens. A leftmost operand: its parentheses too.
        return ($group === $opener) ? [$target, $valueEnd, $valueEnd] : [$group, $groupCloser, $valueEnd];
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
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if ($tokens[$stackPtr]['code'] === T_MATCH && $previous !== false) {
            if ($tokens[$previous]['code'] === T_RETURN) {
                $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($previous - 1), null, true);
            } elseif ($tokens[$previous]['code'] === T_EQUAL) {
                $variable = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($previous - 1), null, true);
                $isVariable = $variable !== false && $tokens[$variable]['code'] === T_VARIABLE;
                $previous
                    = $isVariable ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($variable - 1), null, true) : 0;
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
        $statement = $phpcsFile->getTokensAsString($target, ($valueEnd - $target + 1));

        // The statement the structure starts, back past `return` or `$variable =` for a `match`.
        $start = $phpcsFile->findStartOfStatement($stackPtr);
        $lineStart = $start;
        while ($lineStart > 0 && $tokens[$lineStart - 1]['line'] === $tokens[$start]['line']) {
            $lineStart--;
        }

        $indent = ($tokens[$lineStart]['code'] === T_WHITESPACE) ? $tokens[$lineStart]['content'] : '';
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($start, "{$statement};{$phpcsFile->eolChar}{$indent}");
        $phpcsFile->fixer->replaceToken($first, $tokens[$target]['content']);
        for ($i = ($first + 1); $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
