<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\EmptyBodyHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\WhiteSpace\ScopeClosingBraceSniff as SquizSniff;

/**
 * Checks that the closing brace of a scope is on its own line, allowing an empty body as `{}`.
 *
 * Squiz.WhiteSpace.ScopeClosingBrace reports the `}` of `class Foo {}`, `function foo(): void {}` and
 * `function () {}`. PER Coding Style 3.1, sections 4, 4.4 and 7, says an empty class or function body should, and an
 * empty closure body must, be written that way. Section 5 says nothing about a control structure's empty body, so
 * `catch (Exception $e) {}` is allowed too. This sniff skips an empty body on one line, and leaves everything else to
 * the parent.
 *
 * It also skips `case` and `default`, which have no braces. The parent treats a case's terminating statement, such as
 * `break`, as its closing brace. Jumbo.ControlStructures.SwitchDeclaration and
 * Jumbo.Formatting.DisallowMultipleStatements check where that statement goes.
 *
 * It skips the closing brace of a class, interface, trait, enum, or anonymous class, and of a trait's conflict block,
 * as in `use A { ... }`. Code before one of those on its line is already reported, by Jumbo.Classes.ClassDeclaration,
 * Jumbo.Classes.AnonClassDeclaration or Jumbo.Classes.TraitUseLayout, so the parent's ContentBefore would report it a
 * second time. The parent's Indent code, for any closing brace, is excluded in the ruleset, as
 * Jumbo.WhiteSpace.ScopeIndent reports the same.
 *
 * Where markup comes before the brace's opening tag on its line, as in `<hr><?php } ?>`, the parent's fix puts a line
 * break in the markup, which PHP outputs. So that's reported without a fix.
 */
class ScopeClosingBraceSniff extends SquizSniff
{
    /**
     * The scope openers whose closing brace is checked by another sniff.
     */
    private const array CHECKED_ELSEWHERE = [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_ANON_CLASS, T_USE];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (EmptyBodyHelper::isOnOneLine($phpcsFile, $stackPtr)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];
        if (in_array($code, [T_CASE, T_DEFAULT, ...self::CHECKED_ELSEWHERE], true)) {
            return;
        }

        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        if (is_int($closer) && self::isAfterMarkup($phpcsFile, $closer)) {
            $phpcsFile->addError('Closing brace must be on a line by itself', $closer, 'ContentBefore');
            return;
        }

        parent::process($phpcsFile, $stackPtr);
    }

    /**
     * Check whether the only code before a closing brace on its line is an opening tag with markup before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the closing brace.
     * @return bool True if it is.
     */
    private static function isAfterMarkup(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $tag = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, null, true);
        $isOnLine = $tag !== false && $tokens[$tag]['line'] === $tokens[$closer]['line'];
        if (!$isOnLine || $tokens[$tag]['code'] !== T_OPEN_TAG) {
            return false;
        }

        $first = $phpcsFile->findFirstOnLine([], $tag, true);

        return $first !== false && $tokens[$first]['code'] === T_INLINE_HTML && trim($tokens[$first]['content']) !== '';
    }
}
