<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\FunctionSignatureHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\SingleLineHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\Functions\MultiLineFunctionDeclarationSniff as SquizSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks function, closure, and arrow function declarations, allowing an empty body as `{}` after a single-line
 * signature.
 *
 * Extra rule: a signature on one line if it fits, and split if it doesn't. PER Coding Style 3.1, section 4.5, allows
 * either. The signature runs from its line's start to the end of its return type, or of its `use` list or `)` if
 * there's none, and its line must also hold ` {` for a closure, and `;` for a method with no body. A function's or
 * method's `{` goes on the next line when its signature is on one line, so it isn't counted, and nor is an arrow
 * function's `=>` and body, which Jumbo.Formatting.ExpressionFormat lays out.
 * - A split signature that fits on one line is joined (ShouldBeSingleLine), unless it has a comment, a heredoc, a
 *   multi-line string, or a `{`, as of a promoted property's hook. Nothing else is reported on it until then, as the
 *   layout of a signature about to be joined doesn't matter. A function's or method's `{` stays where it is, and the
 *   parent's check then moves it to the next line, as PER requires.
 * - A signature on one line that's too long is split (ShouldBeMultiLine, a warning, as the line length is a soft
 *   limit): each item of its parameter list on its own line, indented once, with a trailing comma, then `)` with the
 *   rest of the signature, and a function's or method's `{` moved up after it, as section 4.5 says "the closing
 *   parenthesis and opening brace MUST be placed together on their own line". A closure with both a parameter list and
 *   a `use` list splits only the wider one, the one with more characters between its parentheses, the parameters on a
 *   tie, if every line then fits. Otherwise it splits only the other one, if every line then fits, and otherwise both.
 *   One with a comment or a `{` in it is reported, not fixed, and one with no items to split is left to
 *   Jumbo.Files.LineLength.
 * - A split signature too long for one line is left to the layout checks below. A property hook's parameter list is
 *   Jumbo.Classes.PropertyHooks'.
 *
 * Squiz.Functions.MultiLineFunctionDeclaration requires the opening brace of a single-line declaration on the next
 * line, so it reports `function foo(): void {}`. PER Coding Style 3.1, sections 4.4 and 7, says an empty function body
 * should, and an empty closure body must, be written that way. For an empty body on one line, this sniff skips the
 * single-line brace checks. That also skips the parent's `CloseBracketNewLine` check for those functions, as it can't
 * be run on its own. Everything else is left to the parent, including multi-line declarations, which already allow
 * `) {}`.
 *
 * The parent also reports any blank line in a multi-line parameter or `use` list (EmptyLine). PER Coding Style 3.1,
 * section 2.3, allows blank lines "except where explicitly forbidden", and section 12.4's example has one between two
 * parameters. The parent's check can't be run on its own, so the Jumbo ruleset excludes EmptyLine, and this sniff
 * reports blank lines itself (BlankLine). One between two parameters, or two `use` variables, is allowed. One straight
 * after a list's opening parenthesis, or straight before its closing one, is reported, as the first item goes on the
 * next line, and the closing parenthesis on the line after the last. So is one after an attribute, as section 12.2
 * says there MUST NOT be any blank lines between the attributes and the structure.
 *
 * The parent also wants every line of a multi-line parameter or `use` list at the same indent (Indent), so it reports a
 * default value wrapped at an operator, as in `string $e = 'a'` then `. 'b',`, which section 6.4 indents once more.
 * That check can't skip one kind of line, so the Jumbo ruleset excludes Indent, and this sniff checks the indent itself
 * (ParameterIndent), only of a line that starts a parameter, a `use` variable or their attributes, and of each closing
 * parenthesis. A continuation line is left to the sniffs for section 6.4.
 *
 * The parent reads a parameter list split only by an attribute, as in `function a(#[A]` then `$b)`, as a single-line
 * declaration, so nothing reported it. This sniff reads any list whose parentheses are on different lines as
 * multi-line.
 *
 * The parent reports a comment after the opening brace, as in `function () { // Why.`, and its fix moves the comment to
 * the next line. PER has no rule against one, so this sniff allows it.
 *
 * The parent doesn't register an arrow function. Section 7.1 says one follows the same rules as a closure, so this
 * sniff registers `fn` too, and checks a split parameter list. It has no braces, so the brace checks don't apply.
 *
 * The parent would also indent every line of a promoted parameter's multi-line hook list as a parameter, fighting
 * Jumbo.WhiteSpace.ScopeIndent until phpcbf fails. Jumbo.Classes.PropertyHooks already reports that code, and it has to
 * be rewritten, so this sniff leaves its parameter list alone.
 *
 * The parent's fix for a closure's `use` on the line after the closing parenthesis never finishes. Its SpaceBeforeUse
 * fix reads the line break as no space, and adds one, leaving `use` on its line, and its Indent fix then indents that
 * line. The two undo each other until phpcbf fails. So this sniff reports that `use` itself, with the parent's code,
 * and joins it to the parenthesis's line. The parent's checks run on the next pass. This is a workaround for an
 * upstream bug, in PEAR.Functions.FunctionDeclaration, to remove once it's fixed there.
 */
