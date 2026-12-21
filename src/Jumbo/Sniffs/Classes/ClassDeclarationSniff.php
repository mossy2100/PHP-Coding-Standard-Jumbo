<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\ClassHeaderHelper;
use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\SingleLineHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR2\Sniffs\Classes\ClassDeclarationSniff as Psr2Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the declaration of a class, interface, trait, enum, or anonymous class, allowing an empty body as `{}`.
 *
 * Extra rule: a header on one line if it fits, and split if it doesn't. Section 4.1 says a list of `implements`, or an
 * interface's `extends`, MAY be split across lines, so either is allowed by PER.
 * - A split header that fits on one line is joined (ShouldBeSingleLine), and nothing else is reported on it until then,
 *   as the layout of a header about to be joined doesn't matter. The whole resulting line must fit, with ` {}` for an
 *   empty body or ` {` for an anonymous class, so the fix can't create a line that's too long.
 * - A header on one line that's too long has its list split (ShouldBeMultiLine), one interface per line, indented once,
 *   as section 4.1 lays it out. An anonymous class's `{` then goes on its own line, as section 8 requires when the list
 *   wraps. A header with no list, such as `class Name extends Base`, isn't split, as PER has no layout for it, and one
 *   with a comment on its line is reported without a fix, as the fix would move the comment. It's a warning, as the
 *   line length is a soft limit.
 * - An anonymous class gets only these two checks.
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
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_ANON_CLASS];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $isJoined = $this->checkHeaderLayout($phpcsFile, $stackPtr);
        if ($isJoined || $phpcsFile->getTokens()[$stackPtr]['code'] === T_ANON_CLASS) {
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
     * Report a split header that fits on one line, or a header on one line that's too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait, enum, or anonymous class keyword.
     * @return bool True if the header is reported as one to join.
     */
    private function checkHeaderLayout(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $end = is_int($opener) ? $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true) : false;
        if (!is_int($opener) || $end === false) {
            return false;
        }

        $afterLength = self::findAfterLength($phpcsFile, $stackPtr);
        if ($tokens[$stackPtr]['line'] === $tokens[$end]['line']) {
            $this->checkSplit($phpcsFile, $stackPtr, $end, $afterLength);

            return false;
        }

        $collapsed = SingleLineHelper::collapse($phpcsFile, $stackPtr, $end, $this->maxLineLength, $afterLength);
        if ($collapsed === null) {
            return false;
        }

        $fix = $phpcsFile->addFixableError(
            'A class header split across lines fits within %s characters, so it must be written on one line.',
            $stackPtr,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
        if ($fix) {
            SingleLineHelper::replace($phpcsFile, $stackPtr, $end, $collapsed);
        }

        return true;
    }

    /**
     * Report a header on one line that's too long and has a list of interfaces, and fix it by putting each interface on
     * a line of its own, unless a comment is on the header's line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, enum, or anonymous class keyword.
     * @param int $end The position of the header's last token.
     * @param int $afterLength The length of what goes after the header on its line.
     */
    private function checkSplit(File $phpcsFile, int $stackPtr, int $end, int $afterLength): void
    {
        $tokens = $phpcsFile->getTokens();
        $keyword = self::findListKeyword($phpcsFile, $stackPtr);
        $length = $tokens[$end]['column'] - 1 + mb_strlen($tokens[$end]['content']) + $afterLength;
        if ($keyword === null || $keyword === $end || $length <= $this->maxLineLength) {
            return;
        }

        // One that fits with single spaces is left to the spacing checks, or the join would undo the split.
        if (SingleLineHelper::collapse($phpcsFile, $stackPtr, $end, $this->maxLineLength, $afterLength) !== null) {
            return;
        }

        $warning
            = 'A class header that doesn\'t fit within %s characters must be split over lines, one interface per line.';
        $data = [$this->maxLineLength];
        for ($i = $stackPtr; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$stackPtr]['line']; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']])) {
                $phpcsFile->addWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data);

                return;
            }
        }

        if (!$phpcsFile->addFixableWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data)) {
            return;
        }

        $eol = $phpcsFile->eolChar;
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr));
        $itemBreak = "{$eol}{$indent}" . str_repeat(' ', (int) $this->indent);
        $phpcsFile->fixer->beginChangeset();
        $breaks = [$keyword];
        for ($comma = $phpcsFile->findNext(T_COMMA, $keyword + 1, $end); $comma !== false;) {
            $breaks[] = $comma;
            $comma = $phpcsFile->findNext(T_COMMA, $comma + 1, $end);
        }

        foreach ($breaks as $break) {
            $name = (int) $phpcsFile->findNext(T_WHITESPACE, $break + 1, null, true);
            FixerHelper::setBetween($phpcsFile, $break, $name, $itemBreak);
        }

        // Section 8: an anonymous class's brace goes on the line after a list that wraps.
        if ($tokens[$stackPtr]['code'] === T_ANON_CLASS) {
            FixerHelper::setBetween($phpcsFile, $end, (int) $tokens[$stackPtr]['scope_opener'], "{$eol}{$indent}");
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the keyword that starts a header's list of interfaces: an interface's `extends`, or any other's
     * `implements`. An anonymous class's arguments are skipped, as they may hold another class.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the class, interface, trait, enum, or anonymous class keyword.
     * @return ?int The keyword's position, or null if there's no list.
     */
    private static function findListKeyword(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $stackPtr + 1;
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start, null, true);
        if ($next !== false && isset($tokens[$next]['parenthesis_closer'])) {
            $start = $tokens[$next]['parenthesis_closer'] + 1;
        }

        $code = $tokens[$stackPtr]['code'] === T_INTERFACE ? T_EXTENDS : T_IMPLEMENTS;
        $keyword = $phpcsFile->findNext($code, $start, $tokens[$stackPtr]['scope_opener']);

        return $keyword === false ? null : $keyword;
    }

    /**
     * Find the length of what goes after a header on its line: ` {}` and the code after it for an empty body, and ` {`
     * for an anonymous class. Any other class's `{` goes on the next line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @return int The length.
     */
    private static function findAfterLength(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        if (!EmptyBodyHelper::isEmpty($phpcsFile, $stackPtr)) {
            return $tokens[$stackPtr]['code'] === T_ANON_CLASS ? strlen(' {') : 0;
        }

        $after = '';
        for ($i = $tokens[$stackPtr]['scope_closer'] + 1; isset($tokens[$i]); $i++) {
            $after .= $tokens[$i]['content'];
            if (str_contains($tokens[$i]['content'], "\n")) {
                break;
            }
        }

        return strlen(' {}') + mb_strlen(rtrim($after));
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
