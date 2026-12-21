<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\SingleLineHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR12\Sniffs\ControlStructures\ControlStructureSpacingSniff as Psr12Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Lays out a control structure's header: on one line if it fits, split if it doesn't, and PSR-12's split layout for
 * every control structure.
 *
 * It covers `if`, `elseif`, `while`, including a `do`-`while`'s, `foreach`, `for`, `switch`, `match` and `catch`.
 *
 * Extra rule: a header on one line if it fits, and split if it doesn't. PER Coding Style 3.1 allows either.
 * - A header split over lines is joined (ShouldBeSingleLine) if the whole resulting line fits: the text before the
 *   opening parenthesis, the joined header, and the text after the closing parenthesis on its line, such as ` {`. So
 *   the fix never creates a line that's too long. See SingleLineHelper for the headers that are never joined, such as
 *   one with a comment. Nothing else is reported on the header until it's joined, as the layout of a header about to
 *   be joined doesn't matter.
 * - A header on one line too long for the line length is split (ShouldBeMultiLine, a warning, as the line length is a
 *   soft limit). The condition goes on its own line after the `(`, indented once, and the `)` starts the next line,
 *   level with the keyword's line, as section 5 shows. A `for` header's expressions go on a line each, and so do a
 *   multi-catch's types, each after the first starting with its `|`, which has no space around it when joined.
 * - A `foreach` or `match` header whose first expression starts with an array that doesn't fit on a line of its own
 *   hugs the array instead: the array is split, one value per line, and the header stays on its first and last lines,
 *   as in `foreach ([` ... `] as $value) {`.
 *
 * The condition itself is left as it is. Jumbo.Formatting.ExpressionFormat splits it further, if it's still too long on
 * its own line.
 *
 * For a split header's layout, PER gives `if`, `switch`, `while`, `do while`, and `for` a rule for an expression split
 * inside the parentheses: the first expression on the line after `(`, and `)` on a line of its own. Section 5.5 gives
 * `foreach` none, and section 5.2 gives `match` none, so this is an extra rule for those two, and gives every split
 * header the same layout. A `foreach`'s `as` also starts a line, level with the expression, with its variables after
 * it:
 *
 *     foreach (
 *         array_filter($items, function ($item) {
 *             return $item->ok;
 *         })
 *         as $key => $item
 *     ) {
 *
 * The exception is a `foreach` or `match` whose first expression starts with an array that doesn't fit on a line of its
 * own. Section 11 says a split array's `[` MUST NOT be placed on its own line, so the header hugs the array: the
 * `[` stays on the `(` line, as ArrayNotHugged, and the rest of the header follows the `]` on its line, as
 * HuggedArrayNotEnded. See LayoutHelper::findHuggedArray().
 *
 *     foreach ([
 *         $alpha,
 *         $beta,
 *     ] as $value) {
 *
 * Jumbo.Arrays.MultiLineArrayLayout leaves the `[` that starts a `foreach` or `match` header to this sniff.
 *
 * Sections 5.1 to 5.4 say the closing parenthesis and opening brace of a split header MUST be "placed together on their
 * own line". So a `)` on the last expression's line is reported, as CloseParenthesisNotOnOwnLine. A blank line before
 * the `)` isn't forbidden, as section 2.3 allows one wherever nothing forbids it, so it's reported separately, as
 * BlankLineBeforeCloseParenthesis, which is an extra rule. The parent's CloseParenthesisLine reports both, so the Jumbo
 * ruleset excludes it.
 */
class HeaderLayoutSniff extends Psr12Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';
    public const string CODE_SHOULD_BE_MULTI_LINE = 'ShouldBeMultiLine';
    public const string CODE_FIRST_EXPRESSION_LINE = 'FirstExpressionLine';
    public const string CODE_SPACE_AFTER_OPEN = 'SpacingAfterOpenBrace';
    public const string CODE_SPACE_BEFORE_CLOSE = 'SpaceBeforeCloseBrace';
    public const string CODE_AS_NOT_ON_OWN_LINE = 'AsNotOnOwnLine';
    public const string CODE_AS_INDENT = 'AsIndent';
    public const string CODE_VARIABLES_NOT_ON_AS_LINE = 'VariablesNotOnAsLine';
    public const string CODE_CLOSE_PARENTHESIS_NOT_ON_OWN_LINE = 'CloseParenthesisNotOnOwnLine';
    public const string CODE_BLANK_LINE_BEFORE_CLOSE_PARENTHESIS = 'BlankLineBeforeCloseParenthesis';
    public const string CODE_ARRAY_NOT_HUGGED = 'ArrayNotHugged';
    public const string CODE_HUGGED_ARRAY_NOT_ENDED = 'HuggedArrayNotEnded';

    /**
     * Maximum line length, for joining and splitting a header, and deciding whether an array that starts a `foreach` or
     * `match` header is hugged.
     */
    public int $maxLineLength = 120;

    /**
     * Processes a control structure.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($this->checkLayout($phpcsFile, $stackPtr)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;

        if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['line'] === $tokens[$closer]['line']) {
            $this->processSplitLayout($phpcsFile, $stackPtr);
            return;
        }

        // The parent's indent has no type, and a ruleset sets it as a string.
        $array = LayoutHelper::findHuggedArray($phpcsFile, $stackPtr, $this->maxLineLength, (int) $this->indent);
        if ($array !== null) {
            self::processHuggedArray($phpcsFile, $stackPtr, $array);
            return;
        }

        $this->processSplitLayout($phpcsFile, $stackPtr);
        if ($tokens[$stackPtr]['code'] === T_FOREACH) {
            $this->checkAs($phpcsFile, $stackPtr, $opener, $closer);
        }
    }

    /**
     * Report a split header that fits on one line, or a header on one line that's too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @return bool True if the header is reported as one to join, so the other checks on it wait.
     */
    private function checkLayout(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (!isset($tokens[$stackPtr]['parenthesis_opener'], $tokens[$stackPtr]['parenthesis_closer'])) {
            return false;
        }

        $openPtr = $tokens[$stackPtr]['parenthesis_opener'];
        $closePtr = $tokens[$stackPtr]['parenthesis_closer'];
        if ($tokens[$openPtr]['line'] === $tokens[$closePtr]['line']) {
            $this->splitIfTooLong($phpcsFile, $stackPtr, $openPtr, $closePtr);
            return false;
        }

        $collapsed = SingleLineHelper::collapse($phpcsFile, $openPtr, $closePtr, $this->maxLineLength);
        if ($collapsed === null) {
            return false;
        }

        // A multi-catch's types are a union, which has no space around its `|`.
        if ($tokens[$stackPtr]['code'] === T_CATCH) {
            $collapsed = (string) preg_replace('/\s*\|\s*/', '|', $collapsed);
        }

        // The other checks wait only if the error is recorded, not if a ruleset excludes its code.
        $errorCount = $phpcsFile->getErrorCount();
        $fix = $phpcsFile->addFixableError(
            'Multi-line %s header fits within %s characters, so it must be written on one line.',
            $stackPtr,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$tokens[$stackPtr]['content'], $this->maxLineLength],
        );
        if ($fix) {
            SingleLineHelper::replace($phpcsFile, $openPtr, $closePtr, $collapsed);
        }

        return $phpcsFile->getErrorCount() > $errorCount;
    }

    /**
     * Report a header on one line that's too long for the line length, and fix it by splitting it. It's a warning, as
     * the line length is a soft limit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @param int $openPtr The position of the opening parenthesis.
     * @param int $closePtr The position of the closing parenthesis.
     */
    private function splitIfTooLong(File $phpcsFile, int $stackPtr, int $openPtr, int $closePtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(T_WHITESPACE, $openPtr + 1, $closePtr, true);
        if ($first === false || self::lineLength($phpcsFile, $openPtr) <= $this->maxLineLength) {
            return;
        }

        $fix = $phpcsFile->addFixableWarning(
            'The %s header is too long for %s characters, so it must be split over lines.',
            $stackPtr,
            self::CODE_SHOULD_BE_MULTI_LINE,
            [$tokens[$stackPtr]['content'], $this->maxLineLength],
        );
        if (!$fix) {
            return;
        }

        $indent = LayoutHelper::lineIndent($phpcsFile, $stackPtr);
        $innerBreak = $phpcsFile->eolChar . str_repeat(' ', $indent + (int) $this->indent);
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closePtr - 1, $openPtr, true);

        $array = LayoutHelper::findHuggedArray($phpcsFile, $stackPtr, $this->maxLineLength, (int) $this->indent);
        if ($array !== null) {
            self::splitArray($phpcsFile, $array, $innerBreak, $phpcsFile->eolChar . str_repeat(' ', $indent));
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        self::setGap($phpcsFile, $openPtr, $first, $innerBreak);

        // A for header's expressions go on a line each.
        if ($tokens[$stackPtr]['code'] === T_FOR) {
            for ($i = $first; $i < $closePtr; $i++) {
                $next = $phpcsFile->findNext(T_WHITESPACE, $i + 1, $closePtr, true);
                if ($tokens[$i]['code'] === T_SEMICOLON && $next !== false) {
                    self::setGap($phpcsFile, $i, $next, $innerBreak);
                }
            }
        }

        // A multi-catch's types go on a line each, each after the first starting with its `|`.
        if ($tokens[$stackPtr]['code'] === T_CATCH) {
            for ($i = $first + 1; $i < $closePtr; $i++) {
                $previous = $phpcsFile->findPrevious(T_WHITESPACE, $i - 1, $openPtr, true);
                if ($tokens[$i]['content'] === '|' && $previous !== false) {
                    self::setGap($phpcsFile, $previous, $i, $innerBreak);
                }
            }
        }

        if ($last !== false) {
            self::setGap($phpcsFile, $last, $closePtr, $phpcsFile->eolChar . str_repeat(' ', $indent));
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Split an array a header hugs: each value on a line of its own, indented once past the keyword's line, with a
     * trailing comma, and the `]` on the next line, level with the keyword's line.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $array The position of the array's opening bracket.
     * @param string $innerBreak The line break and indent before each value.
     * @param string $outerBreak The line break and indent before the `]`.
     */
    private static function splitArray(File $phpcsFile, int $array, string $innerBreak, string $outerBreak): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$array]['bracket_closer'];
        $last = (int) $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $array, true);

        $phpcsFile->fixer->beginChangeset();
        foreach (PassedParameters::getParameters($phpcsFile, $array) as $item) {
            if (!is_int($item['start'])) {
                continue;
            }

            $start = (int) $phpcsFile->findNext(T_WHITESPACE, $item['start'], $closer, true);
            $before = (int) $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, $array, true);
            self::setGap($phpcsFile, $before, $start, $innerBreak);
        }

        $comma = $tokens[$last]['code'] === T_COMMA ? '' : ',';
        self::setGap($phpcsFile, $last, $closer, "{$comma}{$outerBreak}");
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Get the length of the line a token is on, without trailing whitespace or comments.
     *
     * Splitting a header can't shorten a comment after its `{`, and the fix that joins a header doesn't count one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return int The number of characters.
     */
    private static function lineLength(File $phpcsFile, int $ptr): int
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$ptr]['line'];
        $text = '';
        for ($i = $ptr; $i >= 0 && $tokens[$i]['line'] === $line; $i--) {
            $text = "{$tokens[$i]['content']}{$text}";
        }

        $trailing = '';
        for ($i = $ptr + 1; isset($tokens[$i]) && $tokens[$i]['line'] === $line; $i++) {
            $trailing .= $tokens[$i]['content'];
            if (!isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                $text .= $trailing;
                $trailing = '';
            }
        }

        return mb_strlen($text);
    }

    /**
     * Replace the whitespace between two tokens.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     * @param string $content The whitespace wanted.
     */
    private static function setGap(File $phpcsFile, int $from, int $to, string $content): void
    {
        for ($i = $from + 1; $i < $to; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->addContent($from, $content);
    }

    /**
     * Check a split `foreach` or `match` header that hugs an array: the `[` straight after the `(`, and the rest of the
     * header on the `]`'s line, with no space before the `)`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `foreach` or `match`.
     * @param int $array The position of the array's opening bracket.
     */
    private static function processHuggedArray(File $phpcsFile, int $stackPtr, int $array): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = (int) $tokens[$stackPtr]['parenthesis_opener'];
        $closer = (int) $tokens[$stackPtr]['parenthesis_closer'];
        $data = [strtolower($tokens[$stackPtr]['content'])];

        if ($tokens[$array]['line'] !== $tokens[$opener]['line']) {
            $error = 'In a split %s header, an array too long for a line of its own must start on the "(" line';
            if ($phpcsFile->addFixableError($error, $array, self::CODE_ARRAY_NOT_HUGGED, $data)) {
                FixerHelper::replaceBetween($phpcsFile, $opener, $array, '');
            }
        } else {
            self::checkSpace($phpcsFile, $stackPtr, $opener + 1, 'after the opening', self::CODE_SPACE_AFTER_OPEN);
        }

        self::checkSpace($phpcsFile, $stackPtr, $closer - 1, 'before the closing', self::CODE_SPACE_BEFORE_CLOSE);
        self::checkHuggedArrayEnd($phpcsFile, $stackPtr, (int) $tokens[$array]['bracket_closer'], $closer);
    }

    /**
     * Report a line break in a hugged array's header after its `]`, as in `]` then `as $value` or `) {` on the next
     * lines, and fix the first by joining the lines. One inside a nested list, such as a destructuring list after `as`,
     * is the list's own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `foreach` or `match`.
     * @param int $arrayCloser The position of the array's closing bracket.
     * @param int $closer The position of the header's `)`.
     */
    private static function checkHuggedArrayEnd(File $phpcsFile, int $stackPtr, int $arrayCloser, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $arrayCloser;
        for ($i = $arrayCloser + 1; $i <= $closer; $i++) {
            if ($tokens[$i]['code'] === T_WHITESPACE) {
                continue;
            }

            if ($tokens[$i]['line'] > $tokens[$previous]['line']) {
                break;
            }

            // A nested list is passed over whole, so its own line breaks don't count.
            $previous = TokenHelper::findCloser($tokens[$i]) ?? $i;
            $i = $previous;
        }

        if ($i > $closer) {
            return;
        }

        // A comment's line break can't be joined.
        $error = 'A split %s header that hugs an array must end on the array\'s last line, as in "%s"';
        $isFixable = !isset(Tokens::COMMENT_TOKENS[$tokens[$previous]['code']]);
        $isForeach = $tokens[$stackPtr]['code'] === T_FOREACH;
        $data = [strtolower($tokens[$stackPtr]['content']), $isForeach ? '] as $value) {' : ']) {'];
        $code = self::CODE_HUGGED_ARRAY_NOT_ENDED;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $i, $code, $data)) {
            FixerHelper::replaceBetween($phpcsFile, $previous, $i, $i === $closer ? '' : ' ');
        }
    }

    /**
     * Run the parent's checks, and check the closing parenthesis of a split header.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     */
    private function processSplitLayout(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        $first = is_int($opener) && is_int($closer) && $tokens[$opener]['line'] !== $tokens[$closer]['line']
            ? $phpcsFile->findNext(T_WHITESPACE, $opener + 1, $closer, true)
            : false;
        $isCommentFirst = $first !== false && isset(Tokens::COMMENT_TOKENS[$tokens[$first]['code']])
            && $tokens[$first]['line'] === $tokens[$opener]['line'];
        $ignored = $first === false ? [] : self::findSemicolonLines($phpcsFile, (int) $opener, (int) $closer);
        if ($isCommentFirst) {
            // The parent takes a comment on the `(` line for the first expression.
            $source = 'Jumbo.ControlStructures.HeaderLayout.' . self::CODE_FIRST_EXPRESSION_LINE;
            $ignored[] = ['source' => $source, 'line' => $tokens[$first]['line']];
        }

        UnfixableMessageHelper::processIgnoring(
            $phpcsFile,
            fn(File $file) => parent::process($file, $stackPtr),
            $ignored,
        );
        if ($isCommentFirst) {
            self::checkExpressionAfterComment($phpcsFile, (int) $opener, (int) $closer);
        }

        self::checkCloseParenthesis($phpcsFile, $stackPtr);
    }

    /**
     * Find the lines of a split `for` header that start with a `;`, whose indent isn't checked. The `;` belongs on the
     * line before, and Jumbo.WhiteSpace.SemicolonSpacing moves it there, where an indent would undo that.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the header's `(`.
     * @param int $closer The position of the header's `)`.
     * @return list<array{source: string, line: int}> The lines, with the code the parent reports their indent as.
     */
    private static function findSemicolonLines(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $lines = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_SEMICOLON && $phpcsFile->findFirstOnLine(T_WHITESPACE, $i, true) === $i) {
                $source = 'Jumbo.ControlStructures.HeaderLayout.LineIndent';
                $lines[] = ['source' => $source, 'line' => $tokens[$i]['line']];
            }
        }

        return $lines;
    }

    /**
     * Check that the first expression of a split header is on the line after the `(`, when a comment follows the `(` on
     * its line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the header's `(`.
     * @param int $closer The position of the header's `)`.
     */
    private static function checkExpressionAfterComment(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$opener]['line'];
        $last = $opener;
        do {
            $previous = $last;
            $last = $phpcsFile->findNext(T_WHITESPACE, $previous + 1, $closer, true);
        } while (
            $last !== false && $tokens[$last]['line'] === $line && isset(Tokens::COMMENT_TOKENS[$tokens[$last]['code']])
        );

        if ($last === false || $tokens[$last]['line'] === ($line + 1)) {
            return;
        }

        $error = 'The first expression of a multi-line control structure must be on the line after the opening '
            . 'parenthesis';
        if ($phpcsFile->addFixableError($error, $last, self::CODE_FIRST_EXPRESSION_LINE)) {
            // A `//` comment holds its own line break. The indent of an expression moved to a new line is fixed next.
            $break = str_ends_with($tokens[$previous]['content'], $phpcsFile->eolChar) ? '' : $phpcsFile->eolChar;
            $indent = $tokens[$last]['line'] === $line ? '' : str_repeat(' ', $tokens[$last]['column'] - 1);
            FixerHelper::replaceBetween($phpcsFile, $previous, $last, "{$break}{$indent}");
        }
    }

    /**
     * Check that the closing parenthesis of a split header is on a line of its own, as CloseParenthesisNotOnOwnLine,
     * and that no blank line comes before it, as BlankLineBeforeCloseParenthesis.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     */
    private static function checkCloseParenthesis(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['line'] === $tokens[$closer]['line']) {
            return;
        }

        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        if ($last === false || $last === $opener) {
            return;
        }

        if ($tokens[$last]['line'] === $tokens[$closer]['line']) {
            $error = 'The closing parenthesis of a multi-line control structure must be on a line of its own';
            if ($phpcsFile->addFixableError($error, $closer, self::CODE_CLOSE_PARENTHESIS_NOT_ON_OWN_LINE)) {
                $phpcsFile->fixer->addNewlineBefore($closer);
            }

            return;
        }

        if ($tokens[$closer]['line'] === ($tokens[$last]['line'] + 1)) {
            return;
        }

        $error = 'Blank line not allowed before the closing parenthesis of a multi-line control structure';
        if (!$phpcsFile->addFixableError($error, $closer, self::CODE_BLANK_LINE_BEFORE_CLOSE_PARENTHESIS)) {
            return;
        }

        // Keep the line break after the last expression, and the closing parenthesis's indent.
        $phpcsFile->fixer->beginChangeset();
        for ($i = $last + 1; $i < $closer; $i++) {
            if ($tokens[$i]['line'] === $tokens[$closer]['line']) {
                break;
            }

            if ($tokens[$i]['line'] !== $tokens[$last]['line']) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a space next to a parenthesis. A line break, or the indent of a `)` on its own line, isn't one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     * @param int $space The position of the token next to the parenthesis.
     * @param string $where Where the space is, for the message.
     * @param string $code The error code.
     */
    private static function checkSpace(File $phpcsFile, int $stackPtr, int $space, string $where, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        if (
            $tokens[$space]['code'] !== T_WHITESPACE || $tokens[$space]['column'] === 1
            || str_contains($tokens[$space]['content'], $phpcsFile->eolChar)
        ) {
            return;
        }

        $error = "There must be no space {$where} parenthesis of a %s";
        if ($phpcsFile->addFixableError($error, $space, $code, [strtolower($tokens[$stackPtr]['content'])])) {
            $phpcsFile->fixer->replaceToken($space, '');
        }
    }

    /**
     * Check a multi-line `foreach`'s `as`: it starts a line, level with the expression, and the loop's variables follow
     * it on that line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `foreach`.
     * @param int $opener The position of the header's `(`.
     * @param int $closer The position of the header's `)`.
     */
    private function checkAs(File $phpcsFile, int $stackPtr, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $as = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $opener + 1,
            $closer,
            static fn(array $token): bool => $token['code'] === T_AS,
        );
        $before = $as === null ? false : $phpcsFile->findPrevious(T_WHITESPACE, $as - 1, $opener, true);
        if ($as === null || $before === false) {
            return;
        }

        $first = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
        $indent = str_repeat(' ', ($tokens[(int) $first]['column'] - 1) + (int) $this->indent);

        if ($tokens[$before]['line'] === $tokens[$as]['line']) {
            $error = 'In a multi-line foreach, "as" must start a line';
            if ($phpcsFile->addFixableError($error, $as, self::CODE_AS_NOT_ON_OWN_LINE)) {
                FixerHelper::replaceBetween($phpcsFile, $before, $as, "{$phpcsFile->eolChar}{$indent}");
            }
        } elseif (($tokens[$as]['column'] - 1) !== strlen($indent)) {
            $error = 'In a multi-line foreach, "as" must be indented once; expected %s spaces but found %s';
            $data = [strlen($indent), $tokens[$as]['column'] - 1];
            if ($phpcsFile->addFixableError($error, $as, self::CODE_AS_INDENT, $data)) {
                $lineStart = $phpcsFile->findFirstOnLine([], $as, true);
                FixerHelper::replaceBetween($phpcsFile, (int) $lineStart - 1, $as, $indent);
            }
        }

        self::checkVariablesOnAsLine($phpcsFile, $as, $closer);
    }

    /**
     * Report a line break between a `foreach`'s `as` and its last variable, as in `as $key` then `=> $value`. One
     * inside a destructuring list, as in `as [` ... `]`, is the list's own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $as The position of `as`.
     * @param int $closer The position of the header's `)`.
     */
    private static function checkVariablesOnAsLine(File $phpcsFile, int $as, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $as, true);
        if ($last === false) {
            return;
        }

        // The first token after `as` that's on a later line. A comment holds its own line break, so the lines are
        // compared, not the whitespace.
        $asLine = $tokens[$as]['line'];
        $after = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $as + 1,
            $last + 1,
            static fn(array $token): bool => $token['code'] !== T_WHITESPACE && $token['line'] > $asLine,
        );
        if ($after === null) {
            return;
        }

        // A comment before the break would swallow what's joined to its line, so that's left to a person.
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $after - 1, $as, true);
        $isFixable = $before !== false && !isset(Tokens::COMMENT_TOKENS[$tokens[$before]['code']]);
        $error = 'In a multi-line foreach, the variables must be on the same line as "as"';
        $code = self::CODE_VARIABLES_NOT_ON_AS_LINE;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $as, $code)) {
            FixerHelper::replaceBetween($phpcsFile, (int) $before, $after, ' ');
        }
    }
}
