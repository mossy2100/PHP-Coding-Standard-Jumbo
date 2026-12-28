<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Arrays;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Arrays;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Checks the layout of a multi-line array: its opening bracket isn't on a line of its own, each value starts a line, a
 * value wrapped after its `=>` is indented once, and no blank line is just inside its brackets.
 *
 * The opening bracket: PER Coding Style 3.1, section 11, says that when an array declaration is split across multiple
 * lines, the opening bracket MUST NOT be placed on its own line, as it is after `=` or `return` on the line before.
 * It's reported as OwnLine. Four kinds of array have to start a line, so they're allowed:
 * - An element of a multi-line array, as PER's own example shows.
 * - An argument in an argument list, as section 4.7 puts each argument of a split list on a line of its own.
 * - A condition of a `match` arm, as an arm starts a line.
 * - The first condition of a split `if`, `elseif`, `while`, `switch`, or `for`, as sections 5.1 to 5.4 put it on the
 *   line after the opening parenthesis.
 *
 * So is a destructuring assignment that starts a statement, which isn't an array declaration.
 *
 * An array that starts a `foreach` or `match` header is left to Jumbo.ControlStructures.HeaderLayout, which puts it on
 * the line after the `(` if it fits there, and hugs it, as in `foreach ([`, if it doesn't.
 *
 * The fix moves the `[` up to the end of the previous line, e.g. `return [`, and Generic.Arrays.ArrayIndent then
 * re-indents the elements. After a comment, it's left to a person.
 *
 * The values: section 11 also says the first value MUST be on the next line, and there MUST be only one value per line.
 * A value that doesn't start a line is reported as ValueNoNewline. This replaces Squiz.Arrays.ArrayDeclaration's
 * ValueNoNewline and IndexNoNewline checks, which miss an array with one value, and one where only some values have
 * keys.
 *
 * A destructuring list isn't an array declaration, so one variable per line in a split one, after `=` or in a
 * `foreach`, is an extra rule.
 *
 * Those checks also read an attribute on a value, as in `#[Pure] static fn() => 1,`, or a comment before a key, as an
 * earlier value on the line, so they report a value that's already on a line of its own. A subclass can't fix that, as
 * they're in the middle of processMultiLineArray(). Here, an attribute is part of its value, and a comment isn't one.
 *
 * A wrapped value: section 11 also says "each subsequent line is indented once". So a value on the line after its
 * `=>` is indented once past the line the `=>` is on, and reported as ValueIndent otherwise. A heredoc or nowdoc is
 * left to Jumbo.Strings.HeredocLayout.
 *
 * Blank lines: section 11 puts the first value on the next line, and says the closing bracket MUST be on the next line
 * after the last value. So a blank line after the opening bracket is reported as BlankLineAfterOpener, and one before
 * the closing bracket as BlankLineBeforeCloser. A comment that ends the opening bracket's line is part of that line, so
 * a blank line after it is reported too. A destructuring list isn't an array declaration, so section 2.3 allows the
 * blank line. An empty array is left to Squiz.Arrays.ArrayDeclaration's SpaceInEmptyArray. This replaces
 * PhpCollective.Arrays.ArrayBracketSpacing, which only checks the closing bracket, and can't fix a blank line after a
 * comment.
 */
class MultiLineArrayLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_OWN_LINE = 'OwnLine';
    public const string CODE_VALUE_NO_NEWLINE = 'ValueNoNewline';
    public const string CODE_VALUE_INDENT = 'ValueIndent';
    public const string CODE_BLANK_LINE_AFTER_OPENER = 'BlankLineAfterOpener';
    public const string CODE_BLANK_LINE_BEFORE_CLOSER = 'BlankLineBeforeCloser';

    /**
     * Tokens that end the previous statement, so a `[` after them starts a destructuring assignment.
     *
     * @var list<int|string>
     */
    private const array STATEMENT_ENDS = [
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_COLON,
    ];

    /**
     * The control structures whose first condition goes on the line after the opening parenthesis, when the parentheses
     * are split: those in sections 5.1 to 5.4, and a `foreach` and a `match`, whose split layout is
     * Jumbo.ControlStructures.HeaderLayout's, as PER Coding Style 3.1 gives them none.
     *
     * @var list<int|string>
     */
    private const array SPLIT_CONDITION_OWNERS = [T_IF, T_ELSEIF, T_WHILE, T_SWITCH, T_FOR, T_FOREACH, T_MATCH];

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ARRAY, T_OPEN_SHORT_ARRAY];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_OPEN_SHORT_ARRAY) {
            self::checkOpeningBracket($phpcsFile, $stackPtr);
        }

        self::checkValues($phpcsFile, $stackPtr);
        $this->checkWrappedValues($phpcsFile, $stackPtr);
        self::checkBlankLines($phpcsFile, $stackPtr);
    }

    /**
     * Report a multi-line array's opening bracket on a line of its own, unless the array is an item in a list, and fix
     * it by moving the bracket up to the end of the previous line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array's `[`.
     */
    private static function checkOpeningBracket(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['bracket_closer'] ?? null;
        if (!is_int($closer) || $tokens[$closer]['line'] === $tokens[$stackPtr]['line']) {
            return;
        }

        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $stackPtr - 1, null, true);
        if ($previous === false || $tokens[$previous]['line'] === $tokens[$stackPtr]['line']) {
            return;
        }

        // A comment before the bracket doesn't change what the bracket follows, so look past it for the statement's
        // start.
        $code = $tokens[$previous]['code'];
        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $startsStatement = $before === false || in_array($tokens[$before]['code'], self::STATEMENT_ENDS, true);
        if ($startsStatement || self::isListItem($phpcsFile, $stackPtr)) {
            return;
        }

        $error = 'The opening bracket of a multi-line array must not be on a line of its own';
        $isFixable = !isset(Tokens::COMMENT_TOKENS[$code]) && $code !== T_COMMA;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_OWN_LINE)) {
            return;
        }

        FixerHelper::replaceBetween($phpcsFile, $previous, $stackPtr, $code === T_OPEN_PARENTHESIS ? '' : ' ');
    }

    /**
     * Check whether an array is an item in a list: an element of an array, an argument in an argument list, a condition
     * of a `match` arm, or the first condition of a control structure that has the split rule. Each item of a split
     * list starts a line, so its `[` has to.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the array's `[`.
     * @return bool True if the array follows the list's opening bracket, or a comma in it.
     */
    private static function isListItem(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        $starts = [T_COMMA, T_OPEN_SHORT_ARRAY, T_OPEN_PARENTHESIS];
        if ($previous === false || !in_array($tokens[$previous]['code'], $starts, true)) {
            return false;
        }

        // The innermost bracket or parenthesis around the array decides what the comma belongs to.
        $container = TokenHelper::findContainer($phpcsFile, $opener);
        if ($container === null || $tokens[$container]['code'] === T_OPEN_SHORT_ARRAY) {
            return $container !== null;
        }

        // A comma directly inside a `match`'s braces ends an arm, or separates an arm's conditions.
        if ($tokens[$container]['code'] === T_OPEN_CURLY_BRACKET) {
            $owner = $tokens[$container]['scope_condition'] ?? null;

            return is_int($owner) && $tokens[$owner]['code'] === T_MATCH;
        }

        // A control structure's first condition goes on the line after its `(`, so an array that starts it has to
        // start a line.
        $owner = $tokens[$container]['parenthesis_owner'] ?? null;
        if (
            $previous === $container && is_int($owner)
            && in_array($tokens[$owner]['code'], self::SPLIT_CONDITION_OWNERS, true)
        ) {
            return true;
        }

        // Parentheses hold an argument list when they follow something that takes arguments, such as a function's
        // name. The parentheses of a `foreach` or a `match` don't.
        return TokenHelper::isArgumentListOpener($phpcsFile, $container);
    }

    /**
     * Report each value of a multi-line array that doesn't start a line, and fix it by breaking the line before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array keyword or the opening bracket.
     */
    private static function checkValues(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // True: a short list counts too.
        $bounds = Arrays::getOpenClose($phpcsFile, $stackPtr, true);
        if ($bounds === false || $tokens[$bounds['opener']]['line'] === $tokens[$bounds['closer']]['line']) {
            return;
        }

        foreach (self::findValues($phpcsFile, $stackPtr) as $index => $first) {
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $first - 1, null, true);
            if ($previous === false || $tokens[$previous]['line'] !== $tokens[$first]['line']) {
                continue;
            }

            // Universal.WhiteSpace.CommaSpacing moves a comma that starts the line, so the value starts it.
            if ($tokens[$previous]['code'] === T_COMMA && LayoutHelper::startsLine($phpcsFile, $previous)) {
                continue;
            }

            $error = $index === 0
                ? 'The first item in a multi-line array or list must be on a new line'
                : 'Each item in a multi-line array or list must be on a new line';
            if (!$phpcsFile->addFixableError($error, $first, self::CODE_VALUE_NO_NEWLINE)) {
                continue;
            }

            FixerHelper::breakLineBefore($phpcsFile, $first);
        }
    }

    /**
     * Report each value on the line after its `=>` that isn't indented once past the `=>`'s line, and fix its indent.
     *
     * A heredoc or nowdoc is left to Jumbo.Strings.HeredocLayout.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array keyword or the opening bracket.
     */
    private function checkWrappedValues(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        foreach (PassedParameters::getParameters($phpcsFile, $stackPtr, 0, true) as $item) {
            $start = (int) $item['start'];
            $end = (int) $item['end'];
            $arrow = $start > $end ? false : Arrays::getDoubleArrowPtr($phpcsFile, $start, $end);
            if ($arrow === false) {
                continue;
            }

            $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $arrow + 1, $end + 1, true);
            if (
                $value === false || $tokens[$value]['line'] === $tokens[$arrow]['line']
                || in_array($tokens[$value]['code'], [T_START_HEREDOC, T_START_NOWDOC], true)
                || !LayoutHelper::startsLine($phpcsFile, $value)
            ) {
                continue;
            }

            $expected = LayoutHelper::lineIndent($phpcsFile, $arrow) + $this->indent;
            $found = $tokens[$value]['column'] - 1;
            if ($found !== $expected) {
                $error = 'A value on the line after its => must be indented once; expected %s spaces, found %s spaces';
                $data = [$expected, $found];
                FixerHelper::reportIndent($phpcsFile, $value, $expected, $error, self::CODE_VALUE_INDENT, $data);
            }
        }
    }

    /**
     * Report blank lines straight after a multi-line array's opening bracket, and straight before its closing one, and
     * fix them by removing them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array keyword or the opening bracket.
     */
    private static function checkBlankLines(File $phpcsFile, int $stackPtr): void
    {
        // This is false for a destructuring list.
        $bounds = Arrays::getOpenClose($phpcsFile, $stackPtr);
        if ($bounds === false) {
            return;
        }

        ['opener' => $opener, 'closer' => $closer] = $bounds;
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        if ($last === false || $last === $opener) {
            return;
        }

        $blankLines = LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true);
        $afterOpener = array_values(array_filter($blankLines, static fn(int $line): bool => $line < $last));
        $beforeCloser = array_values(array_filter($blankLines, static fn(int $line): bool => $line > $last));

        $error = 'The first value of a multi-line array must be on the line after the opening bracket';
        $code = self::CODE_BLANK_LINE_AFTER_OPENER;
        if ($afterOpener !== [] && $phpcsFile->addFixableError($error, $opener, $code)) {
            FixerHelper::removeTokens($phpcsFile, $afterOpener);
        }

        $error = 'The closing bracket of a multi-line array must be on the line after the last value';
        $code = self::CODE_BLANK_LINE_BEFORE_CLOSER;
        if ($beforeCloser !== [] && $phpcsFile->addFixableError($error, $closer, $code)) {
            FixerHelper::removeTokens($phpcsFile, $beforeCloser);
        }
    }

    /**
     * Find the first token of each value, or of its key, including any attribute on it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the array keyword or the opening bracket.
     * @return list<int> The positions.
     */
    private static function findValues(File $phpcsFile, int $stackPtr): array
    {
        $values = [];
        foreach (PassedParameters::getParameters($phpcsFile, $stackPtr, 0, true) as $item) {
            $start = (int) $item['start'];
            $end = (int) $item['end'];

            // An empty slot in a list, as in `[, $b]`, has nothing to place.
            $first = $start > $end ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start, $end + 1, true);
            if ($first !== false) {
                $values[] = $first;
            }
        }

        return $values;
    }
}
