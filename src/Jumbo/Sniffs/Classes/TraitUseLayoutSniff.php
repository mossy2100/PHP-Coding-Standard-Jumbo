<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\UseStatements;

/**
 * Checks the layout of a trait `use`: a blank line after the last one and none between them, and in its `{ ... }`
 * block, where its conflicts are resolved, a single space after a visibility or `final` in an `as` clause, as in
 * `sayBye as private myBye;`, and each statement and the closing brace on a line of its own.
 *
 * PER Coding Style 3.1, section 4.2, says `insteadof` and `as` MUST be used as its example shows, "taking note of
 * indentation, spacing, and new lines". PSR12.Traits.UseDeclaration checks the space each side of `as`, but not the
 * space after a modifier that follows it. Squiz.WhiteSpace.ScopeKeywordSpacing checks the space after a visibility
 * everywhere else, but returns early for one after `as`, with no property to change that.
 *
 * It's a sniff of its own, not a subclass of either. The Squiz sniff's skip is in the middle of its process(), and a
 * subclass of the PSR-12 sniff would rename every one of its codes for the sake of one new check.
 *
 * Section 4.2's example puts each statement of a conflict block on a line of its own, between the braces. So a
 * statement on the opening brace's line is reported, as StatementOnOpenBraceLine, and a closing brace on a statement's
 * line, as CloseBraceNotOnOwnLine. A blank line in the block isn't forbidden, as section 2.3 allows one wherever
 * nothing forbids it, and an example can't set a ban on one. So it's reported separately, as BlankLine, which PERCS31
 * excludes and Jumbo turns on. These replace PSR12.Traits.UseDeclaration's SpaceAfterOpeningBrace and
 * SpaceBeforeClosingBrace codes, which report a blank line along with a statement on a brace's line.
 *
 * Section 4.2 also says the class's last trait `use` MUST have a blank line after it when more follows in the class,
 * and when nothing follows, the class's closing brace goes on the next line. So a last `use` with something on the next
 * line is reported, as NoBlankLineAfterUse. A comment at the end of the `use` statement's line belongs to it, so
 * `use A; // Why.` followed by the class's closing brace passes. A comment on a line of its own does follow the `use`,
 * so a blank line goes before it. This replaces PSR12.Traits.UseDeclaration's code of the same name, which takes a
 * comment at the end of the line for something after the `use`, so it asks for a blank line before the closing brace,
 * which Jumbo.Classes.ClassDeclaration then removes, until phpcbf fails.
 *
 * A blank line between two trait `use` statements isn't forbidden either, so it's reported as BlankLineBetweenUses,
 * which PERCS31 excludes and Jumbo turns on. A comment between them may stay, with no blank line around it. This
 * replaces SlevomatCodingStandard.Classes.TraitUseSpacing in Jumbo, whose fix deletes a comment at the end of the last
 * `use` statement's line.
 */
class TraitUseLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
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
        return [T_AS, T_USE];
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
        if ($tokens[$stackPtr]['code'] === T_USE) {
            $this->checkConflictBlock($phpcsFile, $stackPtr);
            self::checkBlankLinesAfterUse($phpcsFile, $stackPtr);
            return;
        }

        $modifiers = Tokens::SCOPE_MODIFIERS + [T_FINAL => T_FINAL];

        // Only a trait's `as` can be followed by a modifier. A `foreach`'s or an import's can't.
        $modifier = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($stackPtr + 1), null, true);
        if ($modifier === false || !isset($modifiers[$tokens[$modifier]['code']])) {
            return;
        }

        // A modifier with no alias, as in `sayHello as protected;`, has nothing after it to space.
        $alias = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($modifier + 1), null, true);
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
     * Check the lines of a trait's conflict block: no statement on the opening brace's line, the closing brace on a
     * line of its own, and no blank line in it. A `use` with no block, such as an import or a closure's, is skipped.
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

        $indent = LayoutHelper::lineIndent($phpcsFile, $use);
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($opener + 1), $closer, true);
        if ($first !== false && $tokens[$first]['line'] === $tokens[$opener]['line']) {
            $error = 'A trait conflict resolution statement must not be on the opening brace\'s line';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($opener + 1), $first) === false;
            $code = self::CODE_STATEMENT_ON_OPEN_BRACE_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $first, $code)) {
                FixerHelper::breakLineBefore($phpcsFile, $first, ($indent + $this->indent));
            }
        }

        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($closer - 1), $opener, true);
        if ($last !== false && $last !== $opener && $tokens[$last]['line'] === $tokens[$closer]['line']) {
            $error = 'The closing brace of a trait conflict block must be on a line of its own';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($last + 1), $closer) === false;
            $code = self::CODE_CLOSE_BRACE_NOT_ON_OWN_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $closer, $code)) {
                FixerHelper::breakLineBefore($phpcsFile, $closer, $indent);
            }
        }

        $error = 'There must be no blank line in a trait conflict block';
        for ($i = ($opener + 1); $i < $closer; $i++) {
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
     * line is part of it. A `use` that isn't a trait's is skipped.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     */
    private static function checkBlankLinesAfterUse(File $phpcsFile, int $use): void
    {
        if (!UseStatements::isTraitUse($phpcsFile, $use)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $classCloser = $tokens[(int) array_key_last($tokens[$use]['conditions'])]['scope_closer'] ?? null;
        $end = $tokens[$use]['scope_closer'] ?? $phpcsFile->findNext(T_SEMICOLON, ($use + 1));
        if (!is_int($classCloser) || !is_int($end)) {
            return;
        }

        // A trait use straight after this one, with only comments between, has no blank line before it.
        $nextCode = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($end + 1), $classCloser, true);
        if ($nextCode !== false && $tokens[$nextCode]['code'] === T_USE) {
            self::checkBlankLinesBetween($phpcsFile, $end, $nextCode);
            return;
        }

        // Only the last trait use is checked, as PSR12.Traits.UseDeclaration does. A later one is reported as
        // NotGrouped instead.
        for ($i = ($end + 1); $i < $classCloser; $i++) {
            if ($tokens[$i]['code'] === T_USE && UseStatements::isTraitUse($phpcsFile, $i)) {
                return;
            }
        }

        // A comment at the end of the statement's line is part of it.
        $lineEnd = $end;
        $next = $phpcsFile->findNext(T_WHITESPACE, ($end + 1), null, true);
        while (
            $next !== false && isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']])
            && $tokens[$next]['line'] === $tokens[$end]['line']
        ) {
            $lineEnd = $next;
            $next = $phpcsFile->findNext(T_WHITESPACE, ($next + 1), null, true);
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
                if ($tokens[($next - 1)]['code'] === T_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken(($next - 1), $break);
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
        for ($i = ($end + 1); $i < $next; $i++) {
            if (!LayoutHelper::isBlankLine($phpcsFile, $i)) {
                continue;
            }

            if ($phpcsFile->addFixableError($error, $i, self::CODE_BLANK_LINE_BETWEEN_USES)) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }
    }
}
