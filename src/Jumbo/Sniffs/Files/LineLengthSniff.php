<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\Files\LineLengthSniff as GenericSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports a line longer than the line length, and one longer than the recommended length.
 *
 * Generic.Files.LineLength calls the line length absoluteLineLimit. This sniff calls it maxLineLength, as every other
 * sniff that checks or wraps long lines does, so one maxLineLength set on the whole standard changes them all. It
 * copies maxLineLength into absoluteLineLimit before the parent checks a file.
 *
 * The parent skips a line holding only a comment whose last word, indented on a line of its own, still wouldn't fit
 * within lineLimit, as for a long URL. On a one-line docblock that last word is the `*\/`, so no long one-line docblock
 * was ever reported. This sniff reports every long comment line, as for code; a `phpcs:` annotation on a line of its
 * own is still skipped. A comment with an unbreakable word, such as a URL, can take a `phpcs:ignore`.
 *
 * PER Coding Style 3.1, section 2.3, says the soft limit on line length MUST be 120 characters, there MUST NOT be a
 * hard limit, and lines SHOULD NOT be longer than 80 characters. So the Jumbo ruleset turns MaxExceeded, the parent's
 * error over absoluteLineLimit, into a warning, and gives TooLong, its warning over lineLimit (80), a severity of 4.
 */
class LineLengthSniff extends GenericSniff
{
    /**
     * The line length: a line longer than this is reported as MaxExceeded.
     */
    public int $maxLineLength = 120;

    /**
     * Processes this test, when one of its tokens is encountered, with maxLineLength as the parent's absoluteLineLimit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to resume at, the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $this->absoluteLineLimit = $this->maxLineLength;

        return parent::process($phpcsFile, $stackPtr);
    }

    /**
     * Checks a line, reporting a long line holding only a comment, which the parent skips if its last word is long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array<int, array<string, mixed>> $tokens The file's tokens.
     * @param int $stackPtr The position of the first token on the next line.
     */
    protected function checkLineLength(File $phpcsFile, array $tokens, int $stackPtr): void
    {
        // The line's last token, before its newline, from getTokens() for its types.
        $lineTokens = $phpcsFile->getTokens();
        $last = $stackPtr - 1;
        if ($lineTokens[$last]['column'] !== 1 && $lineTokens[$last]['content'] === $phpcsFile->eolChar) {
            $last--;
        }

        $lineLength = $lineTokens[$last]['column'] + $lineTokens[$last]['length'] - 1;
        if ($lineLength <= $this->lineLimit || $this->ignoreComments || !self::isOnlyComment($phpcsFile, $last)) {
            parent::checkLineLength($phpcsFile, $tokens, $stackPtr);

            return;
        }

        $phpcsFile->recordMetric(
            $last,
            'Line length',
            match (true) {
                $lineLength <= 80 => '80 or less',
                $lineLength <= 120 => '81-120',
                $lineLength <= 150 => '121-150',
                default => '151 or more',
            },
        );

        if ($this->absoluteLineLimit > 0 && $lineLength > $this->absoluteLineLimit) {
            $error = 'Line exceeds the soft limit of %s characters; contains %s characters';
            $phpcsFile->addError($error, $last, 'MaxExceeded', [$this->absoluteLineLimit, $lineLength]);
        } else {
            $warning = 'Line exceeds %s characters; contains %s characters';
            $phpcsFile->addWarning($warning, $last, 'TooLong', [$this->lineLimit, $lineLength]);
        }
    }

    /**
     * Check whether a line holds only a comment, other than a `phpcs:` annotation, which the parent skips.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $last The position of the line's last token.
     * @return bool True if it's a comment token, not an annotation, with no code before it on the line.
     */
    private static function isOnlyComment(File $phpcsFile, int $last): bool
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$last]['code'];
        if (!isset(Tokens::COMMENT_TOKENS[$code]) || in_array($code, Tokens::PHPCS_ANNOTATION_TOKENS, true)) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $last - 1, null, true);

        return $previous === false || $tokens[$previous]['line'] !== $tokens[$last]['line'];
    }
}
