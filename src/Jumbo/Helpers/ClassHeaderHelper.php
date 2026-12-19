<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for a class's header, shared by the sniffs for a named class's and an anonymous class's.
 */
class ClassHeaderHelper
{
    /**
     * Report `extends` or `implements` with a line break before it, or with anything but one space. A comment before
     * the keyword may stay, on its line. A line break with a comment beside it isn't fixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class`, `interface`, or `enum` keyword.
     * @param string $code The error's code.
     */
    public static function checkKeywords(File $phpcsFile, int $class, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$class]['scope_opener'] ?? null;
        $start = $tokens[$class]['parenthesis_closer'] ?? $class;
        if (!is_int($opener) || !is_int($start)) {
            return;
        }

        for ($i = $start + 1; $i < $opener; $i++) {
            if ($tokens[$i]['code'] !== T_EXTENDS && $tokens[$i]['code'] !== T_IMPLEMENTS) {
                continue;
            }

            $before = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
            $error = 'The %s keyword must be on the line of what comes before it, after 1 space';
            $data = [strtolower($tokens[$i]['content'])];
            FixerHelper::requireSingleSpaces($phpcsFile, $before, $i, $error, $i, $code, $data);
        }
    }

    /**
     * Report code or a comment after a class's opening brace, on its line. A comment isn't moved, as on the next line
     * it would describe the class's first member.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $class The position of the `class`, `interface`, `trait`, or `enum` keyword.
     * @param string $code The error's code.
     */
    public static function checkContentAfterBrace(File $phpcsFile, int $class, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$class]['scope_opener'] ?? null;
        $next = is_int($opener) ? $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true) : false;
        if (
            !is_int($opener) || $next === false || $next === $tokens[$class]['scope_closer']
            || $tokens[$next]['line'] !== $tokens[$opener]['line']
        ) {
            return;
        }

        $isFixable = !isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']]);
        $error = 'The opening brace of a class must be the last thing on its line';
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $opener, $code)) {
            $phpcsFile->fixer->addNewline($opener);
        }
    }
}
