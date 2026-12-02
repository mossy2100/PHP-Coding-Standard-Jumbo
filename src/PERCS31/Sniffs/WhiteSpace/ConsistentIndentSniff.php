<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\WhiteSpace;

use PERCS31\Helpers\FixerHelper;
use PERCS31\Helpers\LayoutHelper;
use PERCS31\Helpers\OperatorHelper;
use PERCS31\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PhpCollective\Sniffs\WhiteSpace\ConsistentIndentSniff as PhpCollectiveSniff;
use PHPCSUtils\Utils\Conditions;

/**
 * Reports a line indented further than its scope, after a complete statement.
 *
 * PER Coding Style 3.1, section 2.4, sets an indent of 4 spaces for each level, and section 5 says a structure's body
 * is indented once. PERCS31.WhiteSpace.ScopeIndent reports too little indentation, and too much on a body's first line.
 * PhpCollective.WhiteSpace.ConsistentIndent reports a later line indented too far, when the line before it ends a
 * statement, including inside a property hook. It skips continuation lines, arrays, closures and switch cases, which it
 * can't judge safely.
 *
 * This subclass extends the operators that may start a continuation line, which are skipped, to every binary
 * operator section 6.4 allows a statement to be split at. The parent's list predates the pipe operator `|>`, so it
 * reported section 6.4's own example, and also missed `%`, `**`, `instanceof`, bitwise, comparison and assignment
 * operators, `::`, and the `=>` of an arrow function or a `match` arm.
 *
 * The parent skips the body of a closure, anonymous class or switch, as it counts levels from column 0, which is wrong
 * for one inside a split call. This sniff checks them, measuring from the line each one opens on.
 *
 * The parent never checks the first statement after an opening tag, as the tag's line doesn't end a statement. This
 * sniff does. Otherwise a first statement indented too far, and split over lines, passes, and
 * PERCS31.WhiteSpace.ScopeIndent then wants the next statement indented to match it, which this sniff undoes, so phpcbf
 * never finishes.
 *
 * It also skips the lines under a PHP opening tag that isn't at the start of its line, as in a template. The parent
 * measures from column 1, so it would report PHP indented to match the markup around it.
 *
 * The parent counts whole levels, rounding down, so a line indented 1 to 3 spaces too far passed, and its message gave
 * the indent as a number of levels. So this sniff makes the parent's check itself, in checkLine(), counting spaces. It
 * still extends the parent, for the methods that decide which lines can be judged. After a php-collective upgrade,
 * compare checkLine() with the parent's process().
 *
 * The parent skips a line that starts with a comment. PER has no rule for a comment's indent, so that stays the
 * default. With checkComments on, as in the Jumbo standard, a comment indented further than its scope after a complete
 * statement is reported too.
 *
 * Two more lines are checked, each indented exactly as section 2.4 sets: a value wrapped after `=>` in an array, once
 * past the key's line, and dead code after a `break` or other statement that ends a switch case, with no case to
 * measure from, level with that statement. A compound namespace's names are checked by
 * PERCS31.Namespaces.CompoundNamespaceLayout.
 */
