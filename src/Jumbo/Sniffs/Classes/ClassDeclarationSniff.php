<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\ClassHeaderHelper;
use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR2\Sniffs\Classes\ClassDeclarationSniff as Psr2Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the declaration of a class, interface, trait, or enum, allowing an empty body as `{}`.
 *
 * Extra rule: a header on one line if it fits, and split if it doesn't. Section 4.1 says a list of `implements`, or an
 * interface's `extends`, MAY be split across lines, so either is allowed by PER. ClassHeaderHelper::checkLayout() does
 * this, for Jumbo.Classes.AnonClassDeclaration too:
 * - A split header that fits on one line is joined (ShouldBeSingleLine), and nothing else is reported on it until then,
 *   as the layout of a header about to be joined doesn't matter. The whole resulting line must fit, with ` {}` for an
 *   empty body, so the fix can't create a line that's too long.
 * - A header on one line that's too long has its list split (ShouldBeMultiLine), one interface per line, indented once,
 *   as section 4.1 lays it out. A header with no list, such as `class Name extends Base`, isn't split, as PER has no
 *   layout for it, and one with a comment on its line is reported without a fix, as the fix would move the comment.
 *   It's a warning, as the line length is a soft limit.
 *
 * PSR2.Classes.ClassDeclaration requires the opening brace on the line after the declaration, so it reports
 * `class Foo {}`. PER Coding Style 3.1, section 4, says an empty body should be written that way. For an empty body,
 * this sniff runs only the parent's checks on the declaration itself (`extends`, `implements`, and their spacing), and
 * leaves the braces to Jumbo.Formatting.EmptyBody. Everything else is left to the parent.
 *
 * Section 4.1 says a split list of interfaces has "only one interface per line". The parent's check for that
 * (InterfaceSameLine, and ExtendsInterfaceSameLine for an interface's `extends`) also reports an interface after a
 * blank line, with the same message. Section 2.3 allows blank lines "except where explicitly forbidden", and nothing
 * forbids one between two interfaces. The parent's check can't be run without that, so the Jumbo ruleset excludes both
 * codes, and this sniff reports an interface that shares a line with the one before it (InterfaceNotOnOwnLine).
 *
 * Section 4.1 also says the opening brace MUST NOT be followed by a blank line, so one is reported, as
 * BlankLineAfterOpenBrace. This replaces PSR12.Classes.OpeningBraceSpace, which also reports an anonymous class.
 * Section 8 gives an anonymous class the closure rules, which have no rule for the line after the brace, so it isn't
 * checked, as this sniff doesn't listen for one.
 *
 * The parent's fixes for the space or line break before `extends` and `implements` delete or move a comment there, and
 * one crashes at the end of a file. Its fix for code after the opening brace moves a comment onto the class's first
 * member. So the Jumbo ruleset excludes those codes, and this sniff reports them as HeaderKeywordSpacing and
 * ContentAfterOpenBrace.
 *
 * Section 9 says there MUST NOT be a space between an enum's name and its colon, so one is reported, as
 * SpaceBeforeEnumColon. The parent checks the space after the colon, as it reads the type like an interface's name.
 */
class ClassDeclarationSniff extends Psr2Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INTERFACE_NOT_ON_OWN_LINE = 'InterfaceNotOnOwnLine';
    public const string CODE_HEADER_KEYWORD_SPACING = 'HeaderKeywordSpacing';
    public const string CODE_SPACE_BEFORE_ENUM_COLON = 'SpaceBeforeEnumColon';
    public const string CODE_CONTENT_AFTER_OPEN_BRACE = 'ContentAfterOpenBrace';
    public const string CODE_BLANK_LINE_AFTER_OPEN_BRACE = 'BlankLineAfterOpenBrace';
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
        self::checkEnumColon($phpcsFile, $stackPtr);
        $this->checkOneInterfacePerLine($phpcsFile, $stackPtr);

        if (EmptyBodyHelper::isEmpty($phpcsFile, $stackPtr)) {
            $this->processOpen($phpcsFile, $stackPtr);
            return;
        }

        parent::process($phpcsFile, $stackPtr);

        // A brace on the header's line is moved first.
        $opener = $phpcsFile->getTokens()[$stackPtr]['scope_opener'] ?? null;
        if (is_int($opener) && LayoutHelper::startsLine($phpcsFile, $opener)) {
            ClassHeaderHelper::checkContentAfterBrace($phpcsFile, $stackPtr, self::CODE_CONTENT_AFTER_OPEN_BRACE);
        }

        self::checkBlankLineAfterOpenBrace($phpcsFile, $stackPtr);
    }

    /**
     * Report a space or line break before a backed enum's colon, and fix it by removing it, unless a comment is there.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait or enum keyword.
     */
    private static function checkEnumColon(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        if ($tokens[$stackPtr]['code'] !== T_ENUM || !is_int($opener)) {
            return;
        }

        $colon = $phpcsFile->findNext(T_COLON, $stackPtr + 1, $opener);
        $name = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, (int) $colon - 1, $stackPtr, true);
        if ($colon === false || $name === false || $name === ($colon - 1)) {
            return;
        }

        $error = 'There must be no space between an enum\'s name and its colon';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $name + 1, $colon) === false;
        if (
            FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $colon, self::CODE_SPACE_BEFORE_ENUM_COLON)
        ) {
            FixerHelper::replaceBetween($phpcsFile, $name, $colon, '');
        }
    }

    /**
     * Report a blank line straight after the opening brace, as section 4.1 forbids one, and fix it by removing every
     * blank line there.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait or enum keyword.
     */
    private static function checkBlankLineAfterOpenBrace(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        if (!is_int($opener)) {
            return;
        }

        $blankLines = LayoutHelper::findBlankLinesAfter($phpcsFile, $opener);
        if ($blankLines === []) {
            return;
        }

        $error = 'The opening brace of a %s must not be followed by a blank line';
        $data = [strtolower($tokens[$stackPtr]['content'])];
        if ($phpcsFile->addFixableError($error, $opener, self::CODE_BLANK_LINE_AFTER_OPEN_BRACE, $data)) {
            FixerHelper::removeTokens($phpcsFile, $blankLines);
        }
    }

    /**
     * Report an interface that shares a line with the one before it, in a list of interfaces split over lines: a
     * class's or enum's `implements`, or an interface's `extends`. The first interface is left to the parent. A comment
     * between them stays with the second.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface or enum keyword.
     */
    private function checkOneInterfacePerLine(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $keywordCode = $tokens[$stackPtr]['code'] === T_INTERFACE ? T_EXTENDS : T_IMPLEMENTS;
        $keyword = is_int($opener) ? $phpcsFile->findNext($keywordCode, $stackPtr + 1, $opener) : false;
        if (!is_int($opener) || $keyword === false) {
            return;
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, $keyword, true);
        if ($last === false || $tokens[$last]['line'] === $tokens[$keyword]['line']) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr) + $this->indent);
        for (
            $comma = $phpcsFile->findNext(T_COMMA, $keyword + 1, $opener);
            $comma !== false;
            $comma = $phpcsFile->findNext(T_COMMA, $comma + 1, $opener)
        ) {
            $name = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $comma + 1, $opener, true);
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $comma - 1, $keyword, true);
            if ($name === false || $previous === false || $tokens[$name]['line'] !== $tokens[$previous]['line']) {
                continue;
            }

            $error = 'Only one interface may be specified per line in a multi-line %s declaration';
            $data = [strtolower($tokens[$keyword]['content'])];
            if ($phpcsFile->addFixableError($error, $name, self::CODE_INTERFACE_NOT_ON_OWN_LINE, $data)) {
                // A comment before the name stays with it.
                $next = (int) $phpcsFile->findNext(T_WHITESPACE, $comma + 1, null, true);
                FixerHelper::replaceBetween($phpcsFile, $comma, $next, "{$phpcsFile->eolChar}{$indent}");
            }
        }
    }
}
