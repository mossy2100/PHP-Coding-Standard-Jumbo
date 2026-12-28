<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for a statement that declares several properties or constants, as in `const A = 1, B = 2;`.
 */
class MultipleDeclarationHelper
{
    /**
     * The tokens that can come before a property or constant statement.
     */
    private const array BEFORE_STATEMENT = [
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_CLOSE_TAG,
        T_GOTO_COLON,
    ];

    /**
     * Report a statement that declares several properties or constants, and fix it by writing one statement for each.
     *
     * Each new statement gets a copy of the docblock, attributes, modifiers, and type, as they belong to every property
     * or constant in the statement. A comment at the end of a comma's line stays there. Any other comment among them
     * has no certain place after the split, so it's then reported without a fix.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $name The position of the first property's or constant's name.
     * @param int $reportPtr The position of the token the error is on.
     * @param string $error The error message.
     * @param string $code The error's code.
     */
    public static function check(File $phpcsFile, int $name, int $reportPtr, string $error, string $code): void
    {
        $commas = self::findCommas($phpcsFile, $name);
        $start = self::findStart($phpcsFile, $name);
        if ($commas === [] || $start === null) {
            return;
        }

        $gaps = [];
        $isFixable = !self::hasLooseComment($phpcsFile, $start, $name);
        foreach ($commas as $comma) {
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $comma + 1, null, true);
            $comment = $next === false ? null : self::findCommentToKeep($phpcsFile, $comma, $next);
            if ($next === false || $comment === null) {
                $isFixable = false;

                break;
            }

            $gaps[] = [$comma, $next, $comment];
        }

        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $reportPtr, $code)) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $start));
        $beginning = $phpcsFile->getTokensAsString($start, $name - $start);
        $docBlock = self::docBlockBefore($phpcsFile, $start);
        $docBlock = $docBlock === '' ? '' : "{$indent}{$docBlock}{$phpcsFile->eolChar}";

        $phpcsFile->fixer->beginChangeset();
        foreach ($gaps as [$comma, $next, $comment]) {
            $phpcsFile->fixer->replaceToken($comma, ";{$comment}{$phpcsFile->eolChar}{$docBlock}{$indent}{$beginning}");
            FixerHelper::blankBetween($phpcsFile, $comma, $next);

            // A `;` goes straight after the value, unless a comment is there.
            $end = $phpcsFile->findPrevious(T_WHITESPACE, $comma - 1, null, true);
            if ($end !== false && !isset(Tokens::COMMENT_TOKENS[$phpcsFile->getTokens()[$end]['code']])) {
                FixerHelper::blankBetween($phpcsFile, $end, $comma);
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the commas between the properties or constants of a statement.
     *
     * A comma inside brackets, or in a closure's body, is part of a value. A property with a hook list is the only one
     * in its statement, so it has none.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $name The position of the first one's name.
     * @return list<int> The positions of the commas.
     */
    private static function findCommas(File $phpcsFile, int $name): array
    {
        $tokens = $phpcsFile->getTokens();
        $commas = [];
        for ($i = $name + 1; $i < $phpcsFile->numTokens; $i++) {
            $code = $tokens[$i]['code'];
            $isHookList = $code === T_OPEN_CURLY_BRACKET && !isset($tokens[$i]['scope_condition']);
            if ($isHookList || $code === T_SEMICOLON || $code === T_CLOSE_TAG) {
                break;
            }

            if ($code === T_COMMA) {
                $commas[] = $i;
            }

            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $i) {
                $i = $closer;
            }
        }

        return $commas;
    }

    /**
     * Find the first token of a property or constant statement: its first attribute, or its first keyword.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $name The position of the first property's or constant's name.
     * @return ?int The token's position, or null if there isn't one.
     */
    private static function findStart(File $phpcsFile, int $name): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $name - 1; $i >= 0; $i--) {
            if (in_array($tokens[$i]['code'], self::BEFORE_STATEMENT, true)) {
                break;
            }

            $i = TokenHelper::findOpener($tokens[$i]) ?? $i;
        }

        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i + 1, $name, true);

        return $start === false ? null : $start;
    }

    /**
     * Check whether there's a comment between two tokens, apart from one inside an attribute.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the first token.
     * @param int $end The position of the token after the last.
     * @return bool True if there is.
     */
    private static function hasLooseComment(File $phpcsFile, int $start, int $end): bool
    {
        $isComment = static fn(array $token): bool => isset(Tokens::COMMENT_TOKENS[$token['code']]);

        return TokenHelper::findNextAtLevel($phpcsFile, $start, $end, $isComment) !== null;
    }

    /**
     * Find the text after a comma that stays at the end of its line: a comment there, with the space before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comma The position of the comma.
     * @param int $next The position of the next name.
     * @return ?string The text, empty if there's no comment, or null if there's a comment anywhere else.
     */
    private static function findCommentToKeep(File $phpcsFile, int $comma, int $next): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $last = $phpcsFile->findPrevious(Tokens::COMMENT_TOKENS, $next - 1, $comma, false);
        if ($last === false) {
            return '';
        }

        // Only a comment on the comma's line, with the next name on a later one.
        $isAtLineEnd = $tokens[$last]['line'] === $tokens[$comma]['line']
            && $tokens[$next]['line'] !== $tokens[$comma]['line'];

        return $isAtLineEnd ? rtrim($phpcsFile->getTokensAsString($comma + 1, $last - $comma)) : null;
    }

    /**
     * Get the docblock before a statement.
     *
     * The one at the top of a file, with a blank line after it, is for the file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @return string The docblock, or an empty string if there isn't one.
     */
    private static function docBlockBefore(File $phpcsFile, int $start): string
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
        if ($closer === false || $tokens[$closer]['code'] !== T_DOC_COMMENT_CLOSE_TAG) {
            return '';
        }

        $isFileDocBlock = $tokens[$start]['conditions'] === []
            && LayoutHelper::countBlankLinesBetween($phpcsFile, $closer, $start) > 0;
        $opener = $tokens[$closer]['comment_opener'];

        return $isFileDocBlock ? '' : $phpcsFile->getTokensAsString($opener, $closer - $opener + 1);
    }
}
