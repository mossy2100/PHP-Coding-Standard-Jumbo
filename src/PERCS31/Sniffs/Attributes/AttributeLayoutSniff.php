<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Attributes;

use PERCS31\Helpers\AttributeHelper;
use PERCS31\Helpers\FixerHelper;
use PERCS31\Helpers\LayoutHelper;
use PERCS31\Helpers\PropertyHookHelper;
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
 * PER Coding Style 3.1, section 12.2, puts an attribute on its own line before a class, function, method, constant or
 * property, and before a parameter in a multi-line parameter list. In a single-line parameter list, the attribute must
 * be inline with its parameter.
 *
 * "Its own line" works both ways. An attribute that shares a line with its target is reported as SameLine, and one
 * that follows other code on its line, as in `public int $a = 1; #[A]`, as NotOnOwnLine. Both cover the same targets:
 * the ones section 12.2 lists, an enum case, and a hook with a body in braces.
 *
 * A closure or arrow function isn't a structure in that list, but as a call's argument, its attribute follows the
 * parameter rule: inline after a single space when the argument list is on one line, and on its own line before the
 * closure, indented the same, when the list is split. A closure split over lines doesn't split the list, as section
 * 4.7 says, so `usort($items, #[Pure] static function ($a, $b) {` keeps its attribute inline. A named argument's
 * closure keeps its attribute inline too, as `callback: #[Pure] function () {`, as section 4.7 requires a single space
 * between the colon and the value, and PHP doesn't allow the attribute before the name. Elsewhere, such as in an
 * assignment or an array, PER says nothing about where the attribute goes, so it may be on the closure's line or the
 * line before. Only two things are checked there: an attribute on the closure's line is followed by a single space, and
 * two or more blocks go on lines of their own, before the closure.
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
 * Section 12.2 only puts two attribute blocks on separate lines "in a multi-line context". So in a single-line
 * parameter or argument list, two or more blocks stay inline, each followed by a single space.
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
                self::processAnonClass($phpcsFile, $newPtr, $anonClassPtr);
            }

            return;
        }

        self::checkStartsLine($phpcsFile, $stackPtr);

        // Another attribute follows, so the last one in the group is checked against the target. In a single-line
        // list, the blocks stay inline, each followed by a single space.
        if ($tokens[$targetPtr]['code'] === T_ATTRIBUTE) {
            if (AttributeHelper::findSingleLineListOpener($phpcsFile, $stackPtr) !== null) {
                $error = 'Expected 1 space between attribute blocks in a single-line list';
                self::checkInlineSpacing($phpcsFile, $closerPtr, $targetPtr, $error, self::CODE_BLOCK_SPACING);
            }

            return;
        }

        $isGroup = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr) !== $stackPtr;

        if (self::isClosure($phpcsFile, $targetPtr)) {
            self::processClosure($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
            return;
        }

        if ($tokens[$targetPtr]['line'] !== $tokens[$closerPtr]['line']) {
            return;
        }

        // A hook with no body in braces can share a line with one attribute block, but not with two or more.
        $isInlineTarget = self::isHookWithoutBlock($phpcsFile, $targetPtr);
        if ($isInlineTarget && !$isGroup) {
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
     * An attribute that may share a line isn't checked: one on a parameter, a closure or arrow function, or a hook
     * with no body in braces.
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
     * Report a target that shares a line with two or more attribute blocks, and fix it onto the next line. It's
     * indented as the line is, or one level more if code comes before the attributes, as in `$f = #[A]`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the last attribute block's opener.
     * @param int $closerPtr The position of the last attribute block's closer.
     * @param int $targetPtr The position of the target's first token.
     */
    private static function reportTargetOnSameLine(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $error = 'With two or more attribute blocks, the target must be on the line after them.';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($closerPtr + 1), $targetPtr) === false;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, self::CODE_SAME_LINE)) {
            $tokens = $phpcsFile->getTokens();
            $firstOnLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
            assert(is_int($firstOnLine));
            $extra = $tokens[$firstOnLine]['code'] === T_ATTRIBUTE ? 0 : LayoutHelper::INDENT;
            $indent = str_repeat(' ', ($tokens[$firstOnLine]['column'] - 1 + $extra));
            FixerHelper::replaceBetween($phpcsFile, $closerPtr, $targetPtr, "{$phpcsFile->eolChar}{$indent}");
        }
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
     * Another attribute block may come between them, but a comment between two blocks is between the first one and
     * its target, so it's reported too. A comment at the end of an attribute's line is allowed, as the next block or
     * the target still follows on the next line.
     *
     * A docblock there is reported by SlevomatCodingStandard.Attributes.RequireAttributeAfterDocComment, and a blank
     * line before a parameter by PERCS31.Functions.MultiLineFunctionDeclaration, so both are left alone. A comment
     * before a parameter is reported, as for the other targets.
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
    private static function processAnonClass(File $phpcsFile, int $newPtr, int $anonClassPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $newPtr) + LayoutHelper::INDENT);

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
    private static function processClosure(File $phpcsFile, int $stackPtr, int $closerPtr, int $targetPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $firstPtr = AttributeHelper::findFirstAttribute($phpcsFile, $stackPtr);
        $arguments = self::findCallArguments($phpcsFile, $firstPtr);
        if ($arguments === null && $firstPtr !== $stackPtr) {
            if ($tokens[$targetPtr]['line'] === $tokens[$closerPtr]['line']) {
                self::reportTargetOnSameLine($phpcsFile, $stackPtr, $closerPtr, $targetPtr);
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
