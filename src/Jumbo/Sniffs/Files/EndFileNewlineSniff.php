<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Checks that a file ends with one line break, after a line that isn't blank.
 *
 * PER Coding Style 3.1, section 2.2, says "All PHP files MUST end with a non-blank line, terminated with a single LF".
 * This replaces PSR2.Files.EndFileNewline, which skips any file with markup, and whose message for blank lines at the
 * end asks for "1 blank line".
 *
 * The white space at the end of a file that ends in markup is part of the markup, so PHP outputs it. It's reported
 * without a fix, as a fix would change the output. The line break straight after a closing tag is part of the tag, so
 * one missing there is added.
 *
 * A file with `__halt_compiler()` isn't checked, as it ends with data, not code or markup.
 *
 * Any line break counts as one here. Jumbo.Files.LineEndings checks that it's an LF.
 */
class EndFileNewlineSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NONE_FOUND = 'NoneFound';
    public const string CODE_TOO_MANY = 'TooMany';

    /**
     * Returns the token types that this sniff is interested in.
     *
     * @return list<int|string> The token types.
     */
    public function register(): array
    {
        return [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    /**
     * Processes this sniff, once for each file, when its first opening tag is found.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the file's first opening tag.
     * @return int The position to go on from: the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $end = $phpcsFile->numTokens;
        if ($phpcsFile->findNext(T_HALT_COMPILER, $stackPtr) !== false) {
            return $end;
        }

        // The last token with any text in it. The opening tag is one, so there always is one.
        $tokens = $phpcsFile->getTokens();
        $last = $end - 1;
        while ($last > $stackPtr && trim($tokens[$last]['content']) === '') {
            $last--;
        }

        $text = $phpcsFile->getTokensAsString($last, $end - $last);
        $space = substr($text, strlen(rtrim($text)));
        $lineBreaks = (int) preg_match_all('/\r\n|\r|\n/', $space);
        if ($lineBreaks === 1 && preg_match('/[\r\n]$/D', $space) === 1) {
            return $end;
        }

        $error = 'Expected 1 line break at the end of the file; 0 found';
        $code = self::CODE_NONE_FOUND;
        $data = [];
        if ($lineBreaks > 0) {
            // White space after the last line break is a blank line too.
            $blankLines = $lineBreaks - (preg_match('/[\r\n]$/D', $space) === 1 ? 1 : 0);
            $error = 'Expected 1 line break at the end of the file, and no blank line; %s found';
            $code = self::CODE_TOO_MANY;
            $data = [$blankLines === 1 ? '1 blank line' : "{$blankLines} blank lines"];
        }

        if ($phpcsFile->findNext(T_INLINE_HTML, $last) !== false) {
            $phpcsFile->addError($error, $last, $code, $data);
            return $end;
        }

        if ($phpcsFile->addFixableError($error, $last, $code, $data)) {
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($last, rtrim($tokens[$last]['content']) . $phpcsFile->eolChar);
            for ($i = $last + 1; $i < $end; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            $phpcsFile->fixer->endChangeset();
        }

        return $end;
    }
}
