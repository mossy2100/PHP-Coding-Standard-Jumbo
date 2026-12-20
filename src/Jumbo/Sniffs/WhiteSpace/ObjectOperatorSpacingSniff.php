<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\WhiteSpace\ObjectOperatorSpacingSniff as SquizSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows white space around `->`, `?->`, and `::`, except a line break before `->` or `?->` in a split chain.
 *
 * PER Coding Style 3.1, section 6, doesn't list these, and says "All operators not described here are left undefined".
 * That means section 6 has no rule for them, not that no other section may. Two sections present examples as templates,
 * which makes each one a rule:
 * - Section 4.7's "lines [that] show correct calls" have `$foo->bar($arg1);` and `Foo::bar($arg2, $arg3);`.
 * - Section 4.2 says `insteadof` and `as` "MUST be used as follows taking note of indentation, spacing, and new lines",
 *   with `A::smallTalk insteadof B;`.
 *
 * Every other example agrees, such as `public const Wild = self::Spades;` (9). Section 4.7 lets a method chain be
 * split, with each `->` starting a line.
 *
 * Squiz.WhiteSpace.ObjectOperatorSpacing checks all three. Its ignoreNewlines property allows a line break on either
 * side of any of them, and Jumbo needs one before `->` and `?->`, but never around `::`. No property sets that per
 * token, so this subclass turns ignoreNewlines on by default, and off for `::`. A line break after `->` or `?->` is
 * reported by Jumbo.Formatting.MethodChaining, as OperatorAtEndOfLine.
 *
 * The parent only looks at the white space next to the operator, so its fix for a `::` with a comment beside it left
 * the white space on the comment's other side, unreported. This sniff reports that without a fix.
 */
class ObjectOperatorSpacingSniff extends SquizSniff
{
    /**
     * Whether a line break is allowed instead of a space, before or after `->` and `?->`. It's never allowed around
     * `::`.
     *
     * @var bool
     */
    // phpcs:ignore Jumbo.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent's has no type.
    public $ignoreNewlines = true;

    /**
     * Check the spacing before the operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param mixed $before The number of spaces before the operator, or 'newline'.
     * @return bool True if there was no error.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent's $before has no type.
    protected function checkSpacingBeforeOperator(File $phpcsFile, int $stackPtr, $before): bool
    {
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($previous !== false && self::hasCommentBeside($phpcsFile, $stackPtr, $previous, $stackPtr)) {
            return self::checkComment($phpcsFile, $stackPtr, $previous, $stackPtr, 'Before');
        }

        return $this->withNewlinesForToken(
            $phpcsFile,
            $stackPtr,
            fn(): bool => (bool) parent::checkSpacingBeforeOperator($phpcsFile, $stackPtr, $before),
        );
    }

    /**
     * Check the spacing after the operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param mixed $after The number of spaces after the operator, or 'newline'.
     * @return bool True if there was no error.
     */
    // phpcs:ignore Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint -- The parent's $after has no type.
    protected function checkSpacingAfterOperator(File $phpcsFile, int $stackPtr, $after): bool
    {
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next !== false && self::hasCommentBeside($phpcsFile, $stackPtr, $stackPtr, $next)) {
            return self::checkComment($phpcsFile, $stackPtr, $stackPtr, $next, 'After');
        }

        return $this->withNewlinesForToken(
            $phpcsFile,
            $stackPtr,
            fn(): bool => (bool) parent::checkSpacingAfterOperator($phpcsFile, $stackPtr, $after),
        );
    }

    /**
     * Check whether an operator is a `::` with a comment between it and the code beside it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param int $start The position of the operator, or of the code before it.
     * @param int $end The position of the code after the operator, or of the operator.
     * @return bool True if it is.
     */
    private static function hasCommentBeside(File $phpcsFile, int $stackPtr, int $start, int $end): bool
    {
        return $phpcsFile->getTokens()[$stackPtr]['code'] === T_DOUBLE_COLON
            && $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start + 1, $end) !== false;
    }

    /**
     * Report white space or a line break around a comment beside a `::`, without a fix, as joining the lines would move
     * the comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param int $start The position of the operator, or of the code before it.
     * @param int $end The position of the code after the operator, or of the operator.
     * @param string $code The error's code.
     * @return bool True if there was no error.
     */
    private static function checkComment(File $phpcsFile, int $stackPtr, int $start, int $end, string $code): bool
    {
        $tokens = $phpcsFile->getTokens();
        $hasSpace = $tokens[$start]['line'] !== $tokens[$end]['line']
            || $phpcsFile->findNext(T_WHITESPACE, $start + 1, $end) !== false;
        if ($hasSpace) {
            $phpcsFile->addError('Space found %s object operator', $stackPtr, $code, [strtolower($code)]);
        }

        return !$hasSpace;
    }

    /**
     * Run a check with ignoreNewlines off for `::`, and as set for any other operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     * @param callable(): bool $check The check to run.
     * @return bool The check's result.
     */
    private function withNewlinesForToken(File $phpcsFile, int $stackPtr, callable $check): bool
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] !== T_DOUBLE_COLON) {
            return $check();
        }

        $ignoreNewlines = $this->ignoreNewlines;
        $this->ignoreNewlines = false;

        try {
            return $check();
        } finally {
            $this->ignoreNewlines = $ignoreNewlines;
        }
    }
}
