<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Attributes;

use Jumbo\Helpers\AttributeHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\AttributeBlock;
use PHPCSUtils\Utils\Parentheses;
use PHPCSUtils\Utils\PassedParameters;

/**
 * Checks the layout of attribute blocks: each is on the line before its target, except on a parameter in a single-line
 * parameter list, and a block split over lines holds one attribute.
 *
 * PER Coding Style 3.1, section 12.2, puts an attribute on its own line before a class, function, method, constant, or
 * property, and before a parameter in a multi-line parameter list. In a single-line parameter list, the attribute must
 * be inline with its parameter.
 *
 * "Its own line" works both ways. An attribute that shares a line with its target is reported as SameLine, and one that
 * follows other code on its line, as in `public int $a = 1; #[A]`, as NotOnOwnLine. Both cover the same targets:
 * the ones section 12.2 lists, an enum case, and a hook with a body in braces.
 *
 * A closure or arrow function isn't a structure in that list, but as a call's argument, its attribute follows the
 * parameter rule: inline after a single space when the argument list is on one line, and on its own line before the
 * closure, indented the same, when the list is split. A closure split over lines doesn't split the list, as section
 * 4.7 says, so `usort($items, #[Pure] static function ($a, $b) {` keeps its attribute inline. A named argument's
 * closure keeps its attribute inline too, as `callback: #[Pure] function () {`, as section 4.7 requires a single space
 * between the colon and the value, and PHP doesn't allow the attribute before the name. Elsewhere, such as in an
 * assignment or an array, PER says nothing about where the attribute goes, so it may be on the closure's line or the
 * line before. An attribute on the closure's line is followed by a single space.
 *
 * An enum case isn't in section 12.2's list either. It's treated as a constant, which is how PHP targets its
 * attributes, so its attribute goes on the line before. Nor is a property hook. A hook with a body in braces is laid
 * out like a method, so its attribute goes on the line before, as a method's does. A short hook, as in `get => 1;`, or
 * one with no body, as in `get;`, fits on a line, so its attribute may share it. A hook's parameter follows the
 * parameter rule.
 *
 * Where an attribute may be on its target's line, on such a hook or a closure outside a call, it's followed by a single
 * space, as section 12.2 requires for a parameter in a single-line list.
 *
 * It also reports a blank line between the last attribute and its target, and a comment between an attribute and its
 * target. A comment between two attribute blocks is between the first one and its target, so it's reported too. One at
 * the end of an attribute's line is allowed. That includes a comment before a parameter, though section 12.2 says
 * "immediately prior" only for the other targets. That replaces
 * SlevomatCodingStandard.Attributes.AttributeAndTargetSpacing, whose fix deletes a comment there, and whose only option
 * for an attribute on its target's line, allowOnSameLine, is all or nothing.
 *
 * PER Coding Style 3.1, section 8, sets the layout for attributes on an anonymous class: they start on the line after
 * `new`, indented once, with `class` on the line after them, at the same indent. The fix puts each attribute block on
 * its own line.
 *
 * Section 12.2 also says there MUST NOT be a blank line between a docblock and the attributes after it, or between two
 * attribute blocks, and that an attribute inline with its parameter is separated from it by a single space. Both are
 * checked here too.
 *
 * Section 12.2 only puts two attribute blocks on separate lines "in a multi-line context". So two or more blocks may
 * share a line, each followed by a single space, where everything is on one line: in a single-line parameter or
 * argument list, before an arrow function that's all on the line, and before a short hook, or one with no body, on the
 * blocks' line. Everywhere else, two blocks on one line are reported as BlocksOnOneLine, and the target goes on the
 * line after the blocks. A `function` closure's body is on lines of its own, so it's always a multi-line context.
 *
 * When code comes before the blocks on their line, as in `$f = #[A]`, the blocks after the first, and the closure, are
 * a continuation of the statement, so each starts a line indented once past the statement's line. Anything else is
 * reported as ContinuationIndent.
 *
 * With parenthesiseClosure on, as in Jumbo, an extra rule, two or more blocks after code, before a closure that's over
 * several lines or too long for its line, go in parentheses instead, each block and the closure on a line of its own,
 * indented once, and the closing parenthesis on a line of its own. If the closure is already in parentheses of its own,
 * no more are added. That's reported as ClosureParentheses.
 *
 * Section 12.3 allows several attributes in one block, e.g. `#[Attribute, Deprecated]`, but says that if the list is
 * split into multiple lines, the attributes MUST be in separate blocks. That's reported as Joined.
 * SlevomatCodingStandard.Attributes.DisallowAttributesJoining disallows joining altogether, and its fix leaves a block
 * written over several lines in a poor layout, so it isn't used. The fix here puts each attribute in its own block, on
 * its own line, at the block's indentation.
 */
class AttributeLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SAME_LINE = 'SameLine';
    public const string CODE_NOT_ON_OWN_LINE = 'NotOnOwnLine';
    public const string CODE_ANON_CLASS = 'AnonClass';
    public const string CODE_BLANK_LINE_BEFORE = 'BlankLineBefore';
    public const string CODE_BLANK_LINE_AFTER = 'BlankLineAfter';
    public const string CODE_COMMENT_BEFORE_TARGET = 'CommentBeforeTarget';
    public const string CODE_PARAMETER_SPACING = 'ParameterSpacing';
    public const string CODE_CLOSURE_SPACING = 'ClosureSpacing';
    public const string CODE_CLOSURE_INDENT = 'ClosureIndent';
    public const string CODE_SAME_LINE_SPACING = 'SameLineSpacing';
    public const string CODE_BLOCK_SPACING = 'BlockSpacing';
    public const string CODE_JOINED = 'Joined';
    public const string CODE_BLOCKS_ON_ONE_LINE = 'BlocksOnOneLine';
    public const string CODE_CONTINUATION_INDENT = 'ContinuationIndent';
    public const string CODE_CLOSURE_PARENTHESES = 'ClosureParentheses';

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Whether two or more attribute blocks after code, before a closure over several lines or too long for its line, go
     * in parentheses, an extra rule. Off by default, as PER allows the blocks to continue the statement.
     */
    public bool $parenthesiseClosure = false;

    /**
     * Maximum line length, for parenthesiseClosure.
     */
    public int $maxLineLength = 120;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ATTRIBUTE];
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

        // Live coding: an unclosed attribute.
        if (!isset($tokens[$stackPtr]['attribute_closer'])) {
            return;
        }

        self::checkJoined($phpcsFile, $stackPtr);
        self::checkBlankLineBefore($phpcsFile, $stackPtr);
        $closerPtr = $tokens[$stackPtr]['attribute_closer'];
        $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closerPtr + 1), null, true);

        if ($targetPtr === false) {
            return;
        }

        self::checkBeforeTarget($phpcsFile, $stackPtr, $closerPtr, $targetPtr);

        // An anonymous class's attributes are checked together, from the first one.
        $anonClassPtr = self::findAnonClass($phpcsFile, $stackPtr);
        if ($anonClassPtr !== null) {
            $newPtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
            if ($newPtr !== false && $tokens[$newPtr]['code'] === T_NEW) {
                $this->processAnonClass($phpcsFile, $newPtr, $anonClassPtr);
            }

            return;
        }

        self::checkStartsLine($phpcsFile, $stackPtr);

        $firstPtr = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr);
        $groupTargetPtr = self::findGroupTarget($phpcsFile, $firstPtr);
        if ($groupTargetPtr === null) {
            return;
        }

        // Two or more blocks before a closure that goes in parentheses are checked together, from the first one.
        if ($this->isParenthesised($phpcsFile, $firstPtr, $groupTargetPtr)) {
            if ($stackPtr === $firstPtr) {
                $this->processParentheses($phpcsFile, $firstPtr, $groupTargetPtr);
            }

            return;
        }

        if ($stackPtr !== $firstPtr) {
            $this->checkContinuationIndent($phpcsFile, $stackPtr, $firstPtr, $groupTargetPtr);
        }

        // Another attribute follows, so the last one in the group is checked against the target. Where everything is
        // on one line, the blocks stay inline, each followed by a single space.
        if ($tokens[$targetPtr]['code'] === T_ATTRIBUTE) {
            if ($tokens[$targetPtr]['line'] !== $tokens[$closerPtr]['line']) {
                return;
            }

            if (self::isSingleLineContext($phpcsFile, $firstPtr, $groupTargetPtr)) {
                $error = 'Expected 1 space between attribute blocks on one line';
                self::checkInlineSpacing($phpcsFile, $closerPtr, $targetPtr, $error, self::CODE_BLOCK_SPACING);
                return;
            }

            $this->reportBlocksOnOneLine($phpcsFile, $closerPtr, $targetPtr, $firstPtr);
            return;
        }

        $isGroup = $firstPtr !== $stackPtr;

        if (self::isClosure($phpcsFile, $targetPtr)) {
            if ($isGroup) {
                $this->checkContinuationIndent($phpcsFile, $targetPtr, $firstPtr, $targetPtr);
            }

            $this->processClosure($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
            return;
        }

        if ($tokens[$targetPtr]['line'] !== $tokens[$closerPtr]['line']) {
            return;
        }

        // A hook with no body in braces can share a line with its attribute blocks, when they're all on that line.
        $isInlineTarget = self::isHookWithoutBlock($phpcsFile, $targetPtr);
        if ($isInlineTarget && (!$isGroup || self::isSingleLineContext($phpcsFile, $firstPtr, $targetPtr))) {
            self::checkSameLineSpacing($phpcsFile, $closerPtr, $targetPtr);
            return;
        }

        if ($isInlineTarget) {
            $this->reportTargetOnSameLine($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
            return;
        }

        // A parameter in a single-line parameter list must have its attribute inline.
        $listOpener = AttributeHelper::findParameterListOpener($phpcsFile, $stackPtr);
        if ($listOpener !== null) {
            $listCloser = $tokens[$listOpener]['parenthesis_closer'];
            if ($tokens[$listOpener]['line'] === $tokens[$listCloser]['line']) {
                self::checkParameterSpacing($phpcsFile, $closerPtr, $targetPtr);
                return;
            }
        }

        $error = $listOpener === null
            ? 'An attribute must be on the line before its target.'
            : 'In a multi-line parameter list, an attribute must be on the line before its parameter.';

        // A comment between the attribute and its target would have to move too, so leave that to a person.
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($closerPtr + 1), $targetPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
            return;
        }

        // Indent the target as the first token on the attribute's line is indented. There may be no space between
        // them to replace, as in `#[A]class Foo`.
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr));
        FixerHelper::replaceBetween($phpcsFile, $closerPtr, $targetPtr, "{$phpcsFile->eolChar}{$indent}");
    }

    /**
     * Report the first attribute block on a class, function, method, constant, property, enum case or hook with a body
     * in braces, when code comes before it on its line, as in `public int $a = 1; #[A]`. Section 12.2 says these
     * attributes MUST be on their own line. The fix starts a new line before the attribute, at its target's indent.
     *
     * An attribute that may share a line isn't checked: one on a parameter, a closure or arrow function, or a hook with
     * no body in braces.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     */
    private static function checkStartsLine(File $phpcsFile, int $stackPtr): void
    {
        $isFirst = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr) === $stackPtr;
        if (!$isFirst || LayoutHelper::startsLine($phpcsFile, $stackPtr)) {
            return;
        }

        // The target follows the last block of the group.
        $tokens = $phpcsFile->getTokens();
        $targetPtr = $stackPtr;
        while ($targetPtr !== false && $tokens[$targetPtr]['code'] === T_ATTRIBUTE) {
            $closerPtr = $tokens[$targetPtr]['attribute_closer'] ?? null;
            if (!is_int($closerPtr)) {
                return;
            }

            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closerPtr + 1), null, true);
        }

        if (
            $targetPtr === false || self::isClosure($phpcsFile, $targetPtr)
            || self::isHookWithoutBlock($phpcsFile, $targetPtr)
            || AttributeHelper::findParameterListOpener($phpcsFile, $stackPtr) !== null
        ) {
            return;
        }

        $error = 'An attribute must be on its own line, with no code before it.';
        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_NOT_ON_OWN_LINE)) {
            return;
        }

        // When the target shares the attribute's line too, SameLine moves it, to this line's indent.
        $isTargetOnLine = $tokens[$targetPtr]['line'] === $tokens[$stackPtr]['line'];
        $indent = LayoutHelper::lineIndent($phpcsFile, ($isTargetOnLine ? $stackPtr : $targetPtr));
        $phpcsFile->fixer->beginChangeset();
        FixerHelper::breakLineBefore($phpcsFile, $stackPtr, $indent);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the target of a run of attribute blocks, the first token after the last block.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @return ?int The position of the target's first token, or null if there's none, or a block isn't closed.
     */
    private static function findGroupTarget(File $phpcsFile, int $firstPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $targetPtr = $firstPtr;
        while ($tokens[$targetPtr]['code'] === T_ATTRIBUTE) {
            $closerPtr = $tokens[$targetPtr]['attribute_closer'] ?? null;
            if (!is_int($closerPtr)) {
                return null;
            }

            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closerPtr + 1), null, true);
            if ($targetPtr === false) {
                return null;
            }
        }

        return $targetPtr;
    }

    /**
     * Check whether a run of attribute blocks and its target are in a single-line context, where two or more blocks may
     * share a line: a single-line parameter or argument list, an arrow function outside a call that's all on the
     * blocks' line, or a short hook, or one with no body, on the blocks' line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the target's first token.
     * @return bool True if it's a single-line context.
     */
    private static function isSingleLineContext(File $phpcsFile, int $firstPtr, int $targetPtr): bool
    {
        if (AttributeHelper::findSingleLineListOpener($phpcsFile, $firstPtr) !== null) {
            return true;
        }

        $tokens = $phpcsFile->getTokens();
        if ($tokens[$targetPtr]['line'] !== $tokens[$firstPtr]['line']) {
            return false;
        }

        if (self::isHookWithoutBlock($phpcsFile, $targetPtr)) {
            return true;
        }

        $fnPtr = self::findClosureKeyword($phpcsFile, $targetPtr);
        if (
            $fnPtr === null || $tokens[$fnPtr]['code'] !== T_FN
            || self::findCallArguments($phpcsFile, $firstPtr) !== null
        ) {
            return false;
        }

        $endPtr = self::findArrowFunctionEnd($phpcsFile, $fnPtr);

        return $endPtr !== null && $tokens[$endPtr]['line'] === $tokens[$firstPtr]['line'];
    }

    /**
     * Check whether a run of attribute blocks continues a statement: code comes before the first block on its line, and
     * it isn't the end of another statement, as in `public int $a = 1; #[A]`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @return bool True if the blocks continue a statement.
     */
    private static function isContinued(File $phpcsFile, int $firstPtr): bool
    {
        if (LayoutHelper::startsLine($phpcsFile, $firstPtr)) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($firstPtr - 1), null, true);

        return $previous !== false && !in_array($tokens[$previous]['code'], [T_SEMICOLON, T_CLOSE_CURLY_BRACKET], true);
    }

    /**
     * Report an attribute block on the same line as the block before it, and fix it onto a line of its own: lined up
     * with the first block's line, or indented once past it when the blocks continue a statement, as in `$f = #[A]`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closerPtr The position of the earlier block's closer.
     * @param int $nextPtr The position of the next block's opener.
     * @param int $firstPtr The position of the first attribute block's opener.
     */
    private function reportBlocksOnOneLine(File $phpcsFile, int $closerPtr, int $nextPtr, int $firstPtr): void
    {
        // A comment between the blocks would have to move too, so leave that to a person.
        $error = 'Each attribute block must be on a line of its own, unless they and their target are all on one line';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($closerPtr + 1), $nextPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $nextPtr, self::CODE_BLOCKS_ON_ONE_LINE)) {
            return;
        }

        $extra = self::isContinued($phpcsFile, $firstPtr) ? $this->indent : 0;
        $indent = str_repeat(' ', (LayoutHelper::lineIndent($phpcsFile, $firstPtr) + $extra));
        FixerHelper::replaceBetween($phpcsFile, $closerPtr, $nextPtr, "{$phpcsFile->eolChar}{$indent}");
    }

    /**
     * Check the indent of an attribute block after the first, or of the closure, when the blocks continue a statement,
     * as in `$f = #[A]`: each one that starts a line is indented once past the statement's line.
     *
     * A closure as a call's argument follows the call's layout, so it isn't checked here.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the block's opener, or of the closure's first token.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the target's first token.
     */
    private function checkContinuationIndent(File $phpcsFile, int $ptr, int $firstPtr, int $targetPtr): void
    {
        if (
            !LayoutHelper::startsLine($phpcsFile, $ptr) || !self::isContinued($phpcsFile, $firstPtr)
            || !self::isClosure($phpcsFile, $targetPtr) || self::findCallArguments($phpcsFile, $firstPtr) !== null
        ) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $expected = LayoutHelper::lineIndent($phpcsFile, $firstPtr) + $this->indent;
        $found = $tokens[$ptr]['column'] - 1;
        if ($found === $expected) {
            return;
        }

        $error = 'An attribute block or closure that continues a statement must be indented once past the statement\'s '
            . 'line; expected %s spaces, found %s';
        $fix = $phpcsFile->addFixableError($error, $ptr, self::CODE_CONTINUATION_INDENT, [$expected, $found]);
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setIndent($phpcsFile, $ptr, $expected);

        // A closure's later lines move with it.
        $endPtr = $ptr === $targetPtr ? self::findClosureEnd($phpcsFile, $targetPtr) : null;
        if ($endPtr !== null) {
            self::shiftLines($phpcsFile, $ptr, $endPtr, ($expected - $found));
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether two or more attribute blocks before a closure go in parentheses, with parenthesiseClosure on: they
     * continue a statement, and the closure isn't a call's argument, and doesn't fit on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the target's first token.
     * @return bool True if they do, and so are laid out wrongly, as the first block doesn't start its line.
     */
    private function isParenthesised(File $phpcsFile, int $firstPtr, int $targetPtr): bool
    {
        if (!$this->parenthesiseClosure || !self::isClosure($phpcsFile, $targetPtr)) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        $afterFirst
            = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($tokens[$firstPtr]['attribute_closer'] + 1), null, true);
        if (
            $afterFirst === false || $tokens[$afterFirst]['code'] !== T_ATTRIBUTE
            || !self::isContinued($phpcsFile, $firstPtr) || self::findCallArguments($phpcsFile, $firstPtr) !== null
        ) {
            return false;
        }

        $endPtr = self::findClosureEnd($phpcsFile, $targetPtr);
        if ($endPtr === null) {
            return false;
        }

        // An arrow function that fits on one line goes there, which Jumbo.Formatting.RequireSingleLineStatement does.
        $keywordPtr = self::findClosureKeyword($phpcsFile, $targetPtr);

        return $keywordPtr === null || $tokens[$keywordPtr]['code'] !== T_FN
            || self::joinedLength($phpcsFile, $firstPtr, $endPtr) > $this->maxLineLength;
    }

    /**
     * Report two or more attribute blocks before a closure that aren't in parentheses, and fix them: `(` after the code
     * before them, unless the closure is already in parentheses of its own, each block and the closure on a line of its
     * own, indented once, and `)` on a line of its own after the closure.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the closure's first token.
     */
    private function processParentheses(File $phpcsFile, int $firstPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $endPtr = self::findClosureEnd($phpcsFile, $targetPtr);
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($firstPtr - 1), null, true);
        if ($endPtr === null || $previous === false) {
            return;
        }

        // The closure's own parentheses, as in `(#[A] #[B] fn() => 1)()`.
        $parenCloser = null;
        if ($tokens[$previous]['code'] === T_OPEN_PARENTHESIS && !isset($tokens[$previous]['parenthesis_owner'])) {
            $closer = $tokens[$previous]['parenthesis_closer'] ?? null;
            $afterEnd = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($endPtr + 1), null, true);
            $parenCloser = is_int($closer) && $afterEnd === $closer ? $closer : null;
        }

        $error = 'Two or more attribute blocks before a closure that doesn\'t fit on one line must be in parentheses, '
            . 'each on a line of its own';
        $last = $parenCloser ?? $targetPtr;
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($firstPtr + 1), $targetPtr) === false
            && ($parenCloser === null || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($endPtr + 1), $last) === false);
        if (
            !FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $firstPtr, self::CODE_CLOSURE_PARENTHESES)
        ) {
            return;
        }

        $eol = $phpcsFile->eolChar;
        $base = LayoutHelper::lineIndent($phpcsFile, $firstPtr);
        $inner = str_repeat(' ', ($base + $this->indent));
        $targetIndent = LayoutHelper::startsLine($phpcsFile, $targetPtr)
            ? $tokens[$targetPtr]['column'] - 1
            : LayoutHelper::lineIndent($phpcsFile, $targetPtr);

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setBetween(
            $phpcsFile,
            $previous,
            $firstPtr,
            ($parenCloser === null ? ' (' : '') . "{$eol}{$inner}",
        );
        $closerPtr = $tokens[$firstPtr]['attribute_closer'];
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closerPtr + 1), null, true);
        while ($next !== false && $tokens[$next]['code'] === T_ATTRIBUTE) {
            FixerHelper::setBetween($phpcsFile, $closerPtr, $next, "{$eol}{$inner}");
            $closerPtr = $tokens[$next]['attribute_closer'];
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closerPtr + 1), null, true);
        }

        FixerHelper::setBetween($phpcsFile, $closerPtr, $targetPtr, "{$eol}{$inner}");
        self::shiftLines($phpcsFile, $targetPtr, $endPtr, (strlen($inner) - $targetIndent));

        $closing = $eol . str_repeat(' ', $base);
        if ($parenCloser === null) {
            $phpcsFile->fixer->addContent($endPtr, "{$closing})");
        } else {
            FixerHelper::setBetween($phpcsFile, $endPtr, $parenCloser, $closing);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find a closure's `function` or `fn` keyword, after any `static`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $targetPtr The position of the first token after the attributes.
     * @return ?int The position of the keyword, or null if it isn't a closure.
     */
    private static function findClosureKeyword(File $phpcsFile, int $targetPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$targetPtr]['code'] === T_STATIC) {
            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($targetPtr + 1), null, true);
            if ($targetPtr === false) {
                return null;
            }
        }

        return in_array($tokens[$targetPtr]['code'], [T_CLOSURE, T_FN], true) ? $targetPtr : null;
    }

    /**
     * Find a closure's last token: the closing brace of a closure's body, or the last token of an arrow function's.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $targetPtr The position of the closure's first token.
     * @return ?int The position of its last token, or null if it isn't a closure, or isn't closed.
     */
    private static function findClosureEnd(File $phpcsFile, int $targetPtr): ?int
    {
        $keywordPtr = self::findClosureKeyword($phpcsFile, $targetPtr);
        if ($keywordPtr === null) {
            return null;
        }

        $tokens = $phpcsFile->getTokens();
        if ($tokens[$keywordPtr]['code'] === T_FN) {
            return self::findArrowFunctionEnd($phpcsFile, $keywordPtr);
        }

        $closer = $tokens[$keywordPtr]['scope_closer'] ?? null;

        return is_int($closer) ? $closer : null;
    }

    /**
     * Find the last token of an arrow function's body. PHP_CodeSniffer's scope closer for `fn` is sometimes that token,
     * and sometimes the token that ends the body, such as a `;`, a `,`, or a bracket around the arrow function.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $fnPtr The position of `fn`.
     * @return ?int The position of the body's last token, or null if it isn't known.
     */
    private static function findArrowFunctionEnd(File $phpcsFile, int $fnPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$fnPtr]['scope_closer'] ?? null;
        if (!is_int($closer)) {
            return null;
        }

        $code = $tokens[$closer]['code'];
        $opener = $tokens[$closer]['parenthesis_opener'] ?? $tokens[$closer]['bracket_opener'] ?? null;
        $isEnd = in_array($code, [T_SEMICOLON, T_COMMA, T_CLOSE_TAG, T_DOUBLE_ARROW, T_INLINE_ELSE], true)
            || (is_int($opener) && $opener < $fnPtr);
        if (!$isEnd) {
            return $closer;
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($closer - 1), $fnPtr, true);

        return $last === false ? null : $last;
    }

    /**
     * Find the length of the lines from one token's to another's, if they were joined into one: each line break and the
     * indent after it become a single space, or nothing after `(` or `[`, or before `)` or `]`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $fromPtr The position of a token on the first line.
     * @param int $toPtr The position of a token on the last line.
     * @return int The number of characters on the joined line, from the first line's start to the last line's end.
     */
    private static function joinedLength(File $phpcsFile, int $fromPtr, int $toPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $fromPtr;
        while ($start > 0 && $tokens[($start - 1)]['line'] === $tokens[$fromPtr]['line']) {
            $start--;
        }

        $tight = [T_OPEN_PARENTHESIS, T_OPEN_SQUARE_BRACKET, T_OPEN_SHORT_ARRAY];
        $tightAfter = [T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_SHORT_ARRAY];
        $content = '';
        $count = count($tokens);
        $lastLine = $tokens[$toPtr]['line'];
        for ($i = $start; $i < $count && $tokens[$i]['line'] <= $lastLine; $i++) {
            $text = $tokens[$i]['content'];
            if ($tokens[$i]['code'] === T_WHITESPACE && str_contains($text, "\n") && $tokens[$i]['line'] < $lastLine) {
                $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($i - 1), null, true);
                $next = $phpcsFile->findNext(T_WHITESPACE, ($i + 1), null, true);
                $isTight = ($previous !== false && in_array($tokens[$previous]['code'], $tight, true))
                    || ($next !== false && in_array($tokens[$next]['code'], $tightAfter, true));
                $text = $isTight ? '' : ' ';

                // Skip the next line's indent.
                while (($i + 1) < $count && $tokens[($i + 1)]['code'] === T_WHITESPACE) {
                    $i++;
                }
            }

            $content .= $text;
        }

        return mb_strlen(rtrim($content, "\r\n"));
    }

    /**
     * Move the lines after a token's line, up to and including another token's line, left or right. A string's,
     * heredoc's or nowdoc's lines are left alone, as moving them would change its value.
     *
     * It doesn't start a changeset, so it can be used inside one.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $fromPtr The position of a token on the line before the first line to move.
     * @param int $toPtr The position of a token on the last line to move.
     * @param int $shift The number of spaces to add, or to remove if negative.
     */
    private static function shiftLines(File $phpcsFile, int $fromPtr, int $toPtr, int $shift): void
    {
        if ($shift === 0) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $fromLine = $tokens[$fromPtr]['line'];
        $skipped = [
            T_HEREDOC,
            T_NOWDOC,
            T_END_HEREDOC,
            T_END_NOWDOC,
            T_CONSTANT_ENCAPSED_STRING,
            T_DOUBLE_QUOTED_STRING,
            T_INLINE_HTML,
        ];
        for ($i = ($fromPtr + 1); $i <= $toPtr; $i++) {
            if ($tokens[$i]['column'] !== 1 || $tokens[$i]['line'] === $fromLine) {
                continue;
            }

            $code = $tokens[$i]['code'];
            $content = $tokens[$i]['content'];
            if (in_array($code, $skipped, true) || trim($content) === '') {
                // A blank line, or a line whose start is part of a value.
                if (!in_array($code, [T_WHITESPACE, T_DOC_COMMENT_WHITESPACE], true) || str_contains($content, "\n")) {
                    continue;
                }
            }

            $text = ltrim($content, ' ');
            $indent = max(0, (strlen($content) - strlen($text) + $shift));
            $phpcsFile->fixer->replaceToken($i, str_repeat(' ', $indent) . $text);
        }
    }

    /**
     * Report a target that shares a line with two or more attribute blocks, and fix it onto the next line. It's
     * indented as the line is, or one level more if code comes before the attributes, as in `$f = #[A]`. A closure's
     * later lines move with it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the last attribute block's opener.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the target's first token.
     */
    private function reportTargetOnSameLine(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $error = 'With two or more attribute blocks, the target must be on the line after them.';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($closerPtr + 1), $targetPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $firstOnLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
        assert(is_int($firstOnLine));
        $extra = $tokens[$firstOnLine]['code'] === T_ATTRIBUTE ? 0 : $this->indent;
        $indent = $tokens[$firstOnLine]['column'] - 1 + $extra;

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setBetween($phpcsFile, $closerPtr, $targetPtr, $phpcsFile->eolChar . str_repeat(' ', $indent));

        // A closure's later lines, its body or a wrapped `=>`, move with it.
        $endPtr = self::findClosureEnd($phpcsFile, $targetPtr);
        if ($endPtr !== null) {
            self::shiftLines(
                $phpcsFile,
                $targetPtr,
                $endPtr,
                ($indent - LayoutHelper::lineIndent($phpcsFile, $targetPtr)),
            );
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether an attribute's target is a property hook that fits on a line: a short hook, as in `get => 1;`, or
     * one with no body, as in `get;`. A hook with a body in braces is laid out like a method, so it isn't one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $targetPtr The position of the first token after the attributes.
     * @return bool True if it's such a hook, with or without `final` or `&` before its name.
     */
    private static function isHookWithoutBlock(File $phpcsFile, int $targetPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $skip = Tokens::EMPTY_TOKENS + [
            T_FINAL => T_FINAL,
            T_BITWISE_AND => T_BITWISE_AND,
            T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG => T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG,
            T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG => T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG,
        ];
        $namePtr = $phpcsFile->findNext($skip, $targetPtr, null, true);
        if ($namePtr === false || !PropertyHookHelper::isHookName($phpcsFile, $namePtr)) {
            return false;
        }

        // A `set` hook can have a parameter list before its body.
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($namePtr + 1), null, true);
        if ($next !== false && $tokens[$next]['code'] === T_OPEN_PARENTHESIS) {
            $closer = $tokens[$next]['parenthesis_closer'] ?? $next;
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closer + 1), null, true);
        }

        return $next === false || $tokens[$next]['code'] !== T_OPEN_CURLY_BRACKET;
    }

    /**
     * Check that nothing comes between an attribute block and its target: no comment, as the attributes go immediately
     * prior to the structure, and no blank line before a target on a later line, as section 12.2 says.
     *
     * Another attribute block may come between them, but a comment between two blocks is between the first one and its
     * target, so it's reported too. A comment at the end of an attribute's line is allowed, as the next block or the
     * target still follows on the next line.
     *
     * A docblock there is reported by SlevomatCodingStandard.Attributes.RequireAttributeAfterDocComment, and a blank
     * line before a parameter by Jumbo.Functions.MultiLineFunctionDeclaration, so both are left alone. A comment before
     * a parameter is reported, as for the other targets.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     * @param int $closerPtr The position of the attribute block's closer.
     * @param int $targetPtr The position of the first token after the attributes.
     */
    private static function checkBeforeTarget(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $isParameter = AttributeHelper::findParameterListOpener($phpcsFile, $stackPtr) !== null;
        if ($phpcsFile->findNext(T_DOC_COMMENT_OPEN_TAG, ($closerPtr + 1), $targetPtr) !== false) {
            return;
        }

        // A comment at the end of the attribute's line, e.g. `#[Override] // Stringable`, is fine. One before
        // something on the same line isn't, as in `#[A] /* Why. */ #[B]`.
        $isSameLine = $tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line'];
        for ($i = ($closerPtr + 1); $i < $targetPtr; $i++) {
            $isComment = isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']]);
            if ($isComment && ($isSameLine || $tokens[$i]['line'] > $tokens[$closerPtr]['line'])) {
                $phpcsFile->addError(
                    'There must be no comment between an attribute and its target',
                    $closerPtr,
                    self::CODE_COMMENT_BEFORE_TARGET,
                );
                return;
            }
        }

        if (
            $isSameLine || $isParameter || $tokens[$targetPtr]['code'] === T_ATTRIBUTE
            || LayoutHelper::countBlankLinesBetween($phpcsFile, $closerPtr, $targetPtr) === 0
        ) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'There must be no blank line between an attribute and its target',
            $closerPtr,
            self::CODE_BLANK_LINE_AFTER,
        );
        if (!$fix) {
            return;
        }

        // Remove only the blank lines, keeping any comment at the end of the attribute's line.
        $phpcsFile->fixer->beginChangeset();
        for ($i = ($closerPtr + 1); $i < $targetPtr; $i++) {
            $line = $tokens[$i]['line'];
            $isBlankLine = $tokens[$i]['code'] === T_WHITESPACE && $tokens[$i]['column'] === 1
                && $line > $tokens[$closerPtr]['line'] && $line < $tokens[$targetPtr]['line'];
            if ($isBlankLine) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check that there's no blank line between an attribute block and a docblock or attribute block before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     */
    private static function checkBlankLineBefore(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($stackPtr - 1), null, true);
        if (
            $previous === false
            || !in_array($tokens[$previous]['code'], [T_DOC_COMMENT_CLOSE_TAG, T_ATTRIBUTE_END], true)
            || LayoutHelper::countBlankLinesBetween($phpcsFile, $previous, $stackPtr) === 0
        ) {
            return;
        }

        $error = $tokens[$previous]['code'] === T_DOC_COMMENT_CLOSE_TAG
            ? 'There must be no blank line between a docblock and the attributes after it'
            : 'There must be no blank line between two attribute blocks';
        $fix = $phpcsFile->addFixableError($error, $stackPtr, self::CODE_BLANK_LINE_BEFORE);
        if (!$fix) {
            return;
        }

        $indent = str_repeat(' ', ($tokens[$stackPtr]['column'] - 1));
        FixerHelper::replaceBetween($phpcsFile, $previous, $stackPtr, "{$phpcsFile->eolChar}{$indent}");
    }

    /**
     * Check that an attribute inline with its parameter is separated from it by a single space.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closerPtr The position of the attribute block's closer.
     * @param int $targetPtr The position of the first token of the parameter.
     */
    private static function checkParameterSpacing(File $phpcsFile, int $closerPtr, int $targetPtr): void
    {
        $error = 'Expected 1 space between an attribute and its parameter';
        self::checkInlineSpacing($phpcsFile, $closerPtr, $targetPtr, $error, self::CODE_PARAMETER_SPACING);
    }

    /**
     * Check the layout of an anonymous class's attributes, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $newPtr The position of `new`.
     * @param int $anonClassPtr The position of `class`, or of `readonly` before it.
     */
    private function processAnonClass(File $phpcsFile, int $newPtr, int $anonClassPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $newPtr) + $this->indent);

        // The attribute blocks, and whether each starts a line at the right indent, as `class` must.
        $blocks = [];
        $isValid = true;
        $previous = $newPtr;
        for ($i = ($newPtr + 1); $i < $anonClassPtr; $i++) {
            if ($tokens[$i]['code'] !== T_ATTRIBUTE) {
                continue;
            }

            $closer = $tokens[$i]['attribute_closer'];
            $blocks[] = $phpcsFile->getTokensAsString($i, ($closer - $i + 1));
            $isValid = $isValid && self::startsLineAt($phpcsFile, $i, $previous, strlen($indent));

            // The first block starts on the line after `new`, or after comments on the lines between, but not after a
            // blank line.
            if ($previous === $newPtr) {
                $isValid = $isValid && LayoutHelper::countBlankLinesBetween($phpcsFile, $newPtr, $i) === 0;
            }

            $previous = $closer;
            $i = $closer;
        }

        $isValid = $isValid && self::startsLineAt($phpcsFile, $anonClassPtr, $previous, strlen($indent));
        if ($isValid) {
            return;
        }

        $error = 'Attributes on an anonymous class must start on the line after "new", indented once, with "class" on '
            . 'the line after them';

        // A comment between them would be lost.
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($newPtr + 1), $anonClassPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $newPtr, self::CODE_ANON_CLASS)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::blankBetween($phpcsFile, $newPtr, $anonClassPtr);

        $layout = '';
        foreach ($blocks as $block) {
            $layout .= "{$phpcsFile->eolChar}{$indent}{$block}";
        }

        $phpcsFile->fixer->addContent($newPtr, "{$layout}{$phpcsFile->eolChar}{$indent}");
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check that a token starts a line after the previous token, at the given indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @param int $previousPtr The position of the token that must be on an earlier line.
     * @param int $indent The number of spaces expected before the token.
     * @return bool True if the token is laid out that way.
     */
    private static function startsLineAt(File $phpcsFile, int $ptr, int $previousPtr, int $indent): bool
    {
        $tokens = $phpcsFile->getTokens();

        return $tokens[$ptr]['line'] > $tokens[$previousPtr]['line'] && $tokens[$ptr]['column'] === ($indent + 1);
    }

    /**
     * Check a closure's attribute, as for a parameter when the closure is a call's argument.
     *
     * In a call's argument list that isn't split, the attribute is inline with the closure, after a single space. A
     * closure split over lines doesn't split the list, as section 4.7 says. In a split list, the attribute is on its
     * own line before the closure, which is indented the same. Anywhere else, PER says nothing, so only the spacing is
     * checked.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the last attribute block's opener.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the closure's first token.
     */
    private function processClosure(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $firstPtr = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr);
        $arguments = self::findCallArguments($phpcsFile, $firstPtr);
        if ($arguments === null && $firstPtr !== $stackPtr) {
            if (self::isSingleLineContext($phpcsFile, $firstPtr, $targetPtr)) {
                self::checkSameLineSpacing($phpcsFile, $closerPtr, $targetPtr);
            } elseif ($tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line']) {
                $this->reportTargetOnSameLine($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
            }

            return;
        }

        if ($arguments === null) {
            self::checkSameLineSpacing($phpcsFile, $closerPtr, $targetPtr);
            return;
        }

        // The closure is a direct argument, so the innermost parentheses around its attributes are the call's.
        $listOpener = Parentheses::getLastOpener($phpcsFile, $firstPtr);
        $listCloser = $listOpener === false ? null : ($tokens[$listOpener]['parenthesis_closer'] ?? null);
        if (!is_int($listOpener) || !is_int($listCloser)) {
            return;
        }

        if (!LayoutHelper::isSplitList($phpcsFile, $listOpener, $listCloser)) {
            self::checkInlineSpacing(
                $phpcsFile,
                $closerPtr,
                $targetPtr,
                'In a single-line argument list, a closure\'s attribute must be inline, after a single space',
                self::CODE_CLOSURE_SPACING,
            );
            return;
        }

        $startsLine = LayoutHelper::startsLine($phpcsFile, $stackPtr);
        $indent = $tokens[$stackPtr]['column'] - 1;
        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($closerPtr + 1), $targetPtr) !== false;

        if ($tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line']) {
            $error = 'In a multi-line argument list, a closure\'s attribute must be on the line before it.';
            $isFixable = $startsLine && !$hasComment;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
                FixerHelper::replaceBetween(
                    $phpcsFile,
                    $closerPtr,
                    $targetPtr,
                    $phpcsFile->eolChar . str_repeat(' ', $indent),
                );
            }

            return;
        }

        // The attribute is indented the same as its closure, the argument, as section 12.2 says of a parameter.
        $expected = $tokens[$targetPtr]['column'] - 1;
        if (!$startsLine || $indent === $expected) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'In a multi-line argument list, a closure\'s attribute must be indented the same as the closure; expected '
                . '%s spaces, found %s',
            $stackPtr,
            self::CODE_CLOSURE_INDENT,
            [$expected, $indent],
        );
        if (!$fix) {
            return;
        }

        FixerHelper::setIndent($phpcsFile, $stackPtr, $expected);
    }

    /**
     * Check that an attribute on its target's line is followed by a single space.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the target's first token.
     */
    private static function checkSameLineSpacing(File $phpcsFile, int $closerPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line']) {
            $error = 'Expected 1 space between an attribute and its target on the same line';
            self::checkInlineSpacing($phpcsFile, $closerPtr, $targetPtr, $error, self::CODE_SAME_LINE_SPACING);
        }
    }

    /**
     * Check that an attribute is on its target's line, after a single space, and fix it to that.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the target's first token.
     * @param string $error The error message.
     * @param string $code The error code.
     */
    private static function checkInlineSpacing(
        File $phpcsFile,
        int $closerPtr,
        int $targetPtr,
        string $error,
        string $code,
    ): void {
        FixerHelper::requireSingleSpace($phpcsFile, $closerPtr, $targetPtr, $error, $code, $closerPtr, false);
    }

    /**
     * Find the arguments of the call an attributed closure is a direct argument of, if any.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of the closure's first attribute block's opener.
     * @return array<int|string, array<string, int|string>>|null The call's arguments, as PHPCSUtils'
     *     PassedParameters::getParameters() gives them, or null if the closure isn't one of them.
     */
    private static function findCallArguments(File $phpcsFile, int $attributePtr): ?array
    {
        $opener = Parentheses::getLastOpener($phpcsFile, $attributePtr);
        if ($opener === false) {
            return null;
        }

        $tokens = $phpcsFile->getTokens();
        $namePtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($opener - 1), null, true);
        if ($namePtr === false || !isset(Collections::functionCallTokens()[$tokens[$namePtr]['code']])) {
            return null;
        }

        // A named argument's closure follows `name:`, so it can't start its own line; it's treated as being elsewhere.
        $arguments = PassedParameters::getParameters($phpcsFile, $namePtr);
        foreach ($arguments as $argument) {
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, (int) $argument['start'], null, true);
            if ($first === $attributePtr) {
                return isset($argument['name_token']) ? null : $arguments;
            }
        }

        return null;
    }

    /**
     * Check whether an attribute's target is a closure or arrow function, which section 12.2 doesn't list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $targetPtr The position of the first token after the attributes.
     * @return bool True for `function`, `fn`, or `static` before either.
     */
    private static function isClosure(File $phpcsFile, int $targetPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$targetPtr]['code'] === T_STATIC) {
            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($targetPtr + 1), null, true);
            if ($targetPtr === false) {
                return false;
            }
        }

        return $tokens[$targetPtr]['code'] === T_CLOSURE || $tokens[$targetPtr]['code'] === T_FN;
    }

    /**
     * Find the anonymous class an attribute is on, if any.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of the attribute opener.
     * @return ?int The position of `class`, or of `readonly` before it, where the rest of the declaration starts.
     *   Null if the attribute isn't on an anonymous class.
     */
    private static function findAnonClass(File $phpcsFile, int $attributePtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $attributePtr;
        while ($tokens[$next]['code'] === T_ATTRIBUTE && isset($tokens[$next]['attribute_closer'])) {
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($tokens[$next]['attribute_closer'] + 1), null, true);
            if ($next === false) {
                return null;
            }
        }

        // `readonly` is the only modifier an anonymous class can have.
        $class = $next;
        if ($tokens[$class]['code'] === T_READONLY) {
            $class = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($class + 1), null, true);
        }

        return $class !== false && $tokens[$class]['code'] === T_ANON_CLASS ? $next : null;
    }

    /**
     * Report several attributes in one block that spans more than one line, and fix it by putting each attribute in its
     * own block, on its own line, at the block's indentation.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     */
    private static function checkJoined(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['attribute_closer'] ?? null;
        if (!is_int($closer) || $tokens[$closer]['line'] === $tokens[$stackPtr]['line']) {
            return;
        }

        $attributes = [];
        foreach (AttributeBlock::getAttributes($phpcsFile, $stackPtr) as $attribute) {
            $start = $attribute['start'];
            $end = $attribute['end'];
            if (is_int($start) && is_int($end)) {
                $attributes[] = trim($phpcsFile->getTokensAsString($start, ($end - $start + 1)));
            }
        }
        if (count($attributes) < 2) {
            return;
        }

        // A comment outside an attribute would be lost or misplaced by the fix, so leave that to a person.
        $error = 'Attributes in a block split over several lines must be in separate blocks';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $stackPtr, $closer) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_JOINED)) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr));
        $blocks = array_map(static fn(string $attribute): string => "#[{$attribute}]", $attributes);

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stackPtr, implode("{$phpcsFile->eolChar}{$indent}", $blocks));
        for ($i = ($stackPtr + 1); $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
