<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\FileInfo;

/**
 * Helper class for the file header.
 */
class FileHeaderHelper
{
    /**
     * Find the PHP opening tag that starts a file: the one on its first line, or on its second line after a shebang
     * line.
     *
     * PHP skips a shebang line, so the line after one is the first line it reads.
     *
     * @param File $phpcsFile The file being scanned.
     * @return ?int The position of the opening tag, or null if the file doesn't start with one.
     */
    public static function findFirstLineTag(File $phpcsFile): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $tag = FileInfo::hasSheBang($phpcsFile) ? 1 : 0;

        return $phpcsFile->numTokens > $tag && $tokens[$tag]['code'] === T_OPEN_TAG ? $tag : null;
    }

    /**
     * Check whether a file starts with a declare statement between its own PHP tags on the first line, or on the second
     * line after a shebang line.
     *
     * PER Coding Style 3.1, section 3, says a file containing markup outside PHP tags declares strict types this way,
     * e.g. `<?php declare(strict_types=1) ?>`, with or without a semicolon. A comment on the line is allowed.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if the line is an opening tag, a declare statement and a closing tag.
     */
    public static function hasInlineDeclare(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        $tag = self::findFirstLineTag($phpcsFile);
        if ($tag === null) {
            return false;
        }

        $line = $tokens[$tag]['line'];
        $declare = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tag + 1, null, true);
        if ($declare === false || $tokens[$declare]['code'] !== T_DECLARE || $tokens[$declare]['line'] !== $line) {
            return false;
        }

        $closer = $tokens[$declare]['parenthesis_closer'] ?? null;
        if (!is_int($closer)) {
            return false;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        if ($next !== false && $tokens[$next]['code'] === T_SEMICOLON) {
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next + 1, null, true);
        }

        return $next !== false && $tokens[$next]['code'] === T_CLOSE_TAG && $tokens[$next]['line'] === $line;
    }

    /**
     * Check whether a file has markup: anything outside PHP tags, apart from a shebang line.
     *
     * White space is markup, as PHP outputs it: before the first opening tag, between two blocks, or after the last
     * closing tag. The line break straight after a closing tag is part of the tag, so `?>` at the end of a file's last
     * line isn't followed by markup. What follows `__halt_compiler();` is data, which PHP never outputs. A byte order
     * mark that starts the file isn't counted, as Generic.Files.ByteOrderMark reports it.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if it has.
     */
    public static function hasMarkup(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findNext(T_HALT_COMPILER, 0);
        for ($i = 0; $i < ($end === false ? $phpcsFile->numTokens : $end); $i++) {
            if ($tokens[$i]['code'] !== T_INLINE_HTML) {
                continue;
            }

            if ($i === 0 && ($tokens[$i]['content'] === "\u{FEFF}" || FileInfo::hasSheBang($phpcsFile))) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * Find the closing tag that ends a file: the last one, if nothing but white space follows it.
     *
     * @param File $phpcsFile The file being scanned.
     * @return ?int The position of the closing tag, or null if the file doesn't end with one.
     */
    public static function findEndingClosingTag(File $phpcsFile): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $phpcsFile->numTokens - 1; $i >= 0; $i--) {
            if (trim($tokens[$i]['content']) !== '') {
                return $tokens[$i]['code'] === T_CLOSE_TAG ? $i : null;
            }
        }

        return null;
    }

    /**
     * Check whether a PHP opening tag shares its line with anything else, such as a statement or a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tagPtr The position of the opening tag.
     * @return bool True if it does.
     */
    public static function tagSharesLine(File $phpcsFile, int $tagPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(T_WHITESPACE, $tagPtr + 1, null, true);

        return $next !== false && $tokens[$next]['line'] === $tokens[$tagPtr]['line'];
    }

    /**
     * Find every strict_types directive in the declare statements that start a file, whatever its case or value.
     *
     * PHP only allows strict_types before a file's first other statement, but other declare statements may come before
     * it, as in `declare(ticks=1); declare(strict_types=1);`, and it may be repeated. The declare statements may also
     * be spread over PHP blocks, when nothing is between one block's closing tag and the next block's opening tag. So a
     * block that holds only a comment doesn't end the search.
     *
     * @param File $phpcsFile The file being scanned.
     * @return list<int> The position of each directive's name, in order.
     */
    public static function findStrictTypesDirectives(File $phpcsFile): array
    {
        $tokens = $phpcsFile->getTokens();
        $tag = self::findFirstLineTag($phpcsFile);
        $directives = [];
        $next = $tag === null ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tag + 1, null, true);
        while ($next !== false) {
            if ($tokens[$next]['code'] === T_CLOSE_TAG) {
                // Anything between the tags, even a blank line, is markup, which ends the declare statements.
                if (($tokens[$next + 1]['code'] ?? null) !== T_OPEN_TAG) {
                    break;
                }

                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next + 2, null, true);
                continue;
            }

            $closer = $tokens[$next]['parenthesis_closer'] ?? null;
            if ($tokens[$next]['code'] !== T_DECLARE || !is_int($closer)) {
                break;
            }

            for ($i = $next + 1; $i < $closer; $i++) {
                $isName = $tokens[$i]['code'] === T_STRING && strtolower($tokens[$i]['content']) === 'strict_types';
                if ($isName && self::findDirectiveValue($phpcsFile, $i) !== null) {
                    $directives[] = $i;
                }
            }

            // A closing tag ends a statement as a semicolon does. A block declare's brace or colon ends the search.
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            if ($next !== false && $tokens[$next]['code'] === T_SEMICOLON) {
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next + 1, null, true);
            }
        }

        return $directives;
    }

    /**
     * Find the value of a directive in a declare statement, as in the `1` of `strict_types=1`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $directive The position of the directive's name.
     * @return ?int The position of the value, or null if the name isn't followed by an equals sign and a value.
     */
    public static function findDirectiveValue(File $phpcsFile, int $directive): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $equals = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $directive + 1, null, true);
        if ($equals === false || $tokens[$equals]['code'] !== T_EQUAL) {
            return null;
        }

        $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $equals + 1, null, true);

        return $value === false || $tokens[$value]['code'] === T_CLOSE_PARENTHESIS ? null : $value;
    }

    /**
     * Work out how to remove a directive from its declare statement, for a fix.
     *
     * With other directives in the statement, only this one goes, with a comma, so `declare(ticks=1,strict_types=1);`
     * becomes `declare(ticks=1);`. Otherwise, the statement goes, with its line, if it has one to itself, or with its
     * PHP block, if it's all the block holds. A blank line goes too, where the statement was between two.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $directive The position of the directive's name.
     * @return ?array<int, string> The new content of each token to change, by position, or null if it can't be removed
     * without deleting a comment.
     */
    public static function getDirectiveRemoval(File $phpcsFile, int $directive): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $declare = $phpcsFile->findPrevious(T_DECLARE, $directive);
        $opener = $declare === false ? null : ($tokens[$declare]['parenthesis_opener'] ?? null);
        $closer = $declare === false ? null : ($tokens[$declare]['parenthesis_closer'] ?? null);
        if ($declare === false || !is_int($opener) || !is_int($closer)) {
            return null;
        }

        $changes = [];
        $before = $phpcsFile->findPrevious(T_COMMA, $directive - 1, $opener);
        $after = $phpcsFile->findNext(T_COMMA, $directive + 1, $closer);
        if ($before !== false) {
            // After another directive: the comma before it goes with it.
            $first = $before;
            $last = ($after === false ? $closer : $after) - 1;
        } elseif ($after !== false) {
            // Before another directive: the comma after it goes with it, and the space after that.
            $first = $opener + 1;
            $last = $after;
            while ($tokens[$last + 1]['code'] === T_WHITESPACE) {
                $last++;
            }
        } else {
            [$first, $last, $changes] = self::getStatementRemoval($phpcsFile, $declare, $closer);
        }

        for ($i = $first; $i <= $last; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']])) {
                return null;
            }

            $changes[$i] ??= '';
        }

        return $changes;
    }

    /**
     * Work out how to remove a declare statement: the range of tokens to delete, and any token to change.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $declare The position of the `declare` keyword.
     * @param int $closer The position of its closing parenthesis.
     * @return array{int, int, array<int, string>} The first and last tokens to delete, and the new content of any other
     * token to change, by position.
     */
    private static function getStatementRemoval(File $phpcsFile, int $declare, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        $end = $end !== false && $tokens[$end]['code'] === T_SEMICOLON ? $end : $closer;
        $previous = (int) $phpcsFile->findPrevious(T_WHITESPACE, $declare - 1, null, true);
        $next = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);

        // All that's in its PHP block: the block goes.
        $isClosed = $next !== false && $tokens[$next]['code'] === T_CLOSE_TAG;
        if ($isClosed && $tokens[$previous]['code'] === T_OPEN_TAG) {
            return [$previous, $next, []];
        }

        $first = $declare;
        $last = $end;
        $startsLine = $tokens[$previous]['line'] < $tokens[$declare]['line'];
        $endsLine = $next === false || $tokens[$next]['line'] > $tokens[$end]['line'];
        if ($startsLine && $endsLine) {
            // On lines of its own: the lines go, and the blank line after them, if there's one before them too.
            while ($tokens[$first - 1]['line'] === $tokens[$declare]['line']) {
                $first--;
            }

            while (isset($tokens[$last + 1]) && $tokens[$last + 1]['line'] === $tokens[$end]['line']) {
                $last++;
            }

            $isBlankBefore = LayoutHelper::isBlankLine($phpcsFile, $first - 1);
            $isBlankAfter = isset($tokens[$last + 1]) && LayoutHelper::isBlankLine($phpcsFile, $last + 1);

            return [$first, $isBlankBefore && $isBlankAfter ? $last + 1 : $last, []];
        }

        // Sharing a line: the space after it goes, or the space before it, if it ends the line.
        if (!$endsLine) {
            return [$first, $tokens[$end + 1]['code'] === T_WHITESPACE ? $end + 1 : $end, []];
        }

        if ($tokens[$declare - 1]['code'] === T_WHITESPACE) {
            return [$declare - 1, $last, []];
        }

        // Straight after the opening tag, whose own trailing space goes.
        $isAfterTag = $previous === $declare - 1 && $tokens[$previous]['code'] === T_OPEN_TAG;

        return [$first, $last, $isAfterTag ? [$previous => rtrim($tokens[$previous]['content'])] : []];
    }

    /**
     * Check whether a file starts with markup before its first PHP opening tag, apart from a shebang line. White space
     * is markup, as PHP outputs it.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if it does.
     */
    public static function hasMarkupBeforeFirstTag(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($phpcsFile->numTokens === 0 || $tokens[0]['code'] !== T_INLINE_HTML) {
            return false;
        }

        $content = $tokens[0]['content'];
        if (FileInfo::hasSheBang($phpcsFile)) {
            $newline = strpos($content, "\n");
            $content = $newline === false ? '' : substr($content, $newline + 1);
        }

        return $content !== '';
    }

    /**
     * Check whether Jumbo.PHP.EmbeddedPhp checks the statements in a block of PHP: in a file with markup, any block
     * over several lines, except one that starts the file or whose closing tag ends it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openTag The position of the block's opening tag.
     * @return bool True if it does.
     */
    public static function isCheckedEmbeddedBlock(File $phpcsFile, int $openTag): bool
    {
        if (
            $openTag === 0 || $phpcsFile->getTokens()[$openTag]['code'] !== T_OPEN_TAG || !self::hasMarkup($phpcsFile)
        ) {
            return false;
        }

        $closeTag = $phpcsFile->findNext(T_CLOSE_TAG, $openTag);

        return $closeTag === false || $phpcsFile->findNext(T_WHITESPACE, $closeTag + 1, null, true) !== false;
    }
}
