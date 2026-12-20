<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Formatting;

use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\Formatting\DisallowMultipleStatementsSniff as GenericSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Ensures each statement is on a line by itself, allowing the operations of an abstract or interface property.
 *
 * Generic.Formatting.DisallowMultipleStatements treats `{ get; set; }` on an abstract or interface property as two
 * statements on one line. PER Coding Style 3.1, section 4.10, requires them on one line. This sniff skips a semicolon
 * that ends a `get` or `set` operation when the previous one does too, and leaves everything else to the parent.
 *
 * It also skips a semicolon in the hooks of a promoted constructor parameter. Section 4.9 only allows a single short
 * hook on one line there, and Jumbo.Classes.PropertyHooks reports anything else, which a person has to move to the
 * class body. The parent's fix would split the hooks over lines first, leaving a layout nobody wants.
 *
 * The parent only compares the lines of two semicolons. So it misses a second statement that ends on a later line, as
 * in `$a = 1; foo(`, or has no semicolon, as in `$a = 1; if ($b) {`. This sniff reports every statement that starts
 * after a semicolon on the same line, and its fix keeps a comment between the two with the first. The parent does the
 * rest, such as a statement after a one-line block.
 *
 * A short echo tag is skipped, as Universal.PHP.OneStatementInShortEchoTag reports one with several statements.
 */
class DisallowMultipleStatementsSniff extends GenericSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (self::isInPromotedPropertyHook($phpcsFile, $stackPtr)) {
            return;
        }

        $openTag = $phpcsFile->findPrevious([T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], $stackPtr - 1);
        if ($openTag !== false && $phpcsFile->getTokens()[$openTag]['code'] === T_OPEN_TAG_WITH_ECHO) {
            return;
        }

        $prev = $phpcsFile->findPrevious(T_SEMICOLON, $stackPtr - 1);
        if (
            $prev !== false && self::endsHookOperation($phpcsFile, $stackPtr)
            && self::endsHookOperation($phpcsFile, $prev)
        ) {
            return;
        }

        // The parent reports a statement straight after another too, which this sniff already has.
        if ($prev === false || self::findStatementAfter($phpcsFile, $prev) === null) {
            parent::process($phpcsFile, $stackPtr);
        }

        self::checkStatementAfter($phpcsFile, $stackPtr);
    }

    /**
     * Find the first code after a semicolon, on its line, that isn't a closing brace or tag.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $semicolonPtr The position of the semicolon.
     * @return ?int The position, or null if there's none.
     */
    private static function findStatementAfter(File $phpcsFile, int $semicolonPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $semicolonPtr + 1, null, true);
        $isStatement = $next !== false && $tokens[$next]['line'] === $tokens[$semicolonPtr]['line']
            && !in_array($tokens[$next]['code'], [T_CLOSE_CURLY_BRACKET, T_CLOSE_TAG], true);

        return $isStatement ? $next : null;
    }

    /**
     * Report a statement that starts on a semicolon's line, after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $semicolonPtr The position of the semicolon.
     */
    private static function checkStatementAfter(File $phpcsFile, int $semicolonPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = self::findStatementAfter($phpcsFile, $semicolonPtr);

        // SlevomatCodingStandard.PHP.UselessSemicolon reports a doubled semicolon.
        if ($next === null || $tokens[$next]['code'] === T_SEMICOLON) {
            return;
        }

        // What follows `__halt_compiler();` is data, not code.
        if ($phpcsFile->findPrevious(T_HALT_COMPILER, $semicolonPtr - 1) !== false) {
            return;
        }

        // The semicolons in a for loop's parentheses separate expressions, not statements.
        if (self::isInForHeader($phpcsFile, $semicolonPtr)) {
            return;
        }

        $nextSemicolon = $phpcsFile->findNext(T_SEMICOLON, $next);
        if (
            $nextSemicolon !== false && self::endsHookOperation($phpcsFile, $semicolonPtr)
            && self::endsHookOperation($phpcsFile, $nextSemicolon)
        ) {
            return;
        }

        $error = 'Each PHP statement must be on a line by itself';
        if ($phpcsFile->findNext(T_PHPCS_IGNORE, $semicolonPtr + 1, $next) !== false) {
            $phpcsFile->addError($error, $next, 'SameLine');

            return;
        }

        if (!$phpcsFile->addFixableError($error, $next, 'SameLine')) {
            return;
        }

        // The line break goes before the statement, so a comment after the semicolon stays with the first statement.
        if ($tokens[$next - 1]['code'] === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($next - 1, $phpcsFile->eolChar);
        } else {
            $phpcsFile->fixer->addContentBefore($next, $phpcsFile->eolChar);
        }
    }

    /**
     * Check whether a semicolon is in a `for` loop's parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $semicolonPtr The position of the semicolon.
     * @return bool True if it is.
     */
    private static function isInForHeader(File $phpcsFile, int $semicolonPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_keys($tokens[$semicolonPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (is_int($owner) && $tokens[$owner]['code'] === T_FOR) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a semicolon is in a hook of a promoted constructor parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $semicolonPtr The position of the semicolon.
     * @return bool True if it's inside a function's parameter list, and inside a property's hook list there.
     */
    private static function isInPromotedPropertyHook(File $phpcsFile, int $semicolonPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_keys($tokens[$semicolonPtr]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (is_int($owner) && $tokens[$owner]['code'] === T_FUNCTION) {
                return PropertyHookHelper::isInsidePropertyHook($phpcsFile, $semicolonPtr);
            }
        }

        return false;
    }

    /**
     * Check whether a semicolon ends a bodiless hook operation, such as the `get;` in `{ get; set; }`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $semicolonPtr The position of the semicolon.
     * @return bool True if the semicolon follows `get` or `set` inside a property's hook list.
     */
    private static function endsHookOperation(File $phpcsFile, int $semicolonPtr): bool
    {
        $keyword = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $semicolonPtr - 1, null, true);

        return $keyword !== false && PropertyHookHelper::isHookName($phpcsFile, $keyword);
    }
}
