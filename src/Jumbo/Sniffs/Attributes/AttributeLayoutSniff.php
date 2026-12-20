<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Attributes;

use Jumbo\Helpers\AttributeHelper;
use Jumbo\Helpers\ExpressionHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\AttributeBlock;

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
 * the ones section 12.2 lists, a closure or arrow function, an enum case, and a hook with a body in braces.
 *
 * A closure or an arrow function is a function, so each of its attribute blocks goes on its own line too, with the
 * closure on the line after the last, indented the same. An attribute can't have its own line while code comes before
 * it, so the fix depends on what that code is. After the `(`, `[` or `,` of a list, as for an argument or an array's
 * element, the fix starts a new line before the first block, and the list's own sniff lays the list out. After anything
 * else, as in `$f = #[A]`, `return #[A]` or a named argument's `callback: #[A]`, a line can't end there, so the fix
 * puts the blocks and the closure in parentheses: `(` after the code, each block and the closure on a line of its own,
 * indented once, and `)` on a line of its own. A closure already in parentheses of its own gets no more.
 *
 * An enum case isn't in section 12.2's list either. It's treated as a constant, which is how PHP targets its
 * attributes, so its attribute goes on the line before. Nor is a property hook. A hook with a body in braces is laid
 * out like a method, so its attribute goes on the line before, as a method's does. A short hook, as in `get => 1;`, or
 * one with no body, as in `get;`, fits on a line, so its attribute may share it. A hook's parameter follows the
 * parameter rule.
 *
 * Where an attribute may be on its target's line, on such a hook, it's followed by a single space, as section 12.2
 * requires for a parameter in a single-line list.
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
 * share a line, each followed by a single space, where everything is on one line: in a single-line parameter list, and
 * before a short hook, or one with no body, on the blocks' line. Everywhere else, two blocks on one line are reported
 * as BlocksOnOneLine, and the target goes on the line after the blocks.
 *
 * Section 12.1 says the name follows the `#[`, and the `]` the name or its arguments, so a comment in either place is
 * reported, as CommentInsideBrackets. Universal.Attributes.BracketSpacing only looks for white space there.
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
    public const string CODE_COMMENT_INSIDE_BRACKETS = 'CommentInsideBrackets';
    public const string CODE_PARAMETER_SPACING = 'ParameterSpacing';
    public const string CODE_CLOSURE_INDENT = 'ClosureIndent';
    public const string CODE_SAME_LINE_SPACING = 'SameLineSpacing';
    public const string CODE_BLOCK_SPACING = 'BlockSpacing';
    public const string CODE_JOINED = 'Joined';
    public const string CODE_BLOCKS_ON_ONE_LINE = 'BlocksOnOneLine';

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

        self::checkCommentInsideBrackets($phpcsFile, $stackPtr);
        self::checkJoined($phpcsFile, $stackPtr);
        self::checkBlankLineBefore($phpcsFile, $stackPtr);
        $closerPtr = $tokens[$stackPtr]['attribute_closer'];
        $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);

        if ($targetPtr === false) {
            return;
        }

        self::checkBeforeTarget($phpcsFile, $stackPtr, $closerPtr, $targetPtr);

        // An anonymous class's attributes are checked together, from the first one.
        $anonClassPtr = self::findAnonClass($phpcsFile, $stackPtr);
        if ($anonClassPtr !== null) {
            $newPtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
            if ($newPtr !== false && $tokens[$newPtr]['code'] === T_NEW) {
                $this->processAnonClass($phpcsFile, $newPtr, $anonClassPtr);
            }

            return;
        }

        $firstPtr = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr);
        $groupTargetPtr = self::findGroupTarget($phpcsFile, $firstPtr);
        if ($groupTargetPtr === null) {
            return;
        }

        // A closure is a function, so each of its blocks is on its own line, wherever the closure is.
        if (TokenHelper::findClosureKeyword($phpcsFile, $groupTargetPtr) !== null) {
            $this->processClosure($phpcsFile, $stackPtr, $firstPtr, $groupTargetPtr);
            return;
        }

        self::checkStartsLine($phpcsFile, $stackPtr);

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

            // Only a parameter or a hook with no body in braces can share a line with its blocks.
            $canShareLine = AttributeHelper::findParameterListOpener($phpcsFile, $firstPtr) !== null
                || self::isHookWithoutBlock($phpcsFile, $groupTargetPtr);
            $extra = self::isContinued($phpcsFile, $firstPtr) ? $this->indent : 0;
            $indent = LayoutHelper::lineIndent($phpcsFile, $firstPtr) + $extra;
            self::reportBlocksOnOneLine($phpcsFile, $closerPtr, $targetPtr, $indent, $canShareLine);
            return;
        }

        $isGroup = $firstPtr !== $stackPtr;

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
            self::reportTargetOnSameLine($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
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
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $closerPtr + 1, $targetPtr) === false;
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
     * An attribute that may share a line isn't checked: one on a parameter, or a hook with no body in braces. A
     * closure's is checked with its other blocks, as its fix depends on what comes before it.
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

            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);
        }

        if (
            $targetPtr === false || self::isHookWithoutBlock($phpcsFile, $targetPtr)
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
        $indent = LayoutHelper::lineIndent($phpcsFile, $isTargetOnLine ? $stackPtr : $targetPtr);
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

            $targetPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);
            if ($targetPtr === false) {
                return null;
            }
        }

        return $targetPtr;
    }

    /**
     * Check whether a run of attribute blocks and its target are in a single-line context, where two or more blocks may
     * share a line: a single-line parameter list, or a short hook, or one with no body, on the blocks' line.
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

        return $tokens[$targetPtr]['line'] === $tokens[$firstPtr]['line']
            && self::isHookWithoutBlock($phpcsFile, $targetPtr);
    }

    /**
     * Check whether a run of attribute blocks continues a statement: code comes before the first block on its line, as
     * in `function a(#[A]`, and it isn't the end of another statement, as in `public int $a = 1; #[A]`.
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
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $firstPtr - 1, null, true);

        return $previous !== false && !in_array($tokens[$previous]['code'], [T_SEMICOLON, T_CLOSE_CURLY_BRACKET], true);
    }

    /**
     * Report an attribute block on the same line as the block before it, and fix it onto a line of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closerPtr The position of the earlier block's closer.
     * @param int $nextPtr The position of the next block's opener.
     * @param int $indent The number of spaces to indent the next block by, on its new line.
     * @param bool $canShareLine Whether the target is one whose blocks may share its line, where they all fit on it.
     */
    private static function reportBlocksOnOneLine(
        File $phpcsFile,
        int $closerPtr,
        int $nextPtr,
        int $indent,
        bool $canShareLine,
    ): void {
        $error = $canShareLine
            ? 'Each attribute block must be on a line of its own, unless they and their target are all on one line'
            : 'Each attribute block must be on a line of its own.';

        // A comment between the blocks would have to move too, so leave that to a person.
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $closerPtr + 1, $nextPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $nextPtr, self::CODE_BLOCKS_ON_ONE_LINE)) {
            return;
        }

        $break = $phpcsFile->eolChar . str_repeat(' ', $indent);
        FixerHelper::replaceBetween($phpcsFile, $closerPtr, $nextPtr, $break);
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
        for ($i = $fromPtr + 1; $i <= $toPtr; $i++) {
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
            $indent = max(0, strlen($content) - strlen($text) + $shift);
            $phpcsFile->fixer->replaceToken($i, str_repeat(' ', $indent) . $text);
        }
    }

    /**
     * Report a hook that shares a line with two or more attribute blocks, and fix it onto the next line. It's indented
     * as the line is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the last attribute block's opener.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the target's first token.
     */
    private static function reportTargetOnSameLine(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $error = 'With two or more attribute blocks, the target must be on the line after them.';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $closerPtr + 1, $targetPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr));
        FixerHelper::replaceBetween($phpcsFile, $closerPtr, $targetPtr, "{$phpcsFile->eolChar}{$indent}");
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
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $namePtr + 1, null, true);
        if ($next !== false && $tokens[$next]['code'] === T_OPEN_PARENTHESIS) {
            $closer = $tokens[$next]['parenthesis_closer'] ?? $next;
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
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
     * A docblock there is reported by Jumbo.Attributes.RequireAttributeAfterDocComment, and a blank line before a
     * parameter by Jumbo.Functions.MultiLineFunctionDeclaration, so both are left alone. A comment before a parameter
     * is reported, as for the other targets.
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
        if ($phpcsFile->findNext(T_DOC_COMMENT_OPEN_TAG, $closerPtr + 1, $targetPtr) !== false) {
            return;
        }

        // A comment at the end of the attribute's line, e.g. `#[Override] // Stringable`, is fine. One before
        // something on the same line isn't, as in `#[A] /* Why. */ #[B]`.
        $isSameLine = $tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line'];
        for ($i = $closerPtr + 1; $i < $targetPtr; $i++) {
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
        for ($i = $closerPtr + 1; $i < $targetPtr; $i++) {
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
        $skipped = Tokens::PHPCS_ANNOTATION_TOKENS + [T_WHITESPACE => T_WHITESPACE, T_COMMENT => T_COMMENT];
        $previous = $phpcsFile->findPrevious($skipped, $stackPtr - 1, null, true);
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

        // Remove only the blank lines, keeping any comment.
        $blankLines = array_filter(
            range($previous + 1, $stackPtr - 1),
            static fn(int $ptr): bool => LayoutHelper::isBlankLine($phpcsFile, $ptr),
        );
        FixerHelper::removeTokens($phpcsFile, array_values($blankLines));
    }

    /**
     * Report a comment straight after an attribute block's `#[`, or straight before its `]`. Section 12.1 says the name
     * follows the `#[`, and the `]` follows the name or its arguments. Where the comment goes is left to a person.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     */
    private static function checkCommentInsideBrackets(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['attribute_closer'];
        $first = (int) $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        if (isset(Tokens::COMMENT_TOKENS[$tokens[$first]['code']])) {
            $error = 'There must be no comment between an attribute block\'s "#[" and the attribute\'s name';
            $phpcsFile->addError($error, $first, self::CODE_COMMENT_INSIDE_BRACKETS);
        }

        $last = (int) $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, null, true);
        if (isset(Tokens::COMMENT_TOKENS[$tokens[$last]['code']]) && $last !== $first) {
            $error = 'There must be no comment before an attribute block\'s "]"';
            $phpcsFile->addError($error, $last, self::CODE_COMMENT_INSIDE_BRACKETS);
        }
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
        for ($i = $newPtr + 1; $i < $anonClassPtr; $i++) {
            if ($tokens[$i]['code'] !== T_ATTRIBUTE) {
                continue;
            }

            $closer = $tokens[$i]['attribute_closer'];
            $blocks[] = $phpcsFile->getTokensAsString($i, $closer - $i + 1);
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
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $newPtr + 1, $anonClassPtr) === false;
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
     * Check a closure's or an arrow function's attribute blocks. Section 12.2 puts a function's attributes on their own
     * line, and a closure is a function. So each block is on a line of its own, and the closure on the line after the
     * last, all indented the same as the first block.
     *
     * Where the first block's line starts is the layout's around it: a list's, for an argument or an array's element,
     * or the closure's own parentheses, which are checked here.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the closure's first token.
     */
    private function processClosure(File $phpcsFile, int $stackPtr, int $firstPtr, int $targetPtr): void
    {
        // The first block's fix lays out all the blocks and the closure, so nothing else is reported before it's done.
        if (!LayoutHelper::startsLine($phpcsFile, $firstPtr)) {
            if ($stackPtr === $firstPtr) {
                $this->reportClosureAfterCode($phpcsFile, $firstPtr, $targetPtr);
            }

            return;
        }

        if ($stackPtr === $firstPtr && $this->reportParenthesesIndent($phpcsFile, $firstPtr, $targetPtr)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $closerPtr = $tokens[$stackPtr]['attribute_closer'];
        $nextPtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);
        if ($nextPtr === false) {
            return;
        }

        $expected = $tokens[$firstPtr]['column'] - 1;
        if ($tokens[$nextPtr]['line'] === $tokens[$closerPtr]['line'] && $nextPtr !== $targetPtr) {
            self::reportBlocksOnOneLine($phpcsFile, $closerPtr, $nextPtr, $expected, false);
            return;
        }

        if ($tokens[$nextPtr]['line'] === $tokens[$closerPtr]['line']) {
            self::reportClosureOnSameLine($phpcsFile, $stackPtr, $closerPtr, $targetPtr, $expected);
            return;
        }

        // The next block, or the closure, is indented the same as the first block.
        $found = $tokens[$nextPtr]['column'] - 1;
        if (!LayoutHelper::startsLine($phpcsFile, $nextPtr) || $found === $expected) {
            return;
        }

        $error = 'A closure and its attributes must be indented the same; expected %s spaces, found %s';
        if (!$phpcsFile->addFixableError($error, $nextPtr, self::CODE_CLOSURE_INDENT, [$expected, $found])) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setIndent($phpcsFile, $nextPtr, $expected);

        // The closure's later lines move with it.
        $endPtr = $nextPtr === $targetPtr ? TokenHelper::findClosureEnd($phpcsFile, $targetPtr) : null;
        if ($endPtr !== null) {
            self::shiftLines($phpcsFile, $targetPtr, $endPtr, $expected - $found);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check the indent of a closure in its own parentheses, where its first attribute block starts the line after the
     * opening parenthesis: the blocks and the closure are indented once past that parenthesis's line, and a closing
     * parenthesis that starts a line is level with it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the closure's first token.
     * @return bool True if it's reported.
     */
    private function reportParenthesesIndent(File $phpcsFile, int $firstPtr, int $targetPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $firstPtr - 1, null, true);
        $endPtr = TokenHelper::findClosureEnd($phpcsFile, $targetPtr);
        if ($opener === false || $endPtr === null || !ExpressionHelper::isGrouping($phpcsFile, $opener)) {
            return false;
        }

        $closer = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $endPtr + 1, null, true);
        if ($closer === false || $closer !== ($tokens[$opener]['parenthesis_closer'] ?? null)) {
            return false;
        }

        $base = LayoutHelper::lineIndent($phpcsFile, $opener);
        $expected = $base + $this->indent;
        $found = $tokens[$firstPtr]['column'] - 1;
        $startsLine = LayoutHelper::startsLine($phpcsFile, $closer);
        $isCloserLevel = !$startsLine || ($tokens[$closer]['column'] - 1) === $base;
        if ($found === $expected && $isCloserLevel) {
            return false;
        }

        $error = 'A closure in parentheses, with its attributes, must be indented once past the line of the opening '
            . 'parenthesis, and the closing parenthesis level with that line';
        if (!$phpcsFile->addFixableError($error, $firstPtr, self::CODE_CLOSURE_INDENT)) {
            return true;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setIndent($phpcsFile, $firstPtr, $expected);
        self::shiftLines($phpcsFile, $firstPtr, $endPtr, $expected - $found);
        if ($startsLine && $tokens[$closer]['line'] !== $tokens[$endPtr]['line']) {
            FixerHelper::setIndent($phpcsFile, $closer, $base);
        }

        $phpcsFile->fixer->endChangeset();

        return true;
    }

    /**
     * Report a closure on the same line as its last attribute block, and fix it onto the next line, with its later
     * lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the last attribute block's opener.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the closure's first token.
     * @param int $indent The number of spaces to indent the closure by, on its new line.
     */
    private static function reportClosureOnSameLine(
        File $phpcsFile,
        int $stackPtr,
        int $closerPtr,
        int $targetPtr,
        int $indent,
    ): void {
        // A comment between the attribute and the closure would have to move too, so leave that to a person.
        $error = 'An attribute must be on the line before its target.';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $closerPtr + 1, $targetPtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setBetween($phpcsFile, $closerPtr, $targetPtr, $phpcsFile->eolChar . str_repeat(' ', $indent));

        // The closure's later lines, its body or a wrapped `=>`, move with it.
        $endPtr = TokenHelper::findClosureEnd($phpcsFile, $targetPtr);
        if ($endPtr !== null) {
            self::shiftLines(
                $phpcsFile,
                $targetPtr,
                $endPtr,
                $indent - LayoutHelper::lineIndent($phpcsFile, $targetPtr),
            );
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a closure's first attribute block when code comes before it on its line, and fix it by laying out all the
     * blocks and the closure, each on a line of its own.
     *
     * What comes before decides how. After a list's `(`, `[` or `,`, as for an argument or an array's element, a new
     * line starts before the first block, and the list's own sniff lays out the rest of the list. After anything else,
     * as in `$f = #[A]`, `return #[A]` or a named argument's `callback: #[A]`, a line can't end there, so the blocks
     * and the closure go in parentheses: `(` after the code, each block and the closure indented once, and `)` on a
     * line of its own. A closure already in parentheses of its own gets no more.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstPtr The position of the first attribute block's opener.
     * @param int $targetPtr The position of the closure's first token.
     */
    private function reportClosureAfterCode(File $phpcsFile, int $firstPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $error = 'An attribute must be on its own line, with no code before it.';
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $firstPtr - 1, null, true);
        $endPtr = TokenHelper::findClosureEnd($phpcsFile, $targetPtr);
        if ($previous === false || $endPtr === null) {
            $phpcsFile->addError($error, $firstPtr, self::CODE_NOT_ON_OWN_LINE);
            return;
        }

        $code = $tokens[$previous]['code'];
        $isGrouping = ExpressionHelper::isGrouping($phpcsFile, $previous);
        $isListItem
            = in_array($code, [T_COMMA, T_OPEN_SHORT_ARRAY], true) || ($code === T_OPEN_PARENTHESIS && !$isGrouping);

        // The closure's own parentheses, as in `(#[A] fn() => 1)()`.
        $afterEnd = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $endPtr + 1, null, true);
        $groupCloser = $isGrouping ? ($tokens[$previous]['parenthesis_closer'] ?? null) : null;
        $ownCloser = is_int($groupCloser) && $afterEnd === $groupCloser ? $groupCloser : null;

        // A comment before the closure, or before its closing parenthesis, would have to move, so leave that to a
        // person.
        $hasCommentBefore = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $previous + 1, $targetPtr) !== false;
        $hasCommentAfter
            = $ownCloser !== null && $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $endPtr + 1, $ownCloser) !== false;
        $isFixable = !$hasCommentBefore && !$hasCommentAfter;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $firstPtr, self::CODE_NOT_ON_OWN_LINE)) {
            return;
        }

        // A list's item is level with the list's other items: indented once if the list starts on this line.
        $base = LayoutHelper::lineIndent($phpcsFile, $firstPtr);
        $container = TokenHelper::findContainer($phpcsFile, $firstPtr);
        $isLevel = $isListItem && $container !== null && $tokens[$container]['line'] !== $tokens[$firstPtr]['line'];
        $indent = $isLevel ? $base : ($base + $this->indent);
        $break = $phpcsFile->eolChar . str_repeat(' ', $indent);
        $targetIndent = LayoutHelper::startsLine($phpcsFile, $targetPtr)
            ? $tokens[$targetPtr]['column'] - 1
            : LayoutHelper::lineIndent($phpcsFile, $targetPtr);
        $addsParentheses = !$isListItem && $ownCloser === null;

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::setBetween($phpcsFile, $previous, $firstPtr, ($addsParentheses ? ' (' : '') . $break);
        $closerPtr = $tokens[$firstPtr]['attribute_closer'];
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);
        while ($next !== false && $next !== $targetPtr && isset($tokens[$next]['attribute_closer'])) {
            FixerHelper::setBetween($phpcsFile, $closerPtr, $next, $break);
            $closerPtr = $tokens[$next]['attribute_closer'];
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closerPtr + 1, null, true);
        }

        FixerHelper::setBetween($phpcsFile, $closerPtr, $targetPtr, $break);
        self::shiftLines($phpcsFile, $targetPtr, $endPtr, $indent - $targetIndent);

        $closing = $phpcsFile->eolChar . str_repeat(' ', $base);
        if ($addsParentheses) {
            $phpcsFile->fixer->addContent($endPtr, "{$closing})");
        } elseif ($ownCloser !== null) {
            FixerHelper::setBetween($phpcsFile, $endPtr, $ownCloser, $closing);
        }

        $phpcsFile->fixer->endChangeset();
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
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tokens[$next]['attribute_closer'] + 1, null, true);
            if ($next === false) {
                return null;
            }
        }

        // `readonly` is the only modifier an anonymous class can have.
        $class = $next;
        if ($tokens[$class]['code'] === T_READONLY) {
            $class = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $class + 1, null, true);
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
                $attributes[] = trim($phpcsFile->getTokensAsString($start, $end - $start + 1));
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
        for ($i = $stackPtr + 1; $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
