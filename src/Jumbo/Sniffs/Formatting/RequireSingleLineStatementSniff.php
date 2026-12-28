<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Formatting;

use Jumbo\Helpers\AttributeHelper;
use Jumbo\Helpers\CaseLabelHelper;
use Jumbo\Helpers\ExpressionHelper;
use Jumbo\Helpers\SingleLineHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires a statement or `case` label split across lines to be written on one line if it fits.
 *
 * PER Coding Style 3.1, section 6.4, says a statement MAY be split at an operator, so this is an extra rule. It's the
 * catch-all for line breaks no other sniff lays out. Jumbo.Formatting.ExpressionFormat lays out an expression it reads,
 * at its operators, assignment, ternary, grouping parentheses, calls, arrays, chain, `echo` list or arrow function;
 * Jumbo.TypeHints.CompoundType joins a split type; Jumbo.WhiteSpace.IncrementDecrementSpacing a break beside `++`
 * or `--`; and other sniffs a method signature, a condition and a loop header. This sniff covers the rest, such as a
 * break after a comma in a `global` or `static` list, in a `case` label's condition, and in an expression
 * ExpressionFormat leaves alone. A break after a keyword, such as `return`, is LanguageConstructSpacing's too.
 *
 * It only reports a line break outside those constructs, so they keep their own messages. Once it does, the fix
 * collapses the whole statement. If it can't, as it holds a closure, or a call or array too long for one line, the fix
 * joins the lines around it instead, so `return` then `function () {` becomes `return function () {`. A ternary's `?`,
 * `?:` or `:` that starts a line keeps it, as section 6.4 says the operator then starts the line. It's skipped for:
 * - A chain of two or more methods, each on its own line, which ExpressionFormat lays out.
 * - An import or a function declaration, which have their own rules.
 * - A heredoc or nowdoc, and any part of a statement with a comment or a multi-line string.
 * - The lines from `new` to the `class` of an anonymous class with attributes, which section 8 puts on lines of their
 *   own, and Jumbo.Attributes.AttributeLayout lays out.
 * - The lines of a closure's or an arrow function's attributes, which section 12.2 puts on lines of their own, and the
 *   same sniff lays out.
 */
class RequireSingleLineStatementSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';

    /**
     * Tokens other than a function name that can come before a call's `(`.
     *
     * @var list<int|string>
     */
    private const array CALLABLE_ENDS = [
        T_VARIABLE,
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_LIST,
        T_CLONE,
        T_ISSET,
        T_EMPTY,
        T_UNSET,
        T_EXIT,
    ];

    /**
     * Tokens that end whatever comes before a statement.
     *
     * @var list<int|string>
     */
    private const array STATEMENT_BOUNDARIES = [
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        T_CLOSE_TAG,
        T_GOTO_COLON,
        T_ATTRIBUTE_END,
    ];

    /**
     * Maximum line length for a collapsed statement.
     */
    public int $maxLineLength = 120;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_SEMICOLON, T_CASE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the semicolon, or `case`.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // The semicolons in a `for` header.
        $parenthesis = array_key_last($tokens[$stackPtr]['nested_parenthesis'] ?? []);
        $owner = $parenthesis === null ? null : $tokens[$parenthesis]['parenthesis_owner'] ?? null;
        if (is_int($owner) && $tokens[$owner]['code'] === T_FOR) {
            return;
        }

        // A `case` label runs to its colon. Anything else runs from the statement's start to its semicolon.
        $isCase = $tokens[$stackPtr]['code'] === T_CASE;
        $start = $isCase ? $stackPtr : self::findStart($phpcsFile, $stackPtr);
        $end = $isCase ? CaseLabelHelper::findColon($phpcsFile, $stackPtr) : $stackPtr;
        if (
            !is_int($end) || $tokens[$start]['line'] === $tokens[$end]['line']
            || in_array($tokens[$start]['code'], [T_USE, T_NAMESPACE, T_DECLARE], true)
            || $phpcsFile->findNext(T_FUNCTION, $start, $end) !== false || self::isChain($phpcsFile, $start, $end)
            || !self::hasOwnLineBreak($phpcsFile, $start, $end)
        ) {
            return;
        }

        // An anonymous class with attributes can't go on one line, so only the lines around it are joined.
        $collapsed = self::hasAttributedAnonClass($phpcsFile, $start, $end)
            ? null
            : SingleLineHelper::collapse($phpcsFile, $start, $end, $this->maxLineLength);
        if ($collapsed !== null) {
            $this->report($phpcsFile, $start, $end, $collapsed);
            return;
        }

        // A `case` condition that can't go on one line is split, and Jumbo.ControlStructures.SwitchDeclaration lays it
        // out.
        if (!$isCase && $phpcsFile->findNext([T_START_HEREDOC, T_START_NOWDOC], $start, $end) === false) {
            $this->joinLinesAroundBrackets($phpcsFile, $start, $end);
        }
    }

    /**
     * Report a statement or part of one that fits on one line, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the first token.
     * @param int $end The position of the last token.
     * @param string $collapsed The collapsed text, from SingleLineHelper::collapse().
     * @return bool True if it's being fixed.
     */
    private function report(File $phpcsFile, int $start, int $end, string $collapsed): bool
    {
        $fix = $phpcsFile->addFixableError(
            'A statement split across lines fits within %s characters, so it must be written on one line.',
            $start,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
        if ($fix) {
            SingleLineHelper::replace($phpcsFile, $start, $end, $collapsed);
        }

        return $fix;
    }

    /**
     * Join the lines of each part of a statement between its multi-line brackets and bodies, leaving those alone.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of the semicolon or `case` label's colon.
     */
    private function joinLinesAroundBrackets(File $phpcsFile, int $start, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        $depth = count($tokens[$start]['nested_parenthesis'] ?? []);
        $partStart = $start;
        for ($i = $start; $i <= $end; $i++) {
            // A ternary's `?`, `?:` or `:` that starts its line keeps it, as the ternary still spans lines, and PER
            // Coding Style 3.1, section 6.4, says the operator then starts the line and a ternary takes 3 lines.
            $isTernary = in_array($tokens[$i]['code'], [T_INLINE_THEN, T_INLINE_ELSE], true)
                && count($tokens[$i]['nested_parenthesis'] ?? []) === $depth;
            $previous = $isTernary ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, $partStart, true) : false;
            if ($previous !== false && $tokens[$previous]['line'] !== $tokens[$i]['line']) {
                $this->joinPart($phpcsFile, $partStart, $previous);
                $partStart = $i;
                continue;
            }

            // The part before an anonymous class with attributes ends at its `new`, and the next starts at its closer.
            $attributed = self::findAttributedAnonClass($phpcsFile, $i);
            $attributedCloser = $attributed === null ? null : ($tokens[$attributed]['scope_closer'] ?? null);
            if (is_int($attributedCloser)) {
                $this->joinPart($phpcsFile, $partStart, $i, $attributedCloser, $i);
                $partStart = $attributedCloser;
                $i = $attributedCloser;
                continue;
            }

            // A body's part ends before its `{`, which SingleLineHelper won't collapse, and resumes at its closer. So
            // its head, as in `function () use ($a)`, joins the part before it, with any line break before the
            // keyword, unless the head is split itself, as a signature is, which its own sniff joins.
            if (in_array($tokens[$i]['code'], [T_CLOSURE, T_ANON_CLASS, T_MATCH], true)) {
                $bodyCloser = $tokens[$i]['scope_closer'] ?? null;
                $bodyOpener = $tokens[$i]['scope_opener'] ?? null;
                $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, $partStart, true);
                $headEnd = is_int($bodyOpener)
                    ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $bodyOpener - 1, $i, true)
                    : false;
                if ($headEnd !== false && $tokens[$headEnd]['line'] === $tokens[$i]['line']) {
                    $before = $headEnd;
                }

                if (is_int($bodyCloser) && $before !== false) {
                    $this->joinPart($phpcsFile, $partStart, $before, $bodyCloser);
                    $partStart = $bodyCloser;
                    $i = $bodyCloser;
                    continue;
                }
            }

            // Grouping parentheses are part of an expression, laid out by Jumbo.Formatting.ExpressionFormat.
            $closer = TokenHelper::findCloser($tokens[$i]);
            $isGrouping = ExpressionHelper::isGrouping($phpcsFile, $i) && !self::isAttributeGroup($phpcsFile, $i);
            if (!is_int($closer) || $closer <= $i || $isGrouping) {
                continue;
            }

            if ($tokens[$closer]['line'] !== $tokens[$i]['line']) {
                $this->joinPart($phpcsFile, $partStart, $i, $closer);
                $partStart = $closer;
            }

            $i = $closer;
        }

        $this->joinPart($phpcsFile, $partStart, $end);
    }

    /**
     * Join the lines of one part of a statement, if it spans lines and the resulting line fits. Line breaks that are
     * all Jumbo.Formatting.ExpressionFormat's are left to it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the part's first token.
     * @param int $end The position of the part's last token.
     * @param ?int $closer The closer of the multi-line brackets or body after the part, if any.
     * @param ?int $levelWith The token whose line the lines after the part are indented from, if not the closer's.
     */
    private function joinPart(File $phpcsFile, int $start, int $end, ?int $closer = null, ?int $levelWith = null): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$start]['line'] === $tokens[$end]['line'] || !self::hasOwnLineBreak($phpcsFile, $start, $end)) {
            return;
        }

        $collapsed = SingleLineHelper::collapse($phpcsFile, $start, $end, $this->maxLineLength);
        if ($collapsed !== null && $this->report($phpcsFile, $start, $end, $collapsed) && $closer !== null) {
            self::shiftLines($phpcsFile, $start, $end, $closer, $levelWith ?? $closer);
        }
    }

    /**
     * Move the lines after a joined part left, so its brackets or body stay indented from the part's first line.
     *
     * Nothing else would finish the job: Jumbo.WhiteSpace.ScopeIndent only checks a body's first line, and
     * Jumbo.WhiteSpace.ConsistentIndent skips a closure.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $start The position of the part's first token.
     * @param int $end The position of the part's last token.
     * @param int $closer The closer of the multi-line brackets or body after the part.
     * @param int $levelWith The token whose line's indent becomes the part's first line's: the closer, or the `new`
     * that an anonymous class's attributes are indented from.
     */
    private static function shiftLines(File $phpcsFile, int $start, int $end, int $closer, int $levelWith): void
    {
        $tokens = $phpcsFile->getTokens();
        $firstOnLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $start, true);
        $firstOnCloserLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $closer, true);
        $firstOnLevelLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $levelWith, true);
        if ($firstOnLine === false || $firstOnCloserLine === false || $firstOnLevelLine === false) {
            return;
        }

        $levelColumn = $tokens[$firstOnLevelLine]['column'];
        $column = $tokens[$firstOnLine]['column'];
        if (!is_int($levelColumn) || !is_int($column) || $levelColumn <= $column) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $end + 1; $i < $firstOnCloserLine; $i++) {
            $isIndent = $tokens[$i]['column'] === 1
                && in_array($tokens[$i]['code'], [T_WHITESPACE, T_DOC_COMMENT_WHITESPACE], true)
                && !str_contains($tokens[$i]['content'], "\n");
            if ($isIndent) {
                $indent = max(0, strlen($tokens[$i]['content']) - ($levelColumn - $column));
                $phpcsFile->fixer->replaceToken($i, str_repeat(' ', $indent));
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find a statement's first token, walking back over brackets and closure, anonymous class and `match` bodies, to
     * the end of the statement before it, a block's opening brace, a `case` label or an attribute.
     *
     * PHP_CodeSniffer's File::findStartOfStatement() can stop at a `case` label's start, so its colon would be joined
     * to the next line, or inside a call's parentheses, after an arrow function.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the semicolon.
     * @return int The position of the first token.
     */
    private static function findStart(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $stackPtr - 1; $i >= 0; $i--) {
            $code = $tokens[$i]['code'];
            if ($code === T_CLOSE_PARENTHESIS && isset($tokens[$i]['parenthesis_opener'])) {
                $i = $tokens[$i]['parenthesis_opener'];
                continue;
            }

            $isBracket = $code === T_CLOSE_SQUARE_BRACKET || $code === T_CLOSE_SHORT_ARRAY;
            if ($isBracket && isset($tokens[$i]['bracket_opener'])) {
                $i = $tokens[$i]['bracket_opener'];
                continue;
            }

            if ($code === T_CLOSE_CURLY_BRACKET && self::isExpressionBody($phpcsFile, $i)) {
                $i = $tokens[$i]['bracket_opener'];
                continue;
            }

            // Attributes before a closure in an expression, as in `$f = #[A] fn() => 1;`, are part of the statement.
            if ($code === T_ATTRIBUTE_END && self::isInExpression($phpcsFile, $i)) {
                $i = $tokens[$i]['attribute_opener'];
                continue;
            }

            if (
                in_array($code, self::STATEMENT_BOUNDARIES, true) || CaseLabelHelper::isStatementColon($phpcsFile, $i)
            ) {
                break;
            }
        }

        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, $stackPtr, true);

        return $start === false ? $stackPtr : $start;
    }

    /**
     * Check whether an attribute block is in an expression, before a closure, rather than before a declaration: the
     * token before its run of blocks doesn't end a statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the attribute block's closer.
     * @return bool True if the statement carries on before it.
     */
    private static function isInExpression(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$closer]['attribute_opener'] ?? null;
        if (!is_int($opener)) {
            return false;
        }

        $first = AttributeHelper::findFirstAttribute($phpcsFile, $opener);
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $first - 1, null, true);

        return $previous !== false && !in_array($tokens[$previous]['code'], self::STATEMENT_BOUNDARIES, true)
            && !CaseLabelHelper::isStatementColon($phpcsFile, $previous);
    }

    /**
     * Check whether grouping parentheses hold attributes and a closure laid out over lines, as in `$f = (` then `#[A]`,
     * which Jumbo.Attributes.AttributeLayout lays out.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the `(`.
     * @return bool True if the first token inside starts a line and is an attribute block.
     */
    private static function isAttributeGroup(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, null, true);

        return $first !== false && $tokens[$first]['code'] === T_ATTRIBUTE
            && $tokens[$first]['line'] !== $tokens[$opener]['line'];
    }

    /**
     * Check whether a closing brace ends a body that's part of an expression, or a dynamic name such as `$a->{$b}`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the closing brace.
     * @return bool True if the statement carries on before it.
     */
    private static function isExpressionBody(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$closer]['bracket_opener'] ?? null;
        if (!is_int($opener)) {
            return false;
        }

        $condition = $tokens[$closer]['scope_condition'] ?? null;
        if (is_int($condition)) {
            return in_array($tokens[$condition]['code'], [T_CLOSURE, T_ANON_CLASS, T_MATCH], true);
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);

        $objectOperators = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON];

        return $previous !== false && in_array($tokens[$previous]['code'], $objectOperators, true);
    }

    /**
     * Check whether a statement has two or more lines starting with an object operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of the semicolon or `case` label's colon.
     * @return bool True if it's a chain written one method per line.
     */
    private static function isChain(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $count = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i]['code'] !== T_OBJECT_OPERATOR && $tokens[$i]['code'] !== T_NULLSAFE_OBJECT_OPERATOR) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(T_WHITESPACE, $i - 1, null, true);
            if ($previous !== false && $tokens[$previous]['line'] !== $tokens[$i]['line']) {
                $count++;
            }
        }

        return $count >= 2;
    }

    /**
     * Find the anonymous class a `new` creates, if the class has attributes.
     *
     * PER Coding Style 3.1, section 8, says: "If an anonymous class has attributes, they MUST be placed starting on the
     * next line after the `new` keyword, indented once", and "The remaining anonymous class declaration after the final
     * attribute MUST start on a new line". So the lines from `new` to `class` are never joined.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of a token, which may be the `new`.
     * @return ?int The position of `class`, or null if the token isn't the `new` of such a class.
     */
    private static function findAttributedAnonClass(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] !== T_NEW) {
            return null;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next === false || $tokens[$next]['code'] !== T_ATTRIBUTE) {
            return null;
        }

        // `readonly` is the only modifier an anonymous class can have.
        while ($next !== false && in_array($tokens[$next]['code'], [T_ATTRIBUTE, T_READONLY], true)) {
            $blockEnd = TokenHelper::findCloser($tokens[$next]) ?? $next;
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $blockEnd + 1, null, true);
        }

        return $next !== false && $tokens[$next]['code'] === T_ANON_CLASS ? $next : null;
    }

    /**
     * Check whether a statement holds an anonymous class with attributes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of the semicolon or `case` label's colon.
     * @return bool True if it does.
     */
    private static function hasAttributedAnonClass(File $phpcsFile, int $start, int $end): bool
    {
        for ($new = $phpcsFile->findNext(T_NEW, $start, $end); $new !== false;) {
            if (self::findAttributedAnonClass($phpcsFile, $new) !== null) {
                return true;
            }

            $new = $phpcsFile->findNext(T_NEW, $new + 1, $end);
        }

        return false;
    }

    /**
     * Check whether a statement has a line break outside a call or an array, whose own sniffs report those, and outside
     * an expression's layout, which Jumbo.Formatting.ExpressionFormat reports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of the semicolon or `case` label's colon.
     * @return bool True if it has one.
     */
    private static function hasOwnLineBreak(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$start]['line'];
        for ($i = $start; $i <= $end; $i++) {
            if (isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                continue;
            }

            if ($tokens[$i]['line'] !== $line) {
                // A break in a compound type is Jumbo.TypeHints.CompoundType's, one beside `++` or `--` is
                // Jumbo.WhiteSpace.IncrementDecrementSpacing's, and one after `case` or before its colon is
                // Jumbo.ControlStructures.SwitchDeclaration's.
                $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
                $others = [T_TYPE_UNION, T_TYPE_INTERSECTION, T_INC, T_DEC];
                $isOthers = $previous !== false
                    && (in_array($tokens[$previous]['code'], $others, true)
                        || in_array($tokens[$i]['code'], $others, true)
                        || ($tokens[$start]['code'] === T_CASE && ($previous === $start || $i === $end)));
                if (
                    !$isOthers
                    && ($previous === false || !ExpressionHelper::isExpressionBreak($phpcsFile, $previous, $i))
                ) {
                    return true;
                }

                $line = $tokens[$i]['line'];
            }

            $closer = self::findOwnSniffCloser($phpcsFile, $i);
            if ($closer !== null && $closer < $end) {
                $i = $closer;
                $line = $tokens[$closer]['line'];
            }
        }

        return false;
    }

    /**
     * Find the closer of a call's parentheses or an array's brackets, if a token opens one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The position of the closer, or null if the token doesn't open one.
     */
    private static function findOwnSniffCloser(File $phpcsFile, int $stackPtr): ?int
    {
        // A closure's, `match`'s or anonymous class's body: its lines aren't the statement's. Nor are those from the
        // `new` of an anonymous class with attributes, which Jumbo.Attributes.AttributeLayout lays out.
        $tokens = $phpcsFile->getTokens();
        $owner = self::findAttributedAnonClass($phpcsFile, $stackPtr) ?? $stackPtr;
        if (in_array($tokens[$owner]['code'], [T_CLOSURE, T_ANON_CLASS, T_MATCH], true)) {
            $closer = $tokens[$owner]['scope_closer'] ?? null;

            return is_int($closer) ? $closer : null;
        }

        if ($tokens[$stackPtr]['code'] === T_OPEN_SHORT_ARRAY) {
            $closer = $tokens[$stackPtr]['bracket_closer'] ?? null;

            return is_int($closer) ? $closer : null;
        }

        if ($tokens[$stackPtr]['code'] !== T_OPEN_PARENTHESIS) {
            return null;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $isCall = $previous !== false
            && (isset(Tokens::FUNCTION_NAME_TOKENS[$tokens[$previous]['code']])
                || in_array($tokens[$previous]['code'], self::CALLABLE_ENDS, true)
                || isset($tokens[$stackPtr]['parenthesis_owner']));
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;

        return $isCall && is_int($closer) ? $closer : null;
    }
}
