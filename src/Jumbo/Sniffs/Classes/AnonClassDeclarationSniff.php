<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\ClassHeaderHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR12\Sniffs\Classes\AnonClassDeclarationSniff as Psr12Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks an anonymous class's declaration: PSR12.Classes.AnonClassDeclaration's checks, the space before `extends` and
 * `implements`, the opening brace, and the header's line breaks.
 *
 * PER Coding Style 3.1, section 8, says anonymous classes MUST follow the same guidelines as closures, and its examples
 * show one space before the brace, and the body on the next line. So there's one space before a brace on the
 * declaration's line, and nothing after a brace on its line. A comment there isn't moved, as on the next line it would
 * describe the class's first member.
 *
 * Section 8 also allows the brace on the next line, where it lines up with the line the declaration starts on. Section
 * 7 says that when a closure's ending list is split, "the closing parenthesis and opening brace MUST be placed together
 * on their own line with one space between them". So the brace goes on the closing parenthesis's line after split
 * arguments with no `extends` or `implements` after them.
 *
 * A blank line just inside the braces is left to Jumbo.WhiteSpace.BlockBody, as for every block. The parent's
 * CloseBraceAfterBody reports a closing brace on the same line as the body, and the blank line before one too, so it's
 * skipped while a blank line comes before the closing brace.
 *
 * The parent's fixes for the space or line break before `extends` and `implements` delete or move a comment there, and
 * it doesn't report `new class ($a)extends Foo`. So the Jumbo ruleset excludes those codes, and this sniff reports them
 * as HeaderKeywordSpacing.
 *
 * Extra rule: a header on one line if it fits, and split if it doesn't, as Jumbo.Classes.ClassDeclaration does for a
 * named class, with ClassHeaderHelper::checkLayout(). A split header that fits is joined (ShouldBeSingleLine), counting
 * the ` {` that goes after it, and nothing else is reported on it until then. A header on one line that's too long has
 * its list of interfaces split (ShouldBeMultiLine, a warning), and its `{` goes on its own line, as section 8 requires
 * when the list wraps.
 */
class AnonClassDeclarationSniff extends Psr12Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_HEADER_KEYWORD_SPACING = 'HeaderKeywordSpacing';
    public const string CODE_SPACE_BEFORE_BRACE = 'SpaceBeforeBrace';
    public const string CODE_BRACE_AFTER_SPLIT_ARGUMENTS = 'BraceAfterSplitArguments';
    public const string CODE_BRACE_INDENT = 'BraceIndent';
    public const string CODE_CONTENT_AFTER_BRACE = 'ContentAfterBrace';
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';
    public const string CODE_SHOULD_BE_MULTI_LINE = 'ShouldBeMultiLine';

    /**
     * The maximum line length, for joining and splitting a header.
     */
    public int $maxLineLength = 120;

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $codes = [self::CODE_SHOULD_BE_SINGLE_LINE, self::CODE_SHOULD_BE_MULTI_LINE];
        if (ClassHeaderHelper::checkLayout($phpcsFile, $stackPtr, $this->maxLineLength, (int) $this->indent, $codes)) {
            return;
        }

        ClassHeaderHelper::checkKeywords($phpcsFile, $stackPtr, self::CODE_HEADER_KEYWORD_SPACING);
        parent::process($phpcsFile, $stackPtr);

        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;

        // Jumbo.WhiteSpace.BlockBody checks an empty body's braces.
        if (
            !is_int($opener) || !is_int($closer)
            || $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true) === $closer
        ) {
            return;
        }

        self::checkBracePosition($phpcsFile, $stackPtr, $opener);
        ClassHeaderHelper::checkContentAfterBrace($phpcsFile, $stackPtr, self::CODE_CONTENT_AFTER_BRACE);
    }

    /**
     * Processes the closing brace with the parent's checks, unless a blank line comes before it, which
     * Jumbo.WhiteSpace.BlockBody reports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `class` keyword.
     */
    public function processClose(File $phpcsFile, int $stackPtr): void
    {
        if (!ClassHeaderHelper::hasBlankLineBeforeCloser($phpcsFile, $stackPtr)) {
            parent::processClose($phpcsFile, $stackPtr);
        }
    }

    /**
     * Check an anonymous class's opening brace: after one space on the declaration's line, or lined up with the
     * declaration on a later line, which isn't allowed straight after split arguments.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class` keyword.
     * @param int $opener The position of the opening brace.
     */
    private static function checkBracePosition(File $phpcsFile, int $class, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $before = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        $argumentsOpener = $tokens[$class]['parenthesis_opener'] ?? null;
        $isAfterSplitArguments = is_int($argumentsOpener) && $before === $tokens[$class]['parenthesis_closer']
            && LayoutHelper::isSplitList($phpcsFile, $argumentsOpener, $before);

        if ($isAfterSplitArguments && $tokens[$before]['line'] !== $tokens[$opener]['line']) {
            $error = 'The closing parenthesis of an anonymous class\'s split arguments and the opening brace must be '
                . 'together on a line, with 1 space between them';
            $code = self::CODE_BRACE_AFTER_SPLIT_ARGUMENTS;
            FixerHelper::requireSingleSpace($phpcsFile, $before, $opener, $error, $code);
            return;
        }

        $beside = (int) $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);
        if ($tokens[$beside]['line'] === $tokens[$opener]['line']) {
            $error = 'Expected 1 space before the opening brace of an anonymous class';
            FixerHelper::requireSingleSpace($phpcsFile, $beside, $opener, $error, self::CODE_SPACE_BEFORE_BRACE);
            return;
        }

        $expected = LayoutHelper::lineIndent($phpcsFile, self::findDeclarationStart($phpcsFile, $class));
        $found = $tokens[$opener]['column'] - 1;
        if ($found !== $expected) {
            $error = 'The opening brace of an anonymous class must line up with its declaration; expected %s spaces '
                . 'before it, found %s';
            $code = self::CODE_BRACE_INDENT;
            FixerHelper::reportIndent($phpcsFile, $opener, $expected, $error, $code, [$expected, $found]);
        }
    }

    /**
     * Find the keyword that starts the line an anonymous class's brace lines up with: `new`, or the first one after the
     * attributes, which section 8 puts on lines of their own after `new`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class` keyword.
     * @return int The keyword's position.
     */
    private static function findDeclarationStart(File $phpcsFile, int $class): int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $class - 1; $i > 0; $i--) {
            if ($tokens[$i]['code'] === T_NEW) {
                return $i;
            }

            if ($tokens[$i]['code'] === T_ATTRIBUTE_END) {
                return (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, null, true);
            }
        }

        return $class;
    }
}
