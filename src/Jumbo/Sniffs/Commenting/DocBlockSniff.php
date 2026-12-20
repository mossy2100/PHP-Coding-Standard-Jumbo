<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use Jumbo\Helpers\CodeBlockHelper;
use Jumbo\Helpers\DocBlockHelper;
use Jumbo\Helpers\DocBlockReflowHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks the layout and text of a docblock, apart from its tags.
 *
 * PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. A declaration is a class, interface, trait,
 * enum, function, method, property, constant or enum case.
 *
 * - A declaration's docblock, and the file docblock, are over several lines. A docblock holding only one tag, before
 *   a statement that isn't a declaration, is on one line if it fits.
 * - A docblock starts with `/**` and ends with `*\/`, with no more stars. PHP takes a comment that starts with `/***`
 *   for a block comment, so it's left alone, as a heading in a box of stars, except straight before a declaration with
 *   no docblock, where it's fixed.
 * - In a docblock over several lines, `/**` and `*\/` are on lines of their own, with no blank line straight after
 *   `/**`. The stars and the `*\/` line up under the first `*` of the `/**`. A docblock on one line has no `*` besides
 *   its markers.
 * - Exactly one space comes after the `*` on a tag's line, and on the first line of the summary and of the
 *   description, and at least one on any other line with text. Lines in a `{ ... }` block may be indented further.
 * - A docblock with no tag inside a function's body is a block comment. One in an anonymous class's body isn't.
 * - A block or `//` comment straight before a declaration is a docblock, unless it's commented-out code or for a
 *   tool, or the declaration has a docblock. One with `*\/` in it isn't fixed.
 * - A declaration has one docblock. A second is merged into the first. The file docblock is exempt.
 * - Exactly one blank line comes between the summary or description and the tags, except before an `@see` or `@link`
 *   straight after the description, which Jumbo.Commenting.PhpDocTags makes inline. No more than one comes between two
 *   tags. A line that starts with `@` in a fenced code block isn't a tag.
 * - A declaration's docblock, and the file docblock, have a summary, unless they inherit one with `@inheritDoc`. It
 *   doesn't start with a lower-case letter, ends with a full stop, and is followed by a blank line or the end of the
 *   docblock, with no inline tag. A summary isn't fixed, as one that breaks this was often never written.
 * - A property's or constant's docblock starts with its summary, not an `@var` tag.
 * - A code example is a fenced block, tagged with its language.
 * - A docblock on one line that doesn't fit within maxLineLength is put over several lines. Then a tag's description
 *   that doesn't fit is wrapped onto the next lines, not indented further, for the tags whose layout is known. A
 *   warning, as line lengths are soft.
 * - Text broken before its line is full is refilled: where a line ends in a lower-case letter or `,`, and the next is
 *   `*`, one space and a letter, in either case, as many words move up as fit. See DocBlockReflowHelper.
 *
 * Each pass fixes one problem in a docblock, as the fixes rewrite its lines. The rest are fixed in the passes after.
 */
class DocBlockSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MULTI_LINE = 'MultiLine';
    public const string CODE_ONE_LINE = 'OneLine';
    public const string CODE_CONTENT_BEFORE_CLOSE = 'ContentBeforeClose';
    public const string CODE_CONTENT_AFTER_CLOSE = 'ContentAfterClose';
    public const string CODE_BLANK_LINE_AT_START = 'BlankLineAtStart';
    public const string CODE_ONE_LINE_STARS = 'OneLineStars';
    public const string CODE_STAR_SPACING = 'StarSpacing';
    public const string CODE_STAR_ALIGNMENT = 'StarAlignment';
    public const string CODE_INVALID_OPENING = 'InvalidOpening';
    public const string CODE_INVALID_CLOSING = 'InvalidClosing';
    public const string CODE_CONTENT_AFTER_OPEN = 'ContentAfterOpen';
    public const string CODE_TEXT_ONLY_IN_BODY = 'TextOnlyInBody';
    public const string CODE_COMMENT_BEFORE_DECLARATION = 'CommentBeforeDeclaration';
    public const string CODE_MULTIPLE = 'Multiple';
    public const string CODE_SPACING_BEFORE_TAGS = 'SpacingBeforeTags';
    public const string CODE_SPACING_BETWEEN_TAGS = 'SpacingBetweenTags';
    public const string CODE_MISSING_SUMMARY = 'MissingSummary';
    public const string CODE_SUMMARY_FORMAT = 'SummaryFormat';
    public const string CODE_VAR_BEFORE_SUMMARY = 'VarBeforeSummary';
    public const string CODE_CODE_BLOCK = 'CodeBlock';
    public const string CODE_UNTAGGED_FENCE = 'UntaggedFence';
    public const string CODE_TOO_LONG_FOR_ONE_LINE = 'TooLongForOneLine';
    public const string CODE_TAG_LINE_TOO_LONG = 'TagLineTooLong';
    public const string CODE_REFILL = 'Refill';

    /**
     * The kinds of declaration, from DocBlockHelper::findKindAfter().
     */
    private const array DECLARATIONS = ['function', 'structure', 'constant', 'property', 'case'];

    /**
     * The line length a docblock's lines must fit in.
     */
    public int $maxLineLength = 120;

    /**
     * Whether a problem in the docblock being checked has been fixed in this pass.
     */
    private bool $hasFixed = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG, T_COMMENT];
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
        $this->hasFixed = false;
        if ($tokens[$stackPtr]['code'] === T_COMMENT) {
            $this->checkCommentBeforeDeclaration($phpcsFile, $stackPtr);

            return;
        }

        $closer = $tokens[$stackPtr]['comment_closer'] ?? null;
        if (!is_int($closer)) {
            return;
        }

        $kind = DocBlockHelper::findTargetKind($phpcsFile, $stackPtr);
        $isDeclaration
            = in_array($kind, self::DECLARATIONS, true) || DocBlockHelper::isFileDocBlock($phpcsFile, $stackPtr);
        $isInParentheses = ($tokens[$stackPtr]['nested_parenthesis'] ?? []) !== [];
        if (DocBlockHelper::isHeading($phpcsFile, $stackPtr)) {
            return;
        }

        $this->checkMarkers($phpcsFile, $stackPtr, $closer);
        if ($tokens[$stackPtr]['line'] === $tokens[$closer]['line']) {
            $this->checkOneLine($phpcsFile, $stackPtr, $closer, $isDeclaration && !$isInParentheses);
        } else {
            $this->checkLayout($phpcsFile, $stackPtr, $closer, !$isDeclaration && !$isInParentheses);
        }

        if (!$isDeclaration) {
            $this->checkTextOnlyInBody($phpcsFile, $stackPtr, $closer);
        } elseif (!$isInParentheses) {
            $this->checkMultiple($phpcsFile, $stackPtr, $closer);
            $this->checkSummary($phpcsFile, $stackPtr, $closer, $kind);
        }

        if ($tokens[$stackPtr]['line'] !== $tokens[$closer]['line']) {
            $this->checkSpacingBeforeTags($phpcsFile, $stackPtr, $closer);
            $this->checkCode($phpcsFile, $stackPtr, $closer);
            $this->checkReflow($phpcsFile, $stackPtr, $closer);
        }
    }

    #region One-line docblocks

    /**
     * Check a docblock on one line: no `*` besides its markers, and a declaration's or the file's, or one too long for
     * its line, split over lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param bool $isDeclaration Whether it documents a declaration or the file.
     */
    private function checkOneLine(File $phpcsFile, int $opener, int $closer, bool $isDeclaration): void
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(T_DOC_COMMENT_WHITESPACE, $opener + 1, $closer, true);
        $isStarInText = $first !== false && $tokens[$first]['code'] === T_DOC_COMMENT_STRING
            && preg_match('/^\*(?:\s|$)/', $tokens[$first]['content']) === 1;
        $error = 'A docblock on one line has no * besides those in /** and */';
        if ($isStarInText && $this->report($phpcsFile, $first, $error, self::CODE_ONE_LINE_STARS)) {
            $phpcsFile->fixer->replaceToken($first, ltrim(substr($tokens[$first]['content'], 1)));
        }

        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] !== T_DOC_COMMENT_STAR) {
                continue;
            }

            if ($this->report($phpcsFile, $i, $error, self::CODE_ONE_LINE_STARS)) {
                $phpcsFile->fixer->beginChangeset();
                $phpcsFile->fixer->replaceToken($i, '');
                if ($tokens[$i + 1]['code'] === T_DOC_COMMENT_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken($i + 1, '');
                }

                $phpcsFile->fixer->endChangeset();
            }
        }

        if ($isDeclaration) {
            $error = 'A declaration\'s docblock, and the file docblock, must be over several lines';
            $isFix = $this->report($phpcsFile, $opener, $error, self::CODE_MULTI_LINE);
        } else {
            // A docblock with no tag in a function's body is left to TextOnlyInBody, which makes it a block comment.
            $isTooLong = $tokens[$closer]['column'] + 1 > $this->maxLineLength;
            if (!$isTooLong || self::isTextOnlyInBody($phpcsFile, $opener, $closer)) {
                return;
            }

            $warning
                = 'A one-line docblock that doesn\'t fit within %s characters should be written over several lines';
            $data = [$this->maxLineLength];
            $isFix = $this->report($phpcsFile, $opener, $warning, self::CODE_TOO_LONG_FOR_ONE_LINE, $data, true);
        }

        if ($isFix) {
            $text = trim(substr($phpcsFile->getTokensAsString($opener, $closer - $opener + 1), 3, -2));
            $indent = str_repeat(' ', $tokens[$opener]['column'] - 1);
            self::replaceDocBlock($phpcsFile, $opener, $closer, "/**\n{$indent} * {$text}\n{$indent} */");
        }
    }

    #endregion

    #region Layout of a docblock over several lines

    /**
     * Report a docblock that starts with more than two stars, or ends with more than one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkMarkers(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $markers = [
            [$opener, '/**', 'A docblock must start with /**, not %s', self::CODE_INVALID_OPENING],
            [$closer, '*/', 'A docblock must end with */, not %s', self::CODE_INVALID_CLOSING],
        ];
        foreach ($markers as [$pointer, $marker, $error, $code]) {
            $content = $tokens[$pointer]['content'];
            if ($content !== $marker && $phpcsFile->addFixableError($error, $pointer, $code, [$content])) {
                $phpcsFile->fixer->replaceToken($pointer, $marker);
                $this->hasFixed = true;
            }
        }
    }

    /**
     * Check the layout of a docblock over several lines: its markers, the blank line after `/**`, its stars and the
     * space after each, and a docblock with one tag before a statement, which goes on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param bool $isStatement Whether it's before a statement that isn't a declaration.
     */
    private function checkLayout(File $phpcsFile, int $opener, int $closer, bool $isStatement): void
    {
        $tokens = $phpcsFile->getTokens();
        $this->checkContentAfterOpen($phpcsFile, $opener, $closer);
        $last = $phpcsFile->findPrevious([T_DOC_COMMENT_WHITESPACE, T_DOC_COMMENT_STAR], $closer - 1, $opener, true);
        if ($last !== false && $last !== $opener && $tokens[$last]['line'] === $tokens[$closer]['line']) {
            $error = 'The */ of a docblock over several lines must be on a line of its own';
            if ($this->report($phpcsFile, $closer, $error, self::CODE_CONTENT_BEFORE_CLOSE)) {
                $indent = str_repeat(' ', $tokens[$opener]['column']);
                $phpcsFile->fixer->beginChangeset();
                if ($tokens[$closer - 1]['code'] === T_DOC_COMMENT_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken($closer - 1, '');
                }

                $phpcsFile->fixer->replaceToken($last, rtrim($tokens[$last]['content']));

                $phpcsFile->fixer->addContentBefore($closer, "\n{$indent}");
                $phpcsFile->fixer->endChangeset();
            }
        }

        $after = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, null, true);
        if (
            $after !== false && $tokens[$after]['line'] === $tokens[$closer]['line']
            && $tokens[$after]['code'] !== T_COMMENT
        ) {
            $error = 'No code may come after the */ of a docblock over several lines';
            $phpcsFile->addError($error, $after, self::CODE_CONTENT_AFTER_CLOSE);
        }

        $first = $phpcsFile->findNext([T_DOC_COMMENT_WHITESPACE, T_DOC_COMMENT_STAR], $opener + 1, $closer, true);
        if ($first !== false && $tokens[$first]['line'] > $tokens[$opener]['line'] + 1) {
            $error = 'No blank line may come straight after the /** of a docblock';
            if ($this->report($phpcsFile, $first, $error, self::CODE_BLANK_LINE_AT_START)) {
                $phpcsFile->fixer->beginChangeset();
                for ($i = $opener + 1; $tokens[$i]['line'] < $tokens[$first]['line']; $i++) {
                    if ($tokens[$i]['line'] > $tokens[$opener]['line']) {
                        $phpcsFile->fixer->replaceToken($i, '');
                    }
                }

                $phpcsFile->fixer->endChangeset();
            }
        }

        if ($isStatement) {
            $this->checkOneTagOnOneLine($phpcsFile, $opener, $closer);
        }

        $this->checkStarAlignment($phpcsFile, $opener, $closer);
        $this->checkStarSpacing($phpcsFile, $opener, $closer);
    }

    /**
     * Report text on the same line as the `/**`, or on the line after it with no star, and put it after a star on a
     * line of its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkContentAfterOpen(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(T_DOC_COMMENT_WHITESPACE, $opener + 1, $closer, true);
        if ($first === false || $tokens[$first]['code'] === T_DOC_COMMENT_STAR) {
            return;
        }

        $error = 'The text of a docblock over several lines must start on the line after the /**, with a * before it';
        if (!$this->report($phpcsFile, $first, $error, self::CODE_CONTENT_AFTER_OPEN)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $opener + 1; $i < $first; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $indent = str_repeat(' ', $tokens[$opener]['column']);
        $phpcsFile->fixer->addContentBefore($first, "\n{$indent}* ");
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report each star that starts a line, and a `*\/` on a line of its own, that doesn't line up under the first `*`
     * of the `/**`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkStarAlignment(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $column = $tokens[$opener]['column'];
        $mayFix = !$this->hasFixed;
        for ($i = $opener + 1; $i <= $closer; $i++) {
            $isMarker = $tokens[$i]['code'] === T_DOC_COMMENT_STAR || $i === $closer;
            if (!$isMarker || $tokens[$i]['column'] === $column + 1) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(T_DOC_COMMENT_WHITESPACE, $i - 1, $opener, true);
            if ($previous !== false && $tokens[$previous]['line'] === $tokens[$i]['line']) {
                continue;
            }

            $error = 'The stars of a docblock must line up under the first * of its /**; expected an indent of %s, '
                . 'found %s';
            $data = [$column, $tokens[$i]['column'] - 1];
            if (!$phpcsFile->addFixableError($error, $i, self::CODE_STAR_ALIGNMENT, $data) || !$mayFix) {
                continue;
            }

            $this->hasFixed = true;
            $indent = str_repeat(' ', $column);
            if ($tokens[$i]['column'] === 1) {
                $phpcsFile->fixer->addContentBefore($i, $indent);
            } else {
                $phpcsFile->fixer->replaceToken($i - 1, $indent);
            }
        }
    }

    /**
     * Report a docblock over several lines that holds only one tag, before a statement, and join it onto one line if it
     * fits.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkOneTagOnOneLine(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $content = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            // A phpcs annotation has a token of its own, so every token but the white space and stars counts.
            if (!in_array($tokens[$i]['code'], [T_DOC_COMMENT_WHITESPACE, T_DOC_COMMENT_STAR], true)) {
                $content[] = $i;
            }
        }

        $tag = $content[0] ?? null;
        $isOneTag = $tag !== null && $tokens[$tag]['code'] === T_DOC_COMMENT_TAG && count($content) <= 2
            && (count($content) === 1 || $tokens[$content[1]]['line'] === $tokens[$tag]['line']);
        if (!$isOneTag) {
            return;
        }

        $text
            = trim($tokens[$tag]['content'] . (isset($content[1]) ? ' ' . trim($tokens[$content[1]]['content']) : ''));
        $line = "/** {$text} */";
        if ($tokens[$opener]['column'] - 1 + strlen($line) > $this->maxLineLength) {
            return;
        }

        $error = 'A docblock holding only one tag, before a statement, must be on one line';
        if ($this->report($phpcsFile, $opener, $error, self::CODE_ONE_LINE)) {
            self::replaceDocBlock($phpcsFile, $opener, $closer, $line);
        }
    }

    /**
     * Report a line without exactly one space after its `*`: a tag's line, and the first line of the summary and of the
     * description. Lines in a `{ ... }` block or a fenced code block may have more, as may any other line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkStarSpacing(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $braceLines = DocBlockHelper::findBraceLines($phpcsFile, $opener);
        $paragraph = 0;
        $isNewParagraph = true;
        $isInTags = false;
        $isInFence = false;
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] !== T_DOC_COMMENT_STAR) {
                continue;
            }

            $gap = $tokens[$i + 1]['code'] === T_DOC_COMMENT_WHITESPACE ? $i + 1 : null;
            $content = $gap === null ? $i + 1 : $gap + 1;
            $isContent = in_array($tokens[$content]['code'], [T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], true)
                && $tokens[$content]['line'] === $tokens[$i]['line'];
            if (!$isContent) {
                $isNewParagraph = true;
                continue;
            }

            $isTag = $tokens[$content]['code'] === T_DOC_COMMENT_TAG;
            $isInTags = $isInTags || $isTag;
            $wasInFence = $isInFence;
            if (str_starts_with($tokens[$content]['content'], '```')) {
                $isInFence = !$isInFence;
            }

            $isChecked = !isset($braceLines[$tokens[$i]['line']]) && !$wasInFence
                && ($isTag || (!$isInTags && $isNewParagraph && $paragraph < 2));
            if ($isNewParagraph && !$isInTags) {
                $paragraph++;
            }

            $isNewParagraph = false;
            if ($gap === null) {
                // Another star is part of a divider, or of text in bold.
                $error = 'At least one space must come between the * of a docblock\'s line and its text';
                if (
                    !str_starts_with($tokens[$content]['content'], '*')
                    && $this->report($phpcsFile, $i, $error, self::CODE_STAR_SPACING)
                ) {
                    $phpcsFile->fixer->addContent($i, ' ');
                }

                continue;
            }

            if (!$isChecked || $tokens[$gap]['content'] === ' ') {
                continue;
            }

            $error = 'Exactly one space must come after the * on a tag\'s line, and on the first line of the summary '
                . 'and of the description';
            if ($this->report($phpcsFile, $i, $error, self::CODE_STAR_SPACING)) {
                $phpcsFile->fixer->replaceToken($gap, ' ');
            }
        }
    }

    #endregion

    #region Comments and docblocks in the wrong place

    /**
     * Report a docblock with no tag inside a function's body, which documents nothing, and make it a block comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkTextOnlyInBody(File $phpcsFile, int $opener, int $closer): void
    {
        if (!self::isTextOnlyInBody($phpcsFile, $opener, $closer)) {
            return;
        }

        $error = 'A docblock with no tag inside a function\'s body documents nothing, so it must be a block comment';
        if ($this->report($phpcsFile, $opener, $error, self::CODE_TEXT_ONLY_IN_BODY)) {
            $phpcsFile->fixer->replaceToken($opener, '/*');
        }
    }

    /**
     * Check whether a docblock has no tag and is inside a function's body, where it documents nothing.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @return bool True if it is.
     */
    private static function isTextOnlyInBody(File $phpcsFile, int $opener, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (DocBlockHelper::findTags($phpcsFile, $opener) !== []) {
            return false;
        }

        $isInBody = false;
        foreach (array_reverse($tokens[$opener]['conditions'], true) as $code) {
            if ($code === T_ANON_CLASS || $code === T_CLASS || $code === T_TRAIT || $code === T_ENUM) {
                break;
            }

            if (in_array($code, [T_FUNCTION, T_CLOSURE, T_FN], true)) {
                $isInBody = true;
                break;
            }
        }

        foreach (PropertyHookHelper::findHookScopes($phpcsFile) as $hookOpener => $hookCloser) {
            $isInBody = $isInBody || ($opener > $hookOpener && $closer < $hookCloser);
        }

        return $isInBody;
    }

    /**
     * Report a block or `//` comment straight before a declaration, which tools ignore, and make it a docblock.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of the comment.
     */
    private function checkCommentBeforeDeclaration(File $phpcsFile, int $comment): void
    {
        $tokens = $phpcsFile->getTokens();
        $content = $tokens[$comment]['content'];
        $isLine = str_starts_with($content, '//');
        $isBlock = str_starts_with($content, '/*');
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $comment - 1, null, true);
        $isOwnLine = $before === false || $tokens[$before]['line'] < $tokens[$comment]['line'];
        $isFirst = !$isLine || $before === false
            || !self::isLineCommentAt($phpcsFile, $before, $tokens[$comment]['line'] - 1);
        if ((!$isLine && !$isBlock) || !$isOwnLine || !$isFirst) {
            return;
        }

        // Jumbo.Attributes.AttributeLayout reports a comment between an attribute and its target.
        if ($before !== false && $tokens[$before]['code'] === T_ATTRIBUTE_END) {
            return;
        }

        // The comment's tokens: the lines of a block comment, or a run of // lines.
        $parts = [$comment];
        $end = $isBlock ? self::findBlockCommentEnd($phpcsFile, $comment) : $comment;
        for ($i = $comment + 1; $isBlock && $i <= $end; $i++) {
            if ($tokens[$i]['code'] === T_COMMENT) {
                $parts[] = $i;
            }
        }

        $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        while ($isLine && $next !== false && self::isLineCommentAt($phpcsFile, $next, $tokens[$end]['line'] + 1)) {
            $parts[] = $next;
            $end = $next;
            $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        }

        $isStraightBefore = $next !== false && $tokens[$next]['line'] === $tokens[$end]['line'] + 1
            && in_array(DocBlockHelper::findKindAfter($phpcsFile, $end), self::DECLARATIONS, true);

        // A // comment between a declaration and its docblock stays as it is.
        $hasDocBlock = $isLine && $before !== false && $tokens[$before]['code'] === T_DOC_COMMENT_CLOSE_TAG;
        $text = implode("\n", array_map(static fn(int $part): string => $tokens[$part]['content'], $parts));
        if (!$isStraightBefore || $hasDocBlock || self::isCodeOrAnnotation($text)) {
            return;
        }

        $error = 'A comment straight before a declaration must be a docblock, as tools ignore other comments';
        if ($isLine && str_contains($text, '*/')) {
            // It would end the docblock.
            $phpcsFile->addError($error, $comment, self::CODE_COMMENT_BEFORE_DECLARATION);

            return;
        }

        if (!$this->report($phpcsFile, $comment, $error, self::CODE_COMMENT_BEFORE_DECLARATION)) {
            return;
        }

        $lines = $isBlock
            ? self::readBlockComment($phpcsFile->getTokensAsString($comment, $end - $comment + 1))
            : array_map(
                static fn(int $part): string => rtrim(preg_replace('~^//[ \t]?~', '', $tokens[$part]['content']) ?? ''),
                $parts,
            );
        if ($lines === null) {
            $phpcsFile->fixer->replaceToken($comment, '/**' . substr($content, 2));

            return;
        }

        $indent = str_repeat(' ', $tokens[$comment]['column'] - 1);
        $lineEnd = $isLine ? "\n" : '';
        self::replaceDocBlock($phpcsFile, $comment, $end, self::buildDocBlock($indent, $lines) . $lineEnd);
    }

    /**
     * Read the lines of a block comment over several lines that doesn't start each with a `*`, without the indent they
     * share.
     *
     * @param string $comment The comment, with its markers.
     * @return list<string>|null The lines, or null if it's on one line, or each line starts with a `*`.
     */
    private static function readBlockComment(string $comment): ?array
    {
        $lines = explode("\n", str_replace("\r\n", "\n", rtrim($comment)));
        $first = trim(substr($lines[0], 2));
        $rest = array_slice($lines, 1);
        if ($rest === []) {
            return null;
        }

        $lastIndex = count($rest) - 1;
        $rest[$lastIndex] = substr($rest[$lastIndex], 0, -2);
        $rest = array_map(rtrim(...), $rest);
        $filled = array_filter($rest, static fn(string $line): bool => $line !== '');
        if (array_all($filled, static fn(string $line): bool => str_starts_with(ltrim($line), '*'))) {
            return null;
        }

        $indents = array_map(static fn(string $line): int => strlen($line) - strlen(ltrim($line)), $filled);
        $indent = min($indents === [] ? [0] : $indents);
        $content = [$first, ...array_map(static fn(string $line): string => substr($line, $indent), $rest)];
        while (end($content) === '') {
            array_pop($content);
        }

        while (($content[0] ?? null) === '') {
            array_shift($content);
        }

        return $content;
    }

    /**
     * Check whether a token is a `//` comment on a line, on its own.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the token.
     * @param int $line The line it should be on.
     * @return bool True if it is.
     */
    private static function isLineCommentAt(File $phpcsFile, int $pointer, int $line): bool
    {
        $token = $phpcsFile->getTokens()[$pointer];

        return $token['code'] === T_COMMENT && str_starts_with($token['content'], '//') && $token['line'] === $line;
    }

    /**
     * Find the last token of a block comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comment The position of its first token.
     * @return int The position of its last.
     */
    private static function findBlockCommentEnd(File $phpcsFile, int $comment): int
    {
        $tokens = $phpcsFile->getTokens();
        $end = $comment;
        while (!str_contains($tokens[$end]['content'], '*/') && isset($tokens[$end + 1])) {
            $end = $phpcsFile->findNext(T_COMMENT, $end + 1) ?: $end;
            if ($tokens[$end]['code'] !== T_COMMENT) {
                break;
            }
        }

        return $end;
    }

    /**
     * Check whether a comment is commented-out code, or for a tool, which stay as they are.
     *
     * A comment for a tool is an annotation, which starts with `@` or `phpcs:`, or one that PhpStorm reads:
     * `language=SQL`, `noinspection`, a region, or an `<editor-fold>` tag.
     *
     * @param string $text The comment, with its markers.
     * @return bool True if it is.
     */
    private static function isCodeOrAnnotation(string $text): bool
    {
        $body = preg_replace(['~^\s*(?://|/\*+)[ \t]*~m', '~\*/\s*$~'], '', $text) ?? $text;
        $pattern = '~^\s*(?:@|phpcs:|#\[|language=|noinspection\b|(?:end)?region\b|</?editor-fold\b)~';
        if (preg_match($pattern, $body) === 1) {
            return true;
        }

        foreach (explode("\n", $body) as $line) {
            if (preg_match('/[;{}]\s*$/', rtrim($line)) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Report a second docblock before a declaration, and merge it into the first: its text after the first's, and its
     * tags after the first's tags.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the second docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkMultiple(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious([T_WHITESPACE, T_COMMENT], $opener - 1, null, true);
        if ($previous === false || $tokens[$previous]['code'] !== T_DOC_COMMENT_CLOSE_TAG) {
            return;
        }

        $first = $tokens[$previous]['comment_opener'];
        if (DocBlockHelper::isFileDocBlock($phpcsFile, $first) || DocBlockHelper::isHeading($phpcsFile, $first)) {
            return;
        }

        $error = 'A declaration has one docblock, so the second must be merged into the first';
        if ($phpcsFile->findNext(T_COMMENT, $previous + 1, $opener) !== false) {
            $phpcsFile->addError($error, $opener, self::CODE_MULTIPLE);

            return;
        }

        if (!$this->report($phpcsFile, $opener, $error, self::CODE_MULTIPLE)) {
            return;
        }

        [$text, $tags] = self::splitContent(self::readContent($phpcsFile, $first, $previous));
        [$secondText, $secondTags] = self::splitContent(self::readContent($phpcsFile, $opener, $closer));
        $content = $text;
        if ($secondText !== []) {
            $content = [...$content, ...($content === [] ? [] : ['']), ...$secondText];
        }

        $allTags = [...$tags, ...$secondTags];
        if ($allTags !== []) {
            $content = [...$content, ...($content === [] ? [] : ['']), ...$allTags];
        }

        $indent = str_repeat(' ', $tokens[$first]['column'] - 1);
        self::replaceDocBlock($phpcsFile, $first, $closer, self::buildDocBlock($indent, $content));
    }

    #endregion

    #region The summary and description

    /**
     * Check a declaration's or the file's docblock for a summary, and its form, and a property's or constant's docblock
     * that starts with an `@var` tag.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param string $kind The kind of declaration it documents.
     */
    private function checkSummary(File $phpcsFile, int $opener, int $closer, string $kind): void
    {
        $tokens = $phpcsFile->getTokens();
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            if (strtolower($tokens[$tag]['content']) === '@inheritdoc') {
                return;
            }
        }

        $content = self::readContent($phpcsFile, $opener, $closer);
        [$text] = self::splitContent($content);
        $first = $content[0] ?? '';
        $isVarFirst = preg_match('/^@var\b/', $first) === 1;
        if ($isVarFirst && in_array($kind, ['property', 'constant'], true)) {
            $this->checkVarBeforeSummary($phpcsFile, $opener, $closer, $content);

            return;
        }

        if ($text === [] || preg_match('/^\{@inheritDoc\}$/i', trim($text[0])) === 1) {
            $error = 'A declaration\'s docblock, and the file docblock, must start with a summary';
            $phpcsFile->addError($error, $opener, self::CODE_MISSING_SUMMARY);

            return;
        }

        $summaryEnd = array_search('', $text, true);
        $summary = array_slice($text, 0, $summaryEnd === false ? count($text) : $summaryEnd);
        $fullStop = null;
        foreach ($summary as $index => $line) {
            if (preg_match('/[.。।۔]\s*$/u', $line) === 1) {
                $fullStop = $index;
                break;
            }
        }

        $problems = [];
        // Not every script has capital letters, and a summary may start with a number or code.
        if (preg_match('/^\p{Ll}/u', ltrim($summary[0])) === 1) {
            $problems[] = 'start with a capital letter';
        }

        if ($fullStop === null) {
            $problems[] = 'end with a full stop';
        } elseif ($fullStop < count($summary) - 1) {
            $problems[] = 'be followed by a blank line or the end of the docblock';
        }

        // An inline tag in backticks is code.
        if (str_contains(preg_replace('/`[^`]*`/', '', implode(' ', $summary)) ?? '', '{@')) {
            $problems[] = 'hold no inline tag';
        }

        if ($problems === []) {
            return;
        }

        // The first line ending with a full stop is where phpDocumentor ends the summary, so a blank line is added
        // after it. Anything else needs a person, as a summary that breaks this was often never written.
        $isFixable = count($problems) === 1 && $fullStop !== null && $fullStop < count($summary) - 1;
        $last = array_pop($problems);
        $list
            = $problems === [] ? $last : implode(', ', $problems) . (count($problems) > 1 ? ',' : '') . " and {$last}";
        if (!$isFixable) {
            $phpcsFile->addError('A summary must %s', $opener, self::CODE_SUMMARY_FORMAT, [$list]);

            return;
        }

        if ($this->report($phpcsFile, $opener, 'A summary must %s', self::CODE_SUMMARY_FORMAT, [$list])) {
            $offset = 0;
            while (trim($content[$offset] ?? 'x') === '') {
                $offset++;
            }

            array_splice($content, $offset + (int) $fullStop + 1, 0, ['']);
            $indent = str_repeat(' ', $tokens[$opener]['column'] - 1);
            self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $content));
        }
    }

    /**
     * Report a property's or constant's docblock that starts with an `@var` tag, and move the tag's description up to
     * be the summary, keeping the tag only if its type says more than the native type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param list<string> $content The docblock's lines of content.
     */
    private function checkVarBeforeSummary(File $phpcsFile, int $opener, int $closer, array $content): void
    {
        $error = 'A property\'s or constant\'s docblock must start with a summary, not an @var tag';
        [$type, $description] = DocBlockHelper::splitVarType(trim(substr($content[0], 4)));
        $hasDescription = $type !== '' && $description !== '' && !str_starts_with($description, '$');
        $isOneLine = count($content) === 1 || ($content[1] ?? '') === '' || str_starts_with($content[1] ?? '', '@');
        if (!$hasDescription || !$isOneLine) {
            $phpcsFile->addError($error, $opener, self::CODE_VAR_BEFORE_SUMMARY);

            return;
        }

        if (!$this->report($phpcsFile, $opener, $error, self::CODE_VAR_BEFORE_SUMMARY)) {
            return;
        }

        $nativeType = DocBlockHelper::findVarTarget($phpcsFile, $opener)[0];
        $rest = array_slice($content, 1);
        $tags = self::isSameType($type, $nativeType) ? [] : ["@var {$type}"];
        $newContent = [$description];
        $others = array_values(array_filter(
            $rest,
            static fn(string $line, int $index): bool => !($index === 0 && $line === ''),
            ARRAY_FILTER_USE_BOTH,
        ));
        $tagLines = [...$tags, ...$others];
        if ($tagLines !== []) {
            $newContent = [...$newContent, '', ...$tagLines];
        }

        $indent = str_repeat(' ', $phpcsFile->getTokens()[$opener]['column'] - 1);
        self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $newContent));
    }

    /**
     * Check whether a doc type only repeats a native type, as in `int|null` for `?int`.
     *
     * @param string $docType The doc type.
     * @param string $nativeType The native type, or an empty string if there's none.
     * @return bool True if it does.
     */
    private static function isSameType(string $docType, string $nativeType): bool
    {
        if ($nativeType === '' || preg_match('/[<>{}()\[\]$&:]/', $docType) === 1) {
            return false;
        }

        $normalise = static function (string $type): array {
            $members = [];
            foreach (array_map(trim(...), explode('|', strtolower($type))) as $member) {
                if (str_starts_with($member, '?')) {
                    $members[] = 'null';
                    $member = substr($member, 1);
                }

                $members[] = ltrim($member, '\\');
            }

            sort($members);

            return array_values(array_unique($members));
        };

        return $normalise($docType) === $normalise($nativeType);
    }

    /**
     * Report the wrong number of blank lines between the summary or description and the tags, and fix it. An `@see` or
     * `@link` straight after the description is left to Jumbo.Commenting.PhpDocTags, which makes it inline.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkSpacingBeforeTags(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $tags = DocBlockHelper::findTags($phpcsFile, $opener);
        $this->checkSpacingBetweenTags($phpcsFile, $opener, $closer, $tags);
        $firstTag = $tags[0] ?? null;
        $lastText = $firstTag === null
            ? false
            : $phpcsFile->findPrevious([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $firstTag - 1, $opener);
        if ($firstTag === null || $lastText === false || $tokens[$lastText]['code'] !== T_DOC_COMMENT_STRING) {
            return;
        }

        $blankLines = $tokens[$firstTag]['line'] - $tokens[$lastText]['line'] - 1;
        $isSeeAfterDescription = $blankLines === 0 && in_array($tokens[$firstTag]['content'], ['@see', '@link'], true);
        if ($blankLines === 1 || $isSeeAfterDescription) {
            return;
        }

        $error = 'Exactly one blank line must come between the summary or description and the tags; found %s';
        if (!$this->report($phpcsFile, $firstTag, $error, self::CODE_SPACING_BEFORE_TAGS, [$blankLines])) {
            return;
        }

        $content = self::readContent($phpcsFile, $opener, $closer);
        $tagIndex = $tokens[$firstTag]['line'] - $tokens[$opener]['line'] - 1;
        $textIndex = $tokens[$lastText]['line'] - $tokens[$opener]['line'] - 1;
        array_splice($content, $textIndex + 1, $tagIndex - $textIndex - 1, ['']);
        $indent = str_repeat(' ', $tokens[$opener]['column'] - 1);
        self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $content));
    }

    /**
     * Report more than one blank line between two tags, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param list<int> $tags The positions of the docblock's tags.
     */
    private function checkSpacingBetweenTags(File $phpcsFile, int $opener, int $closer, array $tags): void
    {
        $tokens = $phpcsFile->getTokens();
        $openerLine = $tokens[$opener]['line'];
        foreach (array_slice($tags, 1) as $tag) {
            $before = $phpcsFile->findPrevious([T_DOC_COMMENT_WHITESPACE, T_DOC_COMMENT_STAR], $tag - 1, $opener, true);
            $blankLines = $before === false ? 0 : ($tokens[$tag]['line'] - $tokens[$before]['line'] - 1);
            $error = 'No more than one blank line may come between two tags; found %s';
            if (
                $before === false || $blankLines < 2
                || !$this->report($phpcsFile, $tag, $error, self::CODE_SPACING_BETWEEN_TAGS, [$blankLines])
            ) {
                continue;
            }

            $content = self::readContent($phpcsFile, $opener, $closer);
            array_splice($content, $tokens[$before]['line'] - $openerLine, $blankLines, ['']);
            $indent = str_repeat(' ', $tokens[$opener]['column'] - 1);
            self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $content));
        }
    }

    #endregion

    #region Code in docblocks

    /**
     * Report a code example that isn't a fenced block, and a fence with no language, and fix the first.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkCode(File $phpcsFile, int $opener, int $closer): void
    {
        $content = self::readContent($phpcsFile, $opener, $closer);
        foreach (CodeBlockHelper::findUntaggedFences($content) as $index) {
            $error = 'A fenced code block in a docblock must be tagged with its language, such as php';
            $phpcsFile->addError($error, $opener, self::CODE_UNTAGGED_FENCE);
        }

        $fixed = CodeBlockHelper::fence($content);
        if ($fixed === null) {
            return;
        }

        $error = 'A code example in a docblock must be a fenced block, tagged with its language';
        if ($this->report($phpcsFile, $opener, $error, self::CODE_CODE_BLOCK)) {
            $indent = str_repeat(' ', $phpcsFile->getTokens()[$opener]['column'] - 1);
            self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $fixed));
        }
    }

    #endregion

    #region Reading and writing docblocks

    /**
     * Report a tag's line that doesn't fit, and text broken before its line is full, and wrap and refill them. A
     * docblock with text on its `/**` or `*\/` line is left to the layout checks first.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private function checkReflow(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $first = $phpcsFile->findNext(T_DOC_COMMENT_WHITESPACE, $opener + 1, $closer, true);
        $last = $phpcsFile->findPrevious([T_DOC_COMMENT_WHITESPACE, T_DOC_COMMENT_STAR], $closer - 1, $opener, true);
        if (
            ($first !== false && $tokens[$first]['line'] === $tokens[$opener]['line'])
            || ($last !== false && $last !== $opener && $tokens[$last]['line'] === $tokens[$closer]['line'])
        ) {
            return;
        }

        $width = $this->maxLineLength - ($tokens[$opener]['column'] - 1) - 3;
        $reflow = DocBlockReflowHelper::reflow(self::readContent($phpcsFile, $opener, $closer), $width);
        $lineStarts = [];
        for ($i = $opener; $i <= $closer; $i++) {
            if ($tokens[$i]['code'] !== T_DOC_COMMENT_WHITESPACE) {
                $lineStarts[$tokens[$i]['line']] ??= $i;
            }
        }

        $data = [$this->maxLineLength];
        $isFix = false;
        foreach ($reflow['wrap'] as $index) {
            $pointer = $lineStarts[$tokens[$opener]['line'] + 1 + $index];
            $warning = 'A tag\'s description that doesn\'t fit within %s characters should be wrapped onto the next '
                . 'lines, not indented further';
            $isFix = $this->report($phpcsFile, $pointer, $warning, self::CODE_TAG_LINE_TOO_LONG, $data, true) || $isFix;
        }

        foreach ($reflow['refill'] as $index) {
            $pointer = $lineStarts[$tokens[$opener]['line'] + 1 + $index];
            $error = 'Docblock text broken before the line is full must be refilled, with as many words on each line as'
                . ' fit within %s characters';
            $isFix = $this->report($phpcsFile, $pointer, $error, self::CODE_REFILL, $data) || $isFix;
        }

        if ($isFix) {
            $indent = str_repeat(' ', $tokens[$opener]['column'] - 1);
            self::replaceDocBlock($phpcsFile, $opener, $closer, self::buildDocBlock($indent, $reflow['content']));
        }
    }

    /**
     * Report a fixable problem, and say whether to fix it now: only the first problem in a docblock is fixed in a pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position to report at.
     * @param string $error The message.
     * @param string $code The code.
     * @param list<int|string> $data The message's data.
     * @param bool $isWarning Whether it's a warning, not an error.
     * @return bool True if it's to be fixed now.
     */
    private function report(
        File $phpcsFile,
        int $pointer,
        string $error,
        string $code,
        array $data = [],
        bool $isWarning = false,
    ): bool {
        $isFix = $isWarning
            ? $phpcsFile->addFixableWarning($error, $pointer, $code, $data)
            : $phpcsFile->addFixableError($error, $pointer, $code, $data);
        if (!$isFix || $this->hasFixed) {
            return false;
        }

        $this->hasFixed = true;

        return true;
    }

    /**
     * Read the lines of content of a docblock over several lines: each line's text after its `*` and one space, or an
     * empty string for a blank line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @return list<string> The lines, without the `/**` and `*\/` lines.
     */
    private static function readContent(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $text = '';
        for ($i = $opener; $i <= $closer; $i++) {
            $text .= $tokens[$i]['orig_content'] ?? $tokens[$i]['content'];
        }

        $lines = explode("\n", $text);
        if (count($lines) === 1) {
            return [trim(substr($text, 3, -2))];
        }

        $content = [];
        $firstText = trim(substr($lines[0], 3));
        if ($firstText !== '') {
            $content[] = $firstText;
        }

        foreach (array_slice($lines, 1, -1) as $line) {
            $content[] = rtrim(preg_replace('/^[ \t]*\*(?: |(?=\t)|$)/', '', $line) ?? $line);
        }

        $lastText = trim(preg_replace('~^[ \t]*\*?(?!/)[ \t]?|\*/\s*$~', '', $lines[count($lines) - 1]) ?? '');
        if ($lastText !== '') {
            $content[] = $lastText;
        }

        return $content;
    }

    /**
     * Split a docblock's lines of content into its text, the summary and description, and its tags.
     *
     * @param list<string> $content The lines of content.
     * @return array{list<string>, list<string>} The text, without blank lines at either end, and the tags.
     */
    private static function splitContent(array $content): array
    {
        $firstTag = CodeBlockHelper::findFirstTag($content) ?? count($content);
        $text = array_slice($content, 0, $firstTag);
        while ($text !== [] && trim(end($text)) === '') {
            array_pop($text);
        }

        while ($text !== [] && trim($text[0]) === '') {
            array_shift($text);
        }

        return [array_values($text), array_slice($content, $firstTag)];
    }

    /**
     * Build a docblock over several lines from its lines of content.
     *
     * @param string $indent The indent of its `/**`.
     * @param list<string> $content The lines of content.
     * @return string The docblock.
     */
    private static function buildDocBlock(string $indent, array $content): string
    {
        $lines = ['/**'];
        foreach ($content as $line) {
            $lines[] = $line === '' ? "{$indent} *" : "{$indent} * {$line}";
        }

        $lines[] = "{$indent} */";

        return implode("\n", $lines);
    }

    /**
     * Replace a docblock's tokens with new text.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param string $text The new docblock.
     */
    private static function replaceDocBlock(File $phpcsFile, int $opener, int $closer, string $text): void
    {
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($opener, $text);
        for ($i = $opener + 1; $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    #endregion
}
