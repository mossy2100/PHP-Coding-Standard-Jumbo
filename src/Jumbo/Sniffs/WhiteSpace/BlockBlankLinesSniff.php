<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block declare, a
 * property's hook list and a hook's body, and straight after an anonymous class's opening brace.
 *
 * PER Coding Style 3.1 only rules these blank lines out for a class (4.1) and a control structure (5), and the end of a
 * function's body (4.4, 7). It has no rule for a block declare or a property hook, and section 8 gives an anonymous
 * class the closure rules, which have none for these lines, so PERCS31 allows them, as section 2.3 allows a blank line
 * wherever nothing forbids one. This is an extra rule, so that every block in braces starts and ends the same way. A
 * blank line between two statements, or between two hooks, isn't reported. A comment that ends the opening brace's line
 * is part of that line, so a blank line after it is reported. PSR12.Classes.AnonClassDeclaration already reports a
 * blank line before an anonymous class's closing brace, as CloseBraceAfterBody.
 *
 * No inherited sniff covers these blocks. Squiz.WhiteSpace.ControlStructureSpacing has a fixed list of control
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
            self::checkBlock($phpcsFile, $opener, $closer, 'a property hook');
        }

        $owners = [T_DECLARE, T_ANON_CLASS];
        $owner = $phpcsFile->findNext($owners, ($stackPtr + 1));
        while ($owner !== false) {
            $opener = $tokens[$owner]['scope_opener'] ?? null;
            $closer = $tokens[$owner]['scope_closer'] ?? null;
            if (is_int($opener) && is_int($closer) && $tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET) {
                // PSR12.Classes.AnonClassDeclaration reports a blank line before an anonymous class's closing brace.
                $isDeclare = $tokens[$owner]['code'] === T_DECLARE;
                $kind = $isDeclare ? 'a block declare' : 'an anonymous class';
                self::checkBlock($phpcsFile, $opener, $closer, $kind, $isDeclare);
            }

            $owner = $phpcsFile->findNext($owners, ($owner + 1));
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Report each blank line straight after a block's opening brace, and straight before its closing one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     * @param string $kind The kind of block, with its article, for the message.
     * @param bool $checkEnd Whether to check before the closing brace too.
     */
    private static function checkBlock(
        File $phpcsFile,
        int $opener,
        int $closer,
        string $kind,
        bool $checkEnd = true,
    ): void {
        // A comment that ends the opening brace's line is part of that line, so a blank line after it starts the block.
        $start = LayoutHelper::findTrailingComment($phpcsFile, $opener) ?? $opener;
        $firstContent = $phpcsFile->findNext(T_WHITESPACE, ($start + 1), null, true);
        foreach (LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true) as $blankLine) {
            $isAtStart = $firstContent === false || $blankLine < $firstContent;
            if (!$isAtStart && !$checkEnd) {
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
