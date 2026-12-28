<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\WhiteSpace\LanguageConstructSpacingSniff as GenericSniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\UseStatements;

/**
 * Requires a single space after a language construct, such as `new`, `return`, `echo`, or `throw`, with no line break.
 *
 * PER Coding Style 3.1 shows one space after each of these in every example, as in `new Foo();` and `return 'foo';`,
 * and "Spacing Shown by Example" in the Judgement Calls doc makes that a rule.
 * Generic.WhiteSpace.LanguageConstructSpacing checks it, but also reports `new` at the end of its line before an
 * anonymous class's attributes, where section 8 says "If an anonymous class has attributes, they MUST be placed
 * starting on the next line after the `new` keyword". This sniff skips `new` there, with or without a comment before
 * the attributes.
 *
 * The parent also wants a space after a `yield` with no value before `)`, `]` or `,`, so its fix writes `(yield )`.
 * This sniff skips those, and leaves everything else to the parent.
 *
 * The parent skips any construct followed straight by a `(`, as in `echo('x')`, whose parentheses
 * Jumbo.PHP.RemoveUnnecessaryCode removes. The ones in `new($class)()` can't go, so this sniff reports that itself.
 *
 * It also checks `global`, which the parent doesn't register, and which nothing else in Jumbo checks the space after.
 *
 * A closure's `use` is left to Jumbo.Functions.FunctionDeclaration, which checks both sides of it.
 */
class LanguageConstructSpacingSniff extends GenericSniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_GLOBAL];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return ?int The position to skip to, as the parent returns, or null.
     */
    public function process(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $tokens[$stackPtr + 1]['code'] ?? null;
        $endsExpression = in_array(
            $next,
            [T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_SHORT_ARRAY, T_COMMA],
            true,
        );
        if ($tokens[$stackPtr]['code'] === T_YIELD && $endsExpression) {
            return null;
        }

        if ($tokens[$stackPtr]['code'] === T_USE && UseStatements::isClosureUse($phpcsFile, $stackPtr)) {
            return null;
        }

        // Section 8 puts an anonymous class's attributes on the line after `new`.
        if ($tokens[$stackPtr]['code'] === T_NEW) {
            $attribute = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
            $isLineBreak = $next === T_WHITESPACE && str_contains($tokens[$stackPtr + 1]['content'], "\n");
            if ($isLineBreak && $attribute !== false && $tokens[$attribute]['code'] === T_ATTRIBUTE) {
                return null;
            }

            if ($next === T_OPEN_PARENTHESIS) {
                $error = 'Language constructs must be followed by a single space; expected "new (" but found "new("';
                if ($phpcsFile->addFixableError($error, $stackPtr, 'Incorrect')) {
                    $phpcsFile->fixer->addContent($stackPtr, ' ');
                }

                return null;
            }
        }

        $result = parent::process($phpcsFile, $stackPtr);

        return is_int($result) ? $result : null;
    }
}