class FunctionDeclarationSniff extends SquizSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_BLANK_LINE = 'BlankLine';
    public const string CODE_BLANK_LINE_BEFORE_CLOSE_BRACKET = 'BlankLineBeforeCloseBracket';
    public const string CODE_PARAMETER_INDENT = 'ParameterIndent';
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';
    public const string CODE_SHOULD_BE_MULTI_LINE = 'ShouldBeMultiLine';

    /**
     * The code the parent reports content after the opening brace as.
     */
    private const string SOURCE_CONTENT_AFTER_BRACE = 'Jumbo.Functions.FunctionDeclaration.ContentAfterBrace';

    /**
     * The maximum line length, for joining and splitting a signature.
     */
    public int $maxLineLength = 120;

    /**
     * Returns an array of tokens this test wants to listen for: the parent's, and an arrow function's `fn`.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_FN];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($this->checkSignatureLayout($phpcsFile, $stackPtr)) {
            return;
        }

        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_FN) {
            $this->processArrowFunction($phpcsFile, $stackPtr);
            return;
        }

        if (self::joinUseToParenthesis($phpcsFile, $stackPtr)) {
            return;
        }

        $opener = $phpcsFile->getTokens()[$stackPtr]['scope_opener'] ?? null;
        $ignored = is_int($opener) && self::hasOnlyCommentAfter($phpcsFile, $opener)
            ? [['source' => self::SOURCE_CONTENT_AFTER_BRACE, 'line' => $phpcsFile->getTokens()[$opener]['line']]]
            : [];
        UnfixableMessageHelper::processIgnoring(
            $phpcsFile,
            fn(File $file) => parent::process($file, $stackPtr),
            $ignored,
        );
    }

    /**
     * Check whether the code after an opening brace, on its line, is only a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @return bool True if there's a comment, and nothing else.
     */
    private static function hasOnlyCommentAfter(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true);
        $code = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, null, true);

        return $first !== false && $code !== $first && $tokens[$first]['line'] === $tokens[$opener]['line']
            && ($code === false || $tokens[$code]['line'] !== $tokens[$opener]['line']);
    }

    /**
     * Check that each parameter or `use` variable of a split list is on its own line.
     *
     * Sections 4.5 and 7 only ask for that in a split list, so a list on one line, beside another that's split, isn't
     * checked. The parent checks both once either is split.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openBracket The position of the list's opening parenthesis.
     * @param array<int, array<string, mixed>> $tokens The stack of tokens that make up the file.
     * @param string $type The type of the token the brackets belong to: `function` or `use`.
     */
    public function processBracket(File $phpcsFile, int $openBracket, array $tokens, string $type = 'function'): void
    {
        $closeBracket = $tokens[$openBracket]['parenthesis_closer'] ?? null;
        if (is_int($closeBracket) && $tokens[$openBracket]['line'] !== $tokens[$closeBracket]['line']) {
            parent::processBracket($phpcsFile, $openBracket, $tokens, $type);
        }
    }

    /**
     * Determine if this is a multi-line function declaration.
     *
     * The parent goes by where each parameter starts, so it reads `function a(#[A]` then `$b)` as a single-line
     * declaration: the attribute follows the `(` on its line, and the `)` follows the parameter on its line. A
     * parameter list whose parentheses are on different lines is always multi-line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     * @param int $openBracket The position of the parameter list's opening parenthesis.
     * @param array<int, array<string, mixed>> $tokens The stack of tokens that make up the file.
     * @return bool True if the declaration is split across lines.
     */
    public function isMultiLineDeclaration(File $phpcsFile, int $stackPtr, int $openBracket, array $tokens): bool
    {
        $closeBracket = $tokens[$openBracket]['parenthesis_closer'] ?? null;
        if (is_int($closeBracket) && $tokens[$openBracket]['line'] !== $tokens[$closeBracket]['line']) {
            return true;
        }

        return (bool) parent::isMultiLineDeclaration($phpcsFile, $stackPtr, $openBracket, $tokens);
    }

    /**
     * Report a closure's `use` on a line after its parameter list's closing parenthesis, and join it to that line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     * @return bool True if it was reported, so the parent's checks, whose fixes for it undo each other, are skipped.
     */
    private static function joinUseToParenthesis(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        $use = self::findUse($phpcsFile, $stackPtr);
        if (!is_int($closer) || $use === null || $tokens[$use]['line'] === $tokens[$closer]['line']) {
            return false;
        }

        // A comment between them would be lost.
        $isFixable = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, $use, true) === false;
        $error = 'Expected 1 space before USE keyword; found newline';
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $use, 'SpaceBeforeUse')) {
            FixerHelper::replaceBetween($phpcsFile, $closer, $use, ' ');
        }

        return true;
    }

    /**
     * Find a closure's `use`, between its parameter list and its body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     * @return ?int The position of `use`, or null if it isn't a closure, or has no `use`.
     */
    private static function findUse(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        if ($tokens[$stackPtr]['code'] !== T_CLOSURE || !is_int($closer) || !is_int($opener)) {
            return null;
        }

        $use = $phpcsFile->findNext(T_USE, $closer + 1, $opener);

        return $use === false ? null : $use;
    }

    /**
     * Checks an arrow function's multi-line parameter list, with the parents' argument list checks.
     *
     * PER Coding Style 3.1, section 7.1, says an arrow function follows the same rules as a closure, so a split
     * parameter list has its first parameter on the next line, one parameter per line, each indented once, and the
     * closing parenthesis on a line of its own. An arrow function has no braces, so the parents' brace checks don't
     * apply.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `fn`.
     */
    private function processArrowFunction(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['line'] === $tokens[$closer]['line']) {
            return;
        }

        $this->processBracket($phpcsFile, $opener, $tokens);
        // A ruleset sets the inherited, untyped property as a string.
        $this->processArgumentList($phpcsFile, $stackPtr, (int) $this->indent);
        self::checkBlankLines($phpcsFile, $stackPtr);
    }

    /**
     * Processes a multi-line function's arguments, unless a promoted parameter has a multi-line hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     * @param int $indent The number of spaces code should be indented.
     * @param string $type The type of the token the brackets belong to.
     */
    public function processArgumentList(File $phpcsFile, int $stackPtr, int $indent, string $type = 'function'): void
    {
        if (PropertyHookHelper::hasMultiLinePromotedPropertyHook($phpcsFile, $stackPtr)) {
            return;
        }

        parent::processArgumentList($phpcsFile, $stackPtr, $indent, $type);
        self::checkParameterIndents($phpcsFile, $stackPtr, $indent);
    }

    /**
     * Check the indent of each line that starts a parameter, a `use` variable or their attributes, and of each closing
     * parenthesis, in a multi-line parameter or `use` list.
     *
     * A line that continues a parameter, such as a default value wrapped at an operator, isn't checked here, as section
     * 6.4 indents it once past its parameter. Nor is a line inside brackets, such as a default array's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     * @param int $indent The number of spaces in one indent level.
     */
    private static function checkParameterIndents(File $phpcsFile, int $stackPtr, int $indent): void
    {
        $tokens = $phpcsFile->getTokens();
        $functionIndent = LayoutHelper::lineIndent($phpcsFile, $stackPtr);
        $lists = [[$tokens[$stackPtr]['parenthesis_opener'] ?? null, $tokens[$stackPtr]['parenthesis_closer'] ?? null]];
        $use = self::findUse($phpcsFile, $stackPtr);
        if ($use !== null) {
            $lists[] = [$tokens[$use]['parenthesis_opener'] ?? null, $tokens[$use]['parenthesis_closer'] ?? null];
        }

        foreach ($lists as [$opener, $closer]) {
            if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['line'] === $tokens[$closer]['line']) {
                continue;
            }

            for ($i = $opener + 1; $i <= $closer; $i++) {
                if (!LayoutHelper::startsLine($phpcsFile, $i) || $tokens[$i]['code'] === T_WHITESPACE) {
                    continue;
                }

                $expected = self::findExpectedParameterIndent($phpcsFile, $i, $opener, $closer);
                $found = $tokens[$i]['column'] - 1;
                $spaces = $expected === null ? null : ($functionIndent + ($expected * $indent));
                if ($spaces === null || $spaces === $found) {
                    continue;
                }

                $error = 'Multi-line function declaration not indented correctly; expected %s spaces but found %s';
                $code = self::CODE_PARAMETER_INDENT;
                FixerHelper::reportIndent($phpcsFile, $i, $spaces, $error, $code, [$spaces, $found]);
            }
        }
    }

    /**
     * Find how many levels past the function's line a line in a parameter or `use` list is indented, if it's a line
     * this sniff checks.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the line's first token.
     * @param int $opener The position of the list's opening parenthesis.
     * @param int $closer The position of the list's closing parenthesis.
     * @return ?int 0 for the closing parenthesis, 1 for a line that starts an item or its attributes, or null for a
     *     line that isn't checked.
     */
    private static function findExpectedParameterIndent(File $phpcsFile, int $first, int $opener, int $closer): ?int
    {
        if ($first === $closer) {
            return 0;
        }

        // The second and later lines of a comment are left alone, as the parent left a block comment's.
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$first]['code'];
        $isCommentStart = preg_match('~^(//|#|/\*)~', $tokens[$first]['content']) === 1;
        if (isset(Tokens::COMMENT_TOKENS[$code]) && !$isCommentStart) {
            return null;
        }

        // Inside an attribute's arguments, a default array or a hook list, something else sets the indent.
        if (TokenHelper::findContainer($phpcsFile, $first) !== $opener) {
            return null;
        }

        // An item, or its attributes, follows the opening parenthesis, a comma or an attribute block.
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $first - 1, $opener, true);
        $starts = [T_COMMA, T_ATTRIBUTE_END];

        return $previous === $opener || in_array($tokens[$previous]['code'] ?? null, $starts, true) ? 1 : null;
    }

    /**
     * Processes single-line declarations.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @param array<int, array<string, mixed>> $tokens The stack of tokens that make up the file.
     */
    public function processSingleLineDeclaration(File $phpcsFile, int $stackPtr, array $tokens): void
    {
        if (EmptyBodyHelper::isEmpty($phpcsFile, $stackPtr)) {
            return;
        }

        parent::processSingleLineDeclaration($phpcsFile, $stackPtr, $tokens);
    }

    /**
     * Processes multi-line declarations, then checks their blank lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @param array<int, array<string, mixed>> $tokens The stack of tokens that make up the file.
     */
    public function processMultiLineDeclaration(File $phpcsFile, int $stackPtr, array $tokens): void
    {
        parent::processMultiLineDeclaration($phpcsFile, $stackPtr, $tokens);
        self::checkBlankLines($phpcsFile, $stackPtr);
    }

    /**
     * Report each blank line straight after the opening parenthesis of the parameter list or the `use` list, or after
     * an attribute, as BlankLine, and each one straight before its closing parenthesis, as BlankLineBeforeCloseBracket.
     *
     * A blank line between two items is allowed. A comment that ends the opening parenthesis's line is part of that
     * line, so a blank line after it is reported.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function keyword.
     */
    private static function checkBlankLines(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $lists = [[$tokens[$stackPtr]['parenthesis_opener'] ?? null, $tokens[$stackPtr]['parenthesis_closer'] ?? null]];

        // A closure's use list is checked too, as the parent does.
        $use = self::findUse($phpcsFile, $stackPtr);
        if ($use !== null) {
            $lists[] = [$tokens[$use]['parenthesis_opener'] ?? null, $tokens[$use]['parenthesis_closer'] ?? null];
        }

        foreach ($lists as [$opener, $closer]) {
            if (!is_int($opener) || !is_int($closer)) {
                continue;
            }

            $blankLines = [
                ...LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true),
                ...self::findBlankLinesAfterAttributes($phpcsFile, $opener, $closer),
            ];

            // The text only puts the first item on the line after the opening parenthesis, so a blank line before
            // the closing one has its own code, for an extra rule.
            FixerHelper::reportBlankLinesInList(
                $phpcsFile,
                $opener,
                $closer,
                array_values(array_unique($blankLines)),
                ['Blank line not allowed here in a multi-line function declaration', self::CODE_BLANK_LINE],
                [
                    'Blank line not allowed before the closing parenthesis of a multi-line function declaration',
                    self::CODE_BLANK_LINE_BEFORE_CLOSE_BRACKET,
                ],
            );
        }
    }

    /**
     * Find the blank lines straight after an attribute block in a parameter list. Section 12.2 says there MUST NOT be
     * any blank lines between the attributes and the structure, so one between an attribute and its parameter, or
     * between two attribute blocks, is reported.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's opening parenthesis.
     * @param int $closer The position of the list's closing parenthesis.
     * @return list<int> The position of each blank line's whitespace token.
     */
    private static function findBlankLinesAfterAttributes(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $blankLines = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if (!LayoutHelper::isBlankLine($phpcsFile, $i)) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(T_WHITESPACE, $i - 1, $opener, true);
            if ($previous !== false && $tokens[$previous]['code'] === T_ATTRIBUTE_END) {
                $blankLines[] = $i;
            }
        }

        return $blankLines;
    }

    /**
     * Report a split signature that fits on one line, or a signature on one line that's too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     * @return bool True if the signature is reported as one to join, so the other checks on it wait.
     */
    private function checkSignatureLayout(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $end = FunctionSignatureHelper::findEnd($phpcsFile, $stackPtr);
        if (!is_int($opener) || $end === null) {
            return false;
        }

        if ($tokens[$opener]['line'] === $tokens[$end]['line']) {
            $this->processSingleLine($phpcsFile, $stackPtr, $opener, $end);

            return false;
        }

        $suffixLength = FunctionSignatureHelper::suffixLength($phpcsFile, $stackPtr);
        $collapsed = SingleLineHelper::collapse($phpcsFile, $opener, $end, $this->maxLineLength, $suffixLength);
        if ($collapsed === null) {
            return false;
        }

        // The other checks wait only if the error is recorded, not if a ruleset excludes its code.
        $errorCount = $phpcsFile->getErrorCount();
        $fix = $phpcsFile->addFixableError(
            'A function signature split across lines fits within %s characters, so it must be written on one line.',
            $stackPtr,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
        if ($fix) {
            SingleLineHelper::replace($phpcsFile, $opener, $end, $collapsed);
        }

        return $phpcsFile->getErrorCount() > $errorCount;
    }

    /**
     * Check a signature on one line, and split it if it's too long. It's reported as a warning, as the line length is a
     * soft limit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     */
    private function processSingleLine(File $phpcsFile, int $stackPtr, int $opener, int $end): void
    {
        if (!FunctionSignatureHelper::isTooLongOnOneLine($phpcsFile, $stackPtr, $this->maxLineLength)) {
            return;
        }

        $warning = "A function signature that doesn't fit within %s characters must be split over lines, one item per "
            . 'line.';
        $data = [$this->maxLineLength];

        // Splitting would move a comment, or the body of a hook or closure in it, to another line.
        $tokens = $phpcsFile->getTokens();
        for ($i = $opener; $i <= $end; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']]) || $tokens[$i]['code'] === T_OPEN_CURLY_BRACKET) {
                $phpcsFile->addWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data);

                return;
            }
        }

        if (!$phpcsFile->addFixableWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        self::replaceSignature($phpcsFile, $opener, $end, $this->findSplit($phpcsFile, $stackPtr, $opener, $end));
        self::moveBraceUp($phpcsFile, $stackPtr, $end);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Work out a signature's split: the one list with items, or for a closure with two, the wider one, else the other,
     * else both, the first whose lines all fit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @return string The signature's text, from its `(` to its last token.
     */
    private function findSplit(File $phpcsFile, int $stackPtr, int $opener, int $end): string
    {
        $uses = FunctionSignatureHelper::findUseOpener($phpcsFile, $stackPtr);
        if ($uses === null || !FunctionSignatureHelper::hasItems($phpcsFile, $uses)) {
            return $this->buildSplit($phpcsFile, $opener, $end, [$opener]);
        }

        if (!FunctionSignatureHelper::hasItems($phpcsFile, $opener)) {
            return $this->buildSplit($phpcsFile, $opener, $end, [$uses]);
        }

        // The wider list first, the parameters on a tie.
        $lists = [$opener, $uses];
        [$wider, $other] = $lists;
        if (self::innerLength($phpcsFile, $uses) > self::innerLength($phpcsFile, $opener)) {
            [$wider, $other] = [$uses, $opener];
        }

        $suffixLength = FunctionSignatureHelper::suffixLength($phpcsFile, $stackPtr);
        $column = $phpcsFile->getTokens()[$opener]['column'] - 1;
        foreach ([[$wider], [$other]] as $split) {
            $text = $this->buildSplit($phpcsFile, $opener, $end, $split);
            if ($this->fits($phpcsFile, $text, $column, $suffixLength)) {
                return $text;
            }
        }

        return $this->buildSplit($phpcsFile, $opener, $end, $lists);
    }

    /**
     * Get the length of a list's text between its parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's `(`.
     * @return int The length.
     */
    private static function innerLength(File $phpcsFile, int $opener): int
    {
        $closer = (int) $phpcsFile->getTokens()[$opener]['parenthesis_closer'];

        return mb_strlen(trim($phpcsFile->getTokensAsString($opener + 1, $closer - $opener - 1)));
    }

    /**
     * Build a signature's text with some of its lists split, one item per line, each indented once past the signature's
     * line, with a trailing comma, and the `)` at that line's indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @param list<int> $split The positions of the `(` of the lists to split.
     * @return string The signature's text, from its `(` to its last token.
     */
    private function buildSplit(File $phpcsFile, int $opener, int $end, array $split): string
    {
        $tokens = $phpcsFile->getTokens();
        $eol = $phpcsFile->eolChar;
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $opener));
        $text = '';
        for ($i = $opener; $i <= $end; $i++) {
            if (!in_array($i, $split, true)) {
                $text .= $tokens[$i]['content'];
                continue;
            }

            $closer = (int) $tokens[$i]['parenthesis_closer'];
            $text .= "({$eol}";
            foreach (self::findItems($phpcsFile, $i, $closer) as $item) {
                $text .= $indent . str_repeat(' ', (int) $this->indent) . "{$item},{$eol}";
            }

            $text .= "{$indent})";
            $i = $closer;
        }

        return $text;
    }

    /**
     * Find the items in a list on one line, as written.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's `(`.
     * @param int $closer The position of its `)`.
     * @return list<string> The items' text.
     */
    private static function findItems(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $items = [];
        $start = $opener + 1;
        for ($i = $start; $i <= $closer; $i++) {
            if ($i === $closer || $tokens[$i]['code'] === T_COMMA) {
                $item = trim($phpcsFile->getTokensAsString($start, $i - $start));
                if ($item !== '') {
                    $items[] = $item;
                }

                $start = $i + 1;
                continue;
            }

            $nested = TokenHelper::findCloser($tokens[$i]);
            if ($nested !== null && $nested > $i) {
                $i = $nested;
            }
        }

        return $items;
    }

    /**
     * Check whether every line of a split signature fits.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $text The signature's text, from its `(` to its last token.
     * @param int $column The number of characters before its `(` on its line.
     * @param int $suffixLength The length of what must follow it on its last line.
     * @return bool True if every line fits.
     */
    private function fits(File $phpcsFile, string $text, int $column, int $suffixLength): bool
    {
        $lines = preg_split('/\R/', $text) ?: [$text];
        $last = count($lines) - 1;
        foreach ($lines as $index => $line) {
            $length = mb_strlen($line) + ($index === 0 ? $column : 0) + ($index === $last ? $suffixLength : 0);
            if ($length > $this->maxLineLength) {
                return false;
            }
        }

        return true;
    }

    /**
     * Replace a signature's tokens with new text.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @param string $text The new text.
     */
    private static function replaceSignature(File $phpcsFile, int $opener, int $end, string $text): void
    {
        $phpcsFile->fixer->replaceToken($opener, $text);
        for ($i = $opener + 1; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
    }

    /**
     * Move a function's or method's `{` up after a signature that's being split, from the next line, if only whitespace
     * comes between them.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $stackPtr The position of the function keyword.
     * @param int $end The position of the signature's last token.
     */
    private static function moveBraceUp(File $phpcsFile, int $stackPtr, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        $brace = $tokens[$stackPtr]['scope_opener'] ?? null;
        if (
            $tokens[$stackPtr]['code'] !== T_FUNCTION || !is_int($brace)
            || $tokens[$brace]['line'] === $tokens[$end]['line']
            || $phpcsFile->findNext(T_WHITESPACE, $end + 1, $brace, true) !== false
        ) {
            return;
        }

        $phpcsFile->fixer->replaceToken($end + 1, ' ');
        for ($i = $end + 2; $i < $brace; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
    }
}
