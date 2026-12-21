<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block declare, a
 * property's hook list and a hook's body, straight after an anonymous class's opening brace, and beside a function,
 * class, or docblock in a control structure.
 *
 * PER Coding Style 3.1 only rules these blank lines out for a class (4.1) and a control structure (5), and the end of a
 * function's body (4.4, 7). It has no rule for a block declare or a property hook, and section 8 gives an anonymous
 * class the closure rules, which have none for these lines, and section 2.3 allows a blank line wherever nothing
 * forbids one. So this is an extra rule, so that every block in braces starts and ends the same way. A blank line
 * between two statements isn't reported, and Jumbo.Classes.PropertyHooks checks those between two hooks. A comment that
 * ends the opening brace's line is part of that line, so a blank line after it is reported.
 * Jumbo.Classes.AnonClassDeclaration already reports a blank line before an anonymous class's closing brace, as
 * CloseBraceAfterBody.
 *
 * Squiz.WhiteSpace.ControlStructureSpacing checks a control structure, but skips a body that starts with a function, a
 * class, an interface, a trait, an enum, or a docblock, or ends with one of the first five. Section 5 says "The body
 * MUST be on the next line after the opening brace" and "The closing brace MUST be on the next line after the body",
 * whatever the body is, so this sniff reports the blank lines there.
 *
 * No inherited sniff covers the other blocks. Squiz.WhiteSpace.ControlStructureSpacing has a fixed list of control
 * structures, without `declare`, and PHP_CodeSniffer's tokenizer doesn't give a property hook's braces a scope. The
 * start of a function's body is checked by Squiz.WhiteSpace.FunctionOpeningBraceSpace, which the Jumbo ruleset
 * includes.
 */
class BlockBlankLinesSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_AFTER_OPENING_BRACE = 'AfterOpeningBrace';
    public const string CODE_BEFORE_CLOSING_BRACE = 'BeforeClosingBrace';

    /**
     * The control structures Squiz.WhiteSpace.ControlStructureSpacing checks.
     *
     * @var list<int|string>
     */
    private const array CONTROL_STRUCTURES
        = [T_IF, T_ELSEIF, T_ELSE, T_FOR, T_FOREACH, T_WHILE, T_DO, T_SWITCH, T_TRY, T_CATCH, T_FINALLY, T_MATCH];

    /**
     * The structures Squiz.WhiteSpace.ControlStructureSpacing skips at the start or end of a body.
     *
     * @var list<int|string>
     */
    private const array SKIPPED_STRUCTURES = [T_FUNCTION, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_OPEN_TAG];
    }

    /**
     * Processes this test, when one of its tokens is encountered. The whole file is checked from its first opening tag,
     * as the hooks of every property are found in one pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        foreach (PropertyHookHelper::findHookScopes($phpcsFile) as $opener => $closer) {
            $name = self::isHookBody($phpcsFile, $opener) ? 'a property hook' : "a property's hook list";
            self::checkBlock($phpcsFile, $opener, $closer, $name);
        }

        $owners = [T_DECLARE, T_ANON_CLASS, ...self::CONTROL_STRUCTURES];
        $owner = $phpcsFile->findNext($owners, $stackPtr + 1);
        while ($owner !== false) {
            $opener = $tokens[$owner]['scope_opener'] ?? null;
            $closer = $tokens[$owner]['scope_closer'] ?? null;
            if (is_int($opener) && is_int($closer) && $tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET) {
                $code = $tokens[$owner]['code'];
                if ($code === T_DECLARE) {
                    self::checkBlock($phpcsFile, $opener, $closer, 'a block declare');
                } elseif ($code === T_ANON_CLASS) {
                    // Jumbo.Classes.AnonClassDeclaration reports a blank line before its closing brace.
                    self::checkBlock($phpcsFile, $opener, $closer, 'an anonymous class', checkEnd: false);
                } else {
                    self::checkControlStructure($phpcsFile, $opener, $closer);
                }
            }

            $owner = $phpcsFile->findNext($owners, $owner + 1);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Check whether a brace from PropertyHookHelper::findHookScopes() opens a hook's body, after its name or its
     * parameter list, and not the property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @return bool True if it does.
     */
    private static function isHookBody(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        if ($previous === false) {
            return false;
        }

        if ($tokens[$previous]['code'] === T_CLOSE_PARENTHESIS) {
            $parenthesis = $tokens[$previous]['parenthesis_opener'] ?? null;

            return is_int($parenthesis) && PropertyHookHelper::isHookParameterList($phpcsFile, $parenthesis);
        }

        return PropertyHookHelper::isHookName($phpcsFile, $previous);
    }

    /**
     * Check the start and end of a control structure's body that Squiz.WhiteSpace.ControlStructureSpacing skips.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     */
    private static function checkControlStructure(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $start = LayoutHelper::findTrailingComment($phpcsFile, $opener) ?? $opener;
        $first = $phpcsFile->findNext(T_WHITESPACE, $start + 1, $closer, true);
        $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $closer - 1, $opener, true);
        $owner = $last === false ? null : $tokens[$last]['scope_condition'] ?? null;
        $startsWith = [...self::SKIPPED_STRUCTURES, T_DOC_COMMENT_OPEN_TAG];
        $checkStart = $first !== false && in_array($tokens[$first]['code'], $startsWith, true);
        $checkEnd = is_int($owner) && in_array($tokens[$owner]['code'], self::SKIPPED_STRUCTURES, true);
        if ($checkStart || $checkEnd) {
            self::checkBlock($phpcsFile, $opener, $closer, 'a control structure', $checkStart, $checkEnd);
        }
    }

    /**
     * Report each blank line straight after a block's opening brace, and straight before its closing one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     * @param string $kind The kind of block, with its article, for the message.
     * @param bool $checkStart Whether to check after the opening brace.
     * @param bool $checkEnd Whether to check before the closing brace.
     */
    private static function checkBlock(
        File $phpcsFile,
        int $opener,
        int $closer,
        string $kind,
        bool $checkStart = true,
        bool $checkEnd = true,
    ): void {
        // A comment that ends the opening brace's line is part of that line, so a blank line after it starts the block.
        $start = LayoutHelper::findTrailingComment($phpcsFile, $opener) ?? $opener;
        $firstContent = $phpcsFile->findNext(T_WHITESPACE, $start + 1, null, true);
        foreach (LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true) as $blankLine) {
            $isAtStart = $firstContent === false || $blankLine < $firstContent;
            if ($isAtStart ? !$checkStart : !$checkEnd) {
                continue;
            }

            $error = $isAtStart
                ? 'Blank line not allowed after the opening brace of %s'
                : 'Blank line not allowed before the closing brace of %s';
            $code = $isAtStart ? self::CODE_AFTER_OPENING_BRACE : self::CODE_BEFORE_CLOSING_BRACE;
            if ($phpcsFile->addFixableError($error, $blankLine, $code, [$kind])) {
                $phpcsFile->fixer->replaceToken($blankLine, '');
            }
        }
    }
}
