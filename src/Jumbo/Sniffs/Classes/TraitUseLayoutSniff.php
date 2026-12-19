<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\TraitUseHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\UseStatements;

/**
 * Checks a class's trait `use` statements: where they go, one trait in each, the blank lines around them, and the
 * layout of the `{ ... }` block where a trait's conflicts are resolved.
 *
 * PER Coding Style 3.1, section 4.2, says the first trait `use` MUST be on the line after the class's opening brace. A
 * comment may come between them, but a blank line after it, or other code, is reported, as UseAfterBrace. A blank line
 * straight after the brace is left to Jumbo.Classes.ClassDeclaration and Jumbo.WhiteSpace.BlockBlankLines. Each trait
 * MUST have its own `use` statement, so several in one are reported, as MultipleTraits. It's split, unless it has a
 * conflict block, as which statements the block belongs with is the developer's choice.
 *
 * Section 4.2 says `insteadof` and `as` MUST be used as its example shows, "taking note of indentation, spacing, and
 * new lines". So the block's opening brace goes on the `use` line, after one space, each statement and the closing
 * brace go on a line of their own, and `as`, `insteadof`, and a visibility or `final` after `as` have one space around
 * them. A blank line in the block isn't forbidden, as section 2.3 allows one wherever nothing forbids it, and an
 * example can't set a ban on one. So it's reported separately, as BlankLine, which is an extra rule.
 *
 * Section 4.2 also says the class's last trait `use` MUST have a blank line after it when more follows in the class,
 * and when nothing follows, the class's closing brace goes on the next line. So a last `use` with something on the next
 * line is reported, as NoBlankLineAfterUse. A comment at the end of the `use` statement's line belongs to it, so
 * `use A; // Why.` followed by the class's closing brace passes. A comment on a line of its own does follow the `use`,
 * so a blank line goes before it.
 *
 * A blank line between two trait `use` statements isn't forbidden either, so it's reported as BlankLineBetweenUses,
 * which is an extra rule. A comment between them may stay, with no blank line around it.
 *
 * This replaces PSR12.Traits.UseDeclaration, SlevomatCodingStandard.Classes.TraitUseDeclaration and
 * SlevomatCodingStandard.Classes.TraitUseSpacing in Jumbo. The first two take a closure's `use` in a property hook for
 * a trait's. The Slevomat sniffs' fixes delete comments, and the PSR-12 sniff's fix for the conflict block's opening
 * brace never ends when a comment comes before it.
 */
class TraitUseLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_USE_AFTER_BRACE = 'UseAfterBrace';
    public const string CODE_NOT_GROUPED = 'NotGrouped';
    public const string CODE_MULTIPLE_TRAITS = 'MultipleTraits';
    public const string CODE_SPACE_BEFORE_OPEN_BRACE = 'SpaceBeforeOpenBrace';
    public const string CODE_SPACE_BEFORE_AS = 'SpaceBeforeAs';
    public const string CODE_SPACE_AFTER_AS = 'SpaceAfterAs';
    public const string CODE_SPACE_BEFORE_INSTEADOF = 'SpaceBeforeInsteadof';
    public const string CODE_SPACE_AFTER_INSTEADOF = 'SpaceAfterInsteadof';
    public const string CODE_SPACE_AFTER_MODIFIER = 'SpaceAfterModifier';
    public const string CODE_STATEMENT_ON_OPEN_BRACE_LINE = 'StatementOnOpenBraceLine';
    public const string CODE_CLOSE_BRACE_NOT_ON_OWN_LINE = 'CloseBraceNotOnOwnLine';
    public const string CODE_BLANK_LINE = 'BlankLine';
    public const string CODE_NO_BLANK_LINE_AFTER_USE = 'NoBlankLineAfterUse';
    public const string CODE_BLANK_LINE_BETWEEN_USES = 'BlankLineBetweenUses';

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
        return [T_USE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (!UseStatements::isTraitUse($phpcsFile, $stackPtr)) {
            return;
        }

        self::checkPosition($phpcsFile, $stackPtr);
        self::checkOneTrait($phpcsFile, $stackPtr);
        $this->checkConflictBlock($phpcsFile, $stackPtr);
        self::checkBlankLinesAfterUse($phpcsFile, $stackPtr);
    }

    /**
     * Check that a trait `use` comes straight after the class's opening brace, or after another trait `use`, apart from
     * comments. A blank line after a comment that's before the first one is reported too.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     */
    private static function checkPosition(File $phpcsFile, int $use): void
    {
        $tokens = $phpcsFile->getTokens();
        $class = (int) array_key_last($tokens[$use]['conditions']);
        $opener = $tokens[$class]['scope_opener'] ?? null;
        $uses = TraitUseHelper::findTraitUses($phpcsFile, $class);
        $index = array_search($use, $uses, true);
        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $use - 1, null, true);
        if (!is_int($opener) || !is_int($index)) {
            return;
        }

        if ($index > 0) {
            if ($before !== TraitUseHelper::findEnd($phpcsFile, $uses[$index - 1])) {
                $phpcsFile->addError('Trait use statements must be grouped together', $use, self::CODE_NOT_GROUPED);
            }

            return;
        }

        $error = 'The first trait use statement must be on the first line after the opening brace, apart from comments';
        if ($before !== $opener) {
            $phpcsFile->addError($error, $use, self::CODE_USE_AFTER_BRACE);
            return;
        }

        $firstComment = $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true);
        $blankLines = [];
        for ($i = (int) $firstComment; $i < $use; $i++) {
            if (LayoutHelper::isBlankLine($phpcsFile, $i)) {
                $blankLines[] = $i;
            }
        }

        if ($blankLines !== [] && $phpcsFile->addFixableError($error, $use, self::CODE_USE_AFTER_BRACE)) {
            FixerHelper::removeTokens($phpcsFile, $blankLines);
        }
    }

    /**
     * Report several traits in one `use` statement, and fix it by giving each a statement of its own. A comment after a
     * trait's comma stays with that trait, and one on a line of its own with the trait after it.
     *
     * It isn't fixed if the statement has a conflict block, or a comment before a trait on the same line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     */
    private static function checkOneTrait(File $phpcsFile, int $use): void
    {
        $tokens = $phpcsFile->getTokens();
        $names = TraitUseHelper::findNames($phpcsFile, $use);
        if (count($names) < 2) {
            return;
        }

        $isFixable = !isset($tokens[$use]['scope_opener']);
        foreach (array_slice($names, 1) as $name) {
            $before = $phpcsFile->findPrevious(T_WHITESPACE, $name - 1, null, true);
            if ($tokens[(int) $before]['code'] !== T_COMMA && !LayoutHelper::startsLine($phpcsFile, $name)) {
                $isFixable = false;
            }
        }

        $error = 'Each trait must have its own use statement';
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $use, self::CODE_MULTIPLE_TRAITS)) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $use));
        $phpcsFile->fixer->beginChangeset();
        foreach (array_slice($names, 1) as $name) {
            $comma = (int) $phpcsFile->findPrevious(T_COMMA, $name - 1);
            $before = (int) $phpcsFile->findPrevious(T_WHITESPACE, $name - 1, null, true);
            $phpcsFile->fixer->replaceToken($comma, ';');
            if ($before === $comma) {
                FixerHelper::setBetween($phpcsFile, $comma, $name, "{$phpcsFile->eolChar}{$indent}");
            } else {
                FixerHelper::setIndent($phpcsFile, $name, strlen($indent));
            }

            $phpcsFile->fixer->replaceToken($name, "use {$tokens[$name]['content']}");
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check the spaces around each `as` and `insteadof` in a conflict block, and after a visibility or `final` that
     * follows an `as`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the block's opening brace.
     * @param int $closer The position of the block's closing brace.
     */
    private static function checkOperatorSpacing(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $opener + 1; $i < $closer; $i++) {
            $isAs = $tokens[$i]['code'] === T_AS;
            if (!$isAs && $tokens[$i]['code'] !== T_INSTEADOF) {
                continue;
            }

            $before = (int) $phpcsFile->findPrevious(T_WHITESPACE, $i - 1, null, true);
            $after = (int) $phpcsFile->findNext(T_WHITESPACE, $i + 1, null, true);
            $beforeCode = $isAs ? self::CODE_SPACE_BEFORE_AS : self::CODE_SPACE_BEFORE_INSTEADOF;
            $afterCode = $isAs ? self::CODE_SPACE_AFTER_AS : self::CODE_SPACE_AFTER_INSTEADOF;
            $data = [strtolower($tokens[$i]['content'])];
            $error = 'Expected 1 space before "%s" in a trait conflict block';
            self::requireSingleSpace($phpcsFile, $before, $i, $error, $i, $beforeCode, $data);
            $error = 'Expected 1 space after "%s" in a trait conflict block';
            self::requireSingleSpace($phpcsFile, $i, $after, $error, $i, $afterCode, $data);
            if ($isAs) {
                self::checkSpaceAfterModifier($phpcsFile, $i);
            }
        }
    }

    /**
     * Check the space after a visibility or `final` in an `as` clause, as in `sayBye as private myBye;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $as The position of the `as` keyword.
     */
    private static function checkSpaceAfterModifier(File $phpcsFile, int $as): void
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = Tokens::SCOPE_MODIFIERS + [T_FINAL => T_FINAL];
        $modifier = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $as + 1, null, true);
        if ($modifier === false || !isset($modifiers[$tokens[$modifier]['code']])) {
            return;
        }

        // A modifier with no alias, as in `sayHello as protected;`, has nothing after it to space.
        $alias = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $modifier + 1, null, true);
        if ($alias === false || $tokens[$alias]['code'] === T_SEMICOLON) {
            return;
        }

        FixerHelper::requireSingleSpace(
            $phpcsFile,
            $modifier,
            $alias,
            'Expected 1 space after "%s" in a trait\'s as clause',
            self::CODE_SPACE_AFTER_MODIFIER,
            data: [strtolower($tokens[$modifier]['content'])],
        );
    }

    /**
     * Report anything but a single space between two tokens with only whitespace between them. It's fixed, unless one
     * is a comment and they're on different lines, as joining them could comment out the code.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of the token before the gap.
     * @param int $to The position of the token after the gap.
     * @param string $error The error message.
     * @param int $reportPtr The position of the token the error is on.
     * @param string $code The error's code.
     * @param list<string> $data The values for the message's placeholders.
     */
    private static function requireSingleSpace(
        File $phpcsFile,
        int $from,
        int $to,
        string $error,
        int $reportPtr,
        string $code,
        array $data = [],
    ): void {
        $tokens = $phpcsFile->getTokens();
        $hasComment = isset(Tokens::COMMENT_TOKENS[$tokens[$from]['code']])
            || isset(Tokens::COMMENT_TOKENS[$tokens[$to]['code']]);
        if ($hasComment && $tokens[$from]['line'] !== $tokens[$to]['line']) {
            $phpcsFile->addError($error, $reportPtr, $code, $data);
            return;
        }

        FixerHelper::requireSingleSpace($phpcsFile, $from, $to, $error, $code, $reportPtr, data: $data);
    }

    /**
     * Check a trait's conflict block: the opening brace on the `use` line, no statement on that line, the closing brace
     * on a line of its own, no blank line, and the spaces in each statement. A `use` with no block is skipped.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     */
    private function checkConflictBlock(File $phpcsFile, int $use): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$use]['scope_opener'] ?? null;
        $closer = $tokens[$use]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer) || $tokens[$opener]['code'] !== T_OPEN_CURLY_BRACKET) {
            return;
        }

        $before = (int) $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);
        $error = 'The opening brace of a trait conflict block must be on the use line, after 1 space';
        self::requireSingleSpace($phpcsFile, $before, $opener, $error, $opener, self::CODE_SPACE_BEFORE_OPEN_BRACE);
        self::checkOperatorSpacing($phpcsFile, $opener, $closer);

        $indent = LayoutHelper::lineIndent($phpcsFile, $use);
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true);
        if ($first !== false && $tokens[$first]['line'] === $tokens[$opener]['line']) {
            $error = 'A trait conflict resolution statement must not be on the opening brace\'s line';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $opener + 1, $first) === false;
            $code = self::CODE_STATEMENT_ON_OPEN_BRACE_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $first, $code)) {
                FixerHelper::breakLineBefore($phpcsFile, $first, $indent + $this->indent);
            }
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, $opener, true);
        if ($last !== false && $last !== $opener && $tokens[$last]['line'] === $tokens[$closer]['line']) {
            $error = 'The closing brace of a trait conflict block must be on a line of its own';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $last + 1, $closer) === false;
            $code = self::CODE_CLOSE_BRACE_NOT_ON_OWN_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $closer, $code)) {
                FixerHelper::breakLineBefore($phpcsFile, $closer, $indent);
            }
        }

        $error = 'There must be no blank line in a trait conflict block';
        for ($i = $opener + 1; $i < $closer; $i++) {
            if (!LayoutHelper::isBlankLine($phpcsFile, $i)) {
                continue;
            }

            if ($phpcsFile->addFixableError($error, $i, self::CODE_BLANK_LINE)) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }
    }

    /**
     * Check the blank lines after a trait `use`: none before the next trait `use`, when that comes straight after it,
     * and at least one after the class's last, when more follows in the class. A comment at the end of the statement's
     * line is part of it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     */
    private static function checkBlankLinesAfterUse(File $phpcsFile, int $use): void
    {
        $tokens = $phpcsFile->getTokens();
        $classCloser = $tokens[(int) array_key_last($tokens[$use]['conditions'])]['scope_closer'] ?? null;
        $end = $tokens[$use]['scope_closer'] ?? $phpcsFile->findNext(T_SEMICOLON, $use + 1);
        if (!is_int($classCloser) || !is_int($end)) {
            return;
        }

        // A trait use straight after this one, with only comments between, has no blank line before it.
        $nextCode = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, $classCloser, true);
        if ($nextCode !== false && $tokens[$nextCode]['code'] === T_USE) {
            self::checkBlankLinesBetween($phpcsFile, $end, $nextCode);
            return;
        }

        // Only the last trait use is checked. A later one is reported as NotGrouped instead.
        for ($i = $end + 1; $i < $classCloser; $i++) {
            if ($tokens[$i]['code'] === T_USE && UseStatements::isTraitUse($phpcsFile, $i)) {
                return;
            }
        }

        // A comment at the end of the statement's line is part of it.
        $lineEnd = $end;
        $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        while (
            $next !== false && isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']])
            && $tokens[$next]['line'] === $tokens[$end]['line']
        ) {
            $lineEnd = $next;
            $next = $phpcsFile->findNext(T_WHITESPACE, $next + 1, null, true);
        }

        // With nothing after it, the class's closing brace follows, which ClassDeclaration checks.
        if ($next === false || $next === $classCloser || $tokens[$next]['line'] > ($tokens[$end]['line'] + 1)) {
            return;
        }

        $error = 'There must be a blank line after the last trait use statement';
        if ($phpcsFile->addFixableError($error, $end, self::CODE_NO_BLANK_LINE_AFTER_USE)) {
            if ($tokens[$next]['line'] === $tokens[$end]['line']) {
                $break = "{$phpcsFile->eolChar}{$phpcsFile->eolChar}"
                    . str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $use));
                if ($tokens[$next - 1]['code'] === T_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken($next - 1, $break);
                } else {
                    $phpcsFile->fixer->addContentBefore($next, $break);
                }
            } else {
                $phpcsFile->fixer->addNewline($lineEnd);
            }
        }
    }

    /**
     * Report each blank line between two trait `use` statements.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the end of the first statement: its semicolon, or its block's closing brace.
     * @param int $next The position of the second statement's `use` keyword.
     */
    private static function checkBlankLinesBetween(File $phpcsFile, int $end, int $next): void
    {
        $error = 'There must be no blank line between two trait use statements';
        for ($i = $end + 1; $i < $next; $i++) {
            if (!LayoutHelper::isBlankLine($phpcsFile, $i)) {
                continue;
            }

            if ($phpcsFile->addFixableError($error, $i, self::CODE_BLANK_LINE_BETWEEN_USES)) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }
    }
}