class ConsistentIndentSniff extends PhpCollectiveSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_COMMENT = 'Comment';

    /**
     * Whether to report a comment indented further than its scope, after a complete statement. PER Coding Style has no
     * rule for a comment's indent, so it's off by default. The Jumbo standard turns it on.
     */
    public bool $checkComments = false;

    /**
     * Whether the last PHP opening tag was after the start of its line, as in a template.
     */
    private bool $isAfterIndentedTag = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_DOUBLE_ARROW];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent has no type, so int is a fatal.
    public function process(File $phpcsFile, $stackPtr): void
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        if ($token['code'] === T_DOUBLE_ARROW) {
            if (!$this->isAfterIndentedTag) {
                self::checkWrappedArrayValue($phpcsFile, $stackPtr);
            }

            return;
        }

        if ($token['code'] !== T_WHITESPACE) {
            $this->isAfterIndentedTag = $token['column'] > 1;
            return;
        }

        if ($this->isAfterIndentedTag) {
            return;
        }

        if ($this->checkComment($phpcsFile, $stackPtr)) {
            return;
        }

        // The parent skips these, as it assumes a fixed depth from column 0.
        $anchor = self::findAnchor($phpcsFile, $stackPtr);
        if ($anchor !== null) {
            $this->checkFromAnchor($phpcsFile, $stackPtr, $anchor);
            return;
        }

        $this->checkLine($phpcsFile, $stackPtr);
    }

    /**
     * Report a line indented further than its scope, when the line before it ends a statement.
     *
     * This is the parent's process(), from php-collective/code-sniffer 0.6.10, with its checks in the same order. It's
     * copied, not called, as the parent counts whole levels, rounding down, and builds its message from them. So it
     * passed a line indented 1 to 3 spaces too far, and reported 14 spaces as 12. Here the spaces are counted, so any
     * extra space is reported, with the real number.
     *
     * Two of the parent's checks are left out, as this sniff handles a closure, anonymous class or switch before it
     * gets here: the skip for a `return`, `break` or `continue` in a switch, and the skips for those three scopes
     * themselves, which are kept only for a line nested in one that findAnchor() doesn't find, such as in an arrow
     * function. A line indented with tabs is passed to the parent, which counts them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of a whitespace token.
     */
    private function checkLine(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // Only whitespace at the start of a line is an indent.
        if ($stackPtr > 0 && $tokens[($stackPtr - 1)]['line'] === $tokens[$stackPtr]['line']) {
            return;
        }

        $line = $tokens[$stackPtr]['line'];
        if ($line === 1 || ($tokens[$stackPtr]['nested_attributes'] ?? []) !== []) {
            return;
        }

        $content = $tokens[$stackPtr]['orig_content'] ?? $tokens[$stackPtr]['content'];
        if (str_contains($content, "\t")) {
            parent::process($phpcsFile, $stackPtr);
            return;
        }

        // A line that starts with a closing bracket doesn't start a statement, even after a closure's `}`.
        $closers = [T_CLOSE_CURLY_BRACKET, T_CLOSE_PARENTHESIS, T_CLOSE_SHORT_ARRAY, T_CLOSE_SQUARE_BRACKET];
        $next = $phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), null, true);
        if ($next === false || $tokens[$next]['line'] !== $line || in_array($tokens[$next]['code'], $closers, true)) {
            return;
        }

        // Anything the parent can't judge safely.
        if (
            $this->isInsideClosure($phpcsFile, $next, $tokens) || $this->isInsideArray($phpcsFile, $next, $tokens)
            || $this->isInsideSwitchCase($phpcsFile, $next, $tokens) || $this->isInsideAnonClass($tokens, $next)
            || isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']])
            || $this->startsWithContinuationOperator($next, $tokens)
        ) {
            return;
        }

        // The line before must end a statement, and not continue onto this one. An opening tag counts, so the first
        // statement in a file is checked too.
        $previous = $this->findPreviousContentLine($phpcsFile, $stackPtr, $tokens);
        if (
            $previous === null
            || ($tokens[$previous]['code'] !== T_OPEN_TAG && !$this->isPreviousLineComplete($previous, $tokens))
            || $this->isValidContinuation($previous, $tokens)
            || $this->isInMultiLineConstruct($phpcsFile, $next, $tokens)
            || $this->couldBeInCaseBlock($phpcsFile, $stackPtr, $tokens)
        ) {
            return;
        }

        $expected = $this->getExpectedIndent($phpcsFile, $next, $tokens) * LayoutHelper::INDENT;
        $found = strlen($content);
        if ($found > $expected) {
            self::reportIndent($phpcsFile, $next, $expected, $found);
        }
    }

    /**
     * Report a comment indented further than its scope, when the line before it ends a statement, if checkComments is
     * on. The parent skips every line that starts with a comment.
     *
     * A comment at the top level isn't checked, nor one PERCS31.WhiteSpace.ScopeIndent reports: one indented too
     * little, or a body's first line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the whitespace at the start of a line.
     * @return bool True if the line starts with a comment, so nothing else is to be checked.
     */
    private function checkComment(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $stackPtr + 1;
        if (
            $tokens[$stackPtr]['column'] !== 1 || !isset($tokens[$next])
            || $tokens[$next]['line'] !== $tokens[$stackPtr]['line']
            || !isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']])
        ) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if (!$this->checkComments || $previous === false || !self::endsStatement($phpcsFile, $previous)) {
            return true;
        }

        $anchor = self::findAnchor($phpcsFile, $stackPtr);
        $expected = $anchor === null
            ? $this->getExpectedIndent($phpcsFile, $next, $tokens) * LayoutHelper::INDENT
            : $this->findExpectedFromAnchor($phpcsFile, $next, $anchor);
        $found = strlen($tokens[$stackPtr]['content']);
        if ($expected === null || $expected === 0 || $found <= $expected) {
            return true;
        }

        // Only the first line of a comment over several lines would move, so that's left to a person.
        $error = 'Comment indented incorrectly; expected %s spaces, found %s spaces';
        $isFixable = $tokens[$next]['code'] === T_COMMENT && !str_starts_with($tokens[$next]['content'], '/*');
        $data = [$expected, $found];
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $next, self::CODE_COMMENT, $data)) {
            $phpcsFile->fixer->replaceToken($stackPtr, str_repeat(' ', $expected));
        }

        return true;
    }

    /**
     * Find the innermost closure, anonymous class or switch around a line's first code.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the whitespace at the start of a line.
     * @return ?int The position of its keyword, or null if there isn't one.
     */
    private static function findAnchor(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $stackPtr + 1;
        if (!isset($tokens[$next]) || $tokens[$next]['line'] !== $tokens[$stackPtr]['line']) {
            return null;
        }

        $anchor = Conditions::getLastCondition($phpcsFile, $next, [T_CLOSURE, T_ANON_CLASS, T_SWITCH]);

        return is_int($anchor) ? $anchor : null;
    }

    /**
     * Report a statement indented too far, measured from the line a closure, anonymous class or switch opens on.
     *
     * Only a line starting a statement after a complete one is checked: a body's first line is left to
     * PERCS31.WhiteSpace.ScopeIndent, as is too little indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the whitespace at the start of a line.
     * @param int $anchor The position of the closure, anonymous class or switch keyword.
     */
    private function checkFromAnchor(File $phpcsFile, int $stackPtr, int $anchor): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = $stackPtr + 1;
        if (
            $tokens[$stackPtr]['column'] !== 1 || isset(Tokens::EMPTY_TOKENS[$tokens[$next]['code']])
            || $tokens[$next]['code'] === T_CLOSE_CURLY_BRACKET
        ) {
            return;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if ($previous === false || !self::endsStatement($phpcsFile, $previous)) {
            return;
        }

        // Dead code after a `break` is directly in the switch, with no `case` to measure from, so it's level with the
        // statement before it, exactly.
        $found = strlen($tokens[$stackPtr]['content']);
        if (self::isDeadCodeInSwitch($phpcsFile, $next)) {
            $expected = LayoutHelper::lineIndent($phpcsFile, self::findStatementStart($phpcsFile, $previous));
            if ($found !== $expected) {
                self::reportIndent($phpcsFile, $next, $expected, $found);
            }

            return;
        }

        $expected = $this->findExpectedFromAnchor($phpcsFile, $next, $anchor);
        if ($expected === null || $found <= $expected) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Line indented incorrectly; expected %s spaces, found %s spaces',
            $stackPtr,
            'Incorrect',
            [$expected, $found],
        );
        if ($fix) {
            $phpcsFile->fixer->replaceToken($stackPtr, str_repeat(' ', $expected));
        }
    }

    /**
     * Check whether a token ends a statement: a `;`, or the closing brace of a block that isn't part of an expression.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if the next code starts a statement.
     */
    private static function endsStatement(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$ptr]['code'] === T_SEMICOLON) {
            return !isset($tokens[$ptr]['nested_parenthesis']) || self::isOutsideOwnParentheses($phpcsFile, $ptr);
        }

        return $tokens[$ptr]['code'] === T_CLOSE_CURLY_BRACKET
            && OperatorHelper::closesStatementBlock($phpcsFile, $ptr);
    }

    /**
     * Check whether a `;` is in a closure or anonymous class inside parentheses, not a `for` header.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the `;`.
     * @return bool True if no parenthesis opens inside the innermost scope around it.
     */
    private static function isOutsideOwnParentheses(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $conditions = $tokens[$ptr]['conditions'];
        $scope = array_key_last($conditions);
        if (!is_int($scope) || !isset($tokens[$scope]['scope_opener'])) {
            return false;
        }

        return array_key_last($tokens[$ptr]['nested_parenthesis']) < $tokens[$scope]['scope_opener'];
    }

    /**
     * Find the expected indent of a line: the indent of the line the anchor opens on, plus a level for each scope
     * inside it, including the anchor, and for each hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the line's first code.
     * @param int $anchor The position of the closure, anonymous class or switch keyword.
     * @return ?int The number of spaces, or null if it can't be worked out.
     */
    private function findExpectedFromAnchor(File $phpcsFile, int $ptr, int $anchor): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$anchor]['scope_opener'] ?? null;
        $firstOnLine = is_int($opener) ? $phpcsFile->findFirstOnLine(T_WHITESPACE, $opener, true) : false;
        if ($firstOnLine === false) {
            return null;
        }

        $levels = 0;
        foreach (array_keys($tokens[$ptr]['conditions']) as $condition) {
            if ($condition >= $anchor) {
                $levels++;
            }
        }

        // A `case` isn't among the conditions of the `break` that closes it, though it's in its body.
        $condition = $tokens[$ptr]['scope_condition'] ?? null;
        $isCaseCloser = is_int($condition) && $tokens[$ptr]['scope_closer'] === $ptr
            && in_array($tokens[$condition]['code'], [T_CASE, T_DEFAULT], true);
        if ($isCaseCloser) {
            $levels++;
        }

        // Dead code after a `break` is directly in the switch, with no `case` to measure from.
        $conditions = $tokens[$ptr]['conditions'];
        $isCaseLabel = in_array($tokens[$ptr]['code'], [T_CASE, T_DEFAULT], true);
        if (!$isCaseCloser && !$isCaseLabel && end($conditions) === T_SWITCH) {
            return null;
        }

        foreach ($this->getUnscopedBraceScopes($phpcsFile, $tokens) as $range) {
            if ($range[0] > $anchor && $ptr > $range[0] && $ptr < $range[1]) {
                $levels++;
            }
        }

        return $tokens[$firstOnLine]['column'] - 1 + ($levels * LayoutHelper::INDENT);
    }

    /**
     * Check whether a line starts with an operator that continues the previous line.
     *
     * @param int $nextToken The position of the line's first token.
     * @param array<int, array<string, mixed>> $tokens The file's tokens.
     * @return bool True if the line is a continuation line.
     */
    protected function startsWithContinuationOperator(int $nextToken, array $tokens): bool
    {
        if (parent::startsWithContinuationOperator($nextToken, $tokens)) {
            return true;
        }

        $code = $tokens[$nextToken]['code'];
        if (!is_int($code) && !is_string($code)) {
            return false;
        }

        $operators = [
            ...OperatorHelper::binaryOperators(),
            ...array_values(Tokens::ASSIGNMENT_TOKENS),
            T_FN_ARROW,
            T_MATCH_ARROW,
            T_DOUBLE_COLON,
        ];

        return in_array($code, $operators, true);
    }

    /**
     * Check whether a line's first code is dead code directly in a switch, after the statement that ends a case.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the line's first code.
     * @return bool True if it is.
     */
    private static function isDeadCodeInSwitch(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $conditions = $tokens[$ptr]['conditions'];
        if (end($conditions) !== T_SWITCH || in_array($tokens[$ptr]['code'], [T_CASE, T_DEFAULT], true)) {
            return false;
        }

        // A `case` isn't among the conditions of the `break` that closes it, though it's in its body.
        $condition = $tokens[$ptr]['scope_condition'] ?? null;

        return !is_int($condition) || $tokens[$ptr]['scope_closer'] !== $ptr;
    }

    /**
     * Find the first token of the statement a `;` ends, as in `break;`. PHP_CodeSniffer's findStartOfStatement() goes
     * back to a `case` label from the statement that closes it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $endPtr The position of the `;`.
     * @return int The position of the statement's first token.
     */
    private static function findStatementStart(File $phpcsFile, int $endPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $boundaries = [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_COLON, T_OPEN_TAG];
        for ($i = ($endPtr - 1); $i > 0; $i--) {
            if (in_array($tokens[$i]['code'], $boundaries, true)) {
                break;
            }

            // Skip back over anything in brackets, such as a call's arguments split over lines.
            $i = TokenHelper::findOpener($tokens[$i]) ?? $i;
        }

        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($i + 1), $endPtr, true);

        return $start === false ? $endPtr : $start;
    }

    /**
     * Check a value wrapped onto the line after an array's `=>`, which is indented once past the key's line.
     *
     * A heredoc or nowdoc is left to PERCS31.Strings.HeredocLayout.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $arrowPtr The position of the `=>`.
     */
    private static function checkWrappedArrayValue(File $phpcsFile, int $arrowPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($arrowPtr + 1), null, true);
        if (
            $value === false || $tokens[$value]['line'] === $tokens[$arrowPtr]['line']
            || in_array($tokens[$value]['code'], [T_START_HEREDOC, T_START_NOWDOC], true)
            || !LayoutHelper::startsLine($phpcsFile, $value) || !self::isInArray($phpcsFile, $arrowPtr)
        ) {
            return;
        }

        $expected = LayoutHelper::lineIndent($phpcsFile, $arrowPtr) + LayoutHelper::INDENT;
        $found = $tokens[$value]['column'] - 1;
        if ($found !== $expected) {
            self::reportIndent($phpcsFile, $value, $expected, $found);
        }
    }

    /**
     * Check whether a `=>` is between an array's keys and values, not in a `foreach` or after `yield`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $arrowPtr The position of the `=>`.
     * @return bool True if it is.
     */
    private static function isInArray(File $phpcsFile, int $arrowPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = ($arrowPtr - 1); $i >= 0; $i--) {
            $code = $tokens[$i]['code'];
            if ($code === T_OPEN_SHORT_ARRAY) {
                return true;
            }

            if ($code === T_OPEN_PARENTHESIS) {
                $owner = $tokens[$i]['parenthesis_owner'] ?? null;

                return is_int($owner) && $tokens[$owner]['code'] === T_ARRAY;
            }

            if (in_array($code, [T_OPEN_SQUARE_BRACKET, T_OPEN_CURLY_BRACKET, T_SEMICOLON, T_YIELD], true)) {
                return false;
            }

            // Skip back over anything nested in the key, such as a call's arguments.
            $i = TokenHelper::findOpener($tokens[$i]) ?? $i;
        }

        return false;
    }

    /**
     * Report a line's first code indented wrongly, and fix the indentation.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the line's first code.
     * @param int $expected The expected number of spaces.
     * @param int $found The number of spaces found.
     */
    private static function reportIndent(File $phpcsFile, int $ptr, int $expected, int $found): void
    {
        $error = 'Line indented incorrectly; expected %s spaces, found %s spaces';
        FixerHelper::reportIndent($phpcsFile, $ptr, $expected, $error, 'Incorrect', [$expected, $found]);
    }
}
