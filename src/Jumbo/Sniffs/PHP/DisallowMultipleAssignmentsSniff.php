<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires an assignment to be the first thing on its line, so `$a = $b = 1` is reported, and splits a chain of
 * assignments where that's safe.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule. It replaces
 * Squiz.PHP.DisallowMultipleAssignments, which reports the same assignments, with the same message and codes, Found and
 * FoundInControlStructure, but has no fix. As there, an assignment in a `for` loop's first part, a `while` condition, a
 * default value or a property's declaration is allowed.
 *
 * The fix assigns from the innermost out: `$a = $b = foo();` becomes `$b = foo();`, then `$a = $b;`. It's made only
 * for a chain that's a whole statement, on lines of its own, where every target but the first is a plain variable, so
 * reading it again gives the value assigned. A property can go through a hook or `__set()`, which may store a different
 * value. The first target is a variable, or a property read through names only, so nothing in it runs before the value
 * where it ran after. There's no comment between the targets.
 *
 * @phpstan-type Chain array{
 *     targets: list<array{int, int}>,
 *     value: array{int, int},
 *     start: int,
 *     semicolon: int,
 *     indent: string,
 * }
 */
class DisallowMultipleAssignmentsSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_FOUND = 'Found';
    public const string CODE_FOUND_IN_CONTROL_STRUCTURE = 'FoundInControlStructure';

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
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_EQUAL];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (self::isAllowedPlace($phpcsFile, $stackPtr)) {
            return;
        }

        $variable = self::findVariable($phpcsFile, $stackPtr);
        if ($variable === null) {
            return;
        }

        // As in the Squiz sniff: what's before the variable must start the statement, or be one of a few tokens.
        $tokens = $phpcsFile->getTokens();
        $start = $phpcsFile->findStartOfStatement($variable);
        $before = (int) $phpcsFile->findPrevious(self::NAME_PARTS, ($variable - 1), null, true);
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

        if (isset(self::FIRST_BEFORE[$tokens[$before]['code']]) || isset(self::NAME_PARTS[$tokens[$before]['code']])) {
            return;
        }

        $error = 'Assignments must be the first block of code on a line';
        $code = self::isInControlStructure($phpcsFile, $stackPtr)
            ? self::CODE_FOUND_IN_CONTROL_STRUCTURE
            : self::CODE_FOUND;
        $chain = ($code === self::CODE_FOUND) ? self::findChain($phpcsFile, $stackPtr) : null;
        if ($chain === null) {
            $phpcsFile->addError($error, $stackPtr, $code);
            return;
        }

        if ($phpcsFile->addFixableError($error, $stackPtr, $code)) {
            self::split($phpcsFile, $chain);
        }
    }

    /**
     * Check whether an assignment is in a place the Squiz sniff allows: a default value, a `while` condition, or a
     * property's declaration.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return bool True if it is.
     */
    private static function isAllowedPlace(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $function = $phpcsFile->findPrevious([T_FUNCTION, T_CLOSURE, T_FN], ($stackPtr - 1), null, false, null, true);
        if ($function !== false) {
            $opener = $tokens[$function]['parenthesis_opener'] ?? null;
            $closer = $tokens[$function]['parenthesis_closer'] ?? null;
            if (!is_int($opener) || !is_int($closer) || ($opener < $stackPtr && $closer > $stackPtr)) {
                return true;
            }
        }

        foreach (array_keys($tokens[$stackPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (is_int($owner) && $tokens[$owner]['code'] === T_WHILE) {
                return true;
            }
        }

        $conditions = array_keys($tokens[$stackPtr]['conditions']);
        $deepest = end($conditions);

        return is_int($deepest) && isset(Tokens::OO_SCOPE_TOKENS[$tokens[$deepest]['code']]);
    }

    /**
     * Find the variable an assignment is to, as the Squiz sniff does: back along the statement, skipping brackets, to
     * a variable that isn't a dynamic property's name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return ?int The position of the variable, or null if there's none.
     */
    private static function findVariable(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = ($stackPtr - 1); $i > 0; $i--) {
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
                $previous = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($i - 1), null, true);
                if ($tokens[$previous]['code'] !== T_OBJECT_OPERATOR) {
                    return $i;
                }

                $i = $previous;
            }
        }

        return null;
    }

    /**
     * Check whether an assignment is in the parentheses of an `if`, `elseif`, `switch`, `for` or `match`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `=`.
     * @return bool True if it is.
     */
    private static function isInControlStructure(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_keys($tokens[$stackPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (is_int($owner) && in_array($tokens[$owner]['code'], [T_IF, T_ELSEIF, T_SWITCH, T_FOR, T_MATCH], true)) {
                return true;
            }
        }

        return false;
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
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($start - 1), null, true);
        $starts = [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_OPEN_TAG];
        if (
            $tokens[$semicolon]['code'] !== T_SEMICOLON
            || ($previous !== false && !in_array($tokens[$previous]['code'], $starts, true))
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

        $targets[] = [$start, (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($equal - 1), null, true)];
        while (true) {
            $next = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($equal + 1), null, true);
            $after = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($next + 1), null, true);
            if ($tokens[$next]['code'] !== T_VARIABLE || $tokens[$after]['code'] !== T_EQUAL) {
                break;
            }

            if ($tokens[$next]['content'] === '$this') {
                return null;
            }

            $targets[] = [$next, $next];
            $equal = $after;
        }

        $valueStart = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($equal + 1), null, true);
        $valueEnd = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($semicolon - 1), null, true);
        if (
            count($targets) < 2 || $equal < $stackPtr || $tokens[$valueStart]['code'] === T_BITWISE_AND
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start, $valueStart) !== false
        ) {
            return null;
        }

        // The statement starts its line, and nothing but the line break follows its semicolon.
        $lineStart = $start;
        while ($lineStart > 0 && $tokens[$lineStart - 1]['line'] === $tokens[$start]['line']) {
            $lineStart--;
        }

        $isLineStart
            = $lineStart === $start || ($tokens[$lineStart]['code'] === T_WHITESPACE && $lineStart + 1 === $start);
        $afterSemicolon = $phpcsFile->findNext(T_WHITESPACE, ($semicolon + 1), null, true);
        if (
            !$isLineStart
            || ($afterSemicolon !== false && $tokens[$afterSemicolon]['line'] === $tokens[$semicolon]['line'])
        ) {
            return null;
        }

        return [
            'targets' => $targets,
            'value' => [$valueStart, $valueEnd],
            'start' => $start,
            'semicolon' => $semicolon,
            'indent' => ($tokens[$lineStart]['code'] === T_WHITESPACE) ? $tokens[$lineStart]['content'] : '',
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
            $names[] = $phpcsFile->getTokensAsString($first, ($last - $first + 1));
        }

        [$valueStart, $valueEnd] = $chain['value'];
        $value = $phpcsFile->getTokensAsString($valueStart, ($valueEnd - $valueStart + 1));
        $statements = [];
        for ($index = (count($names) - 1); $index >= 0; $index--) {
            $statements[]
                = "{$names[$index]} = " . (($index === (count($names) - 1)) ? $value : $names[$index + 1]) . ';';
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile
            ->fixer
            ->replaceToken($chain['start'], implode("{$phpcsFile->eolChar}{$chain['indent']}", $statements));
        for ($i = ($chain['start'] + 1); $i <= $chain['semicolon']; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
