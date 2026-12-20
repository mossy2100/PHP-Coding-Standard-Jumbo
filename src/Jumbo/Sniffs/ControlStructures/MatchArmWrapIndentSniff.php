<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\MatchHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Sets how the lines of a `match` arm that's wrapped before its value are indented.
 *
 * PER Coding Style 3.1 doesn't say how a wrapped arm is laid out, so this is an extra rule, to keep each arm distinct.
 *
 * - A line starting with the `=>`, or with the value after the `=>`, is indented one level past the arm's first line.
 * - If the conditions are split over lines, one per line as Jumbo requires, each is level with the first:
 *
 *       $first,
 *       $second,
 *           => 'value',
 *
 * Jumbo.Formatting.ExpressionFormat sets where an arm's lines break.
 *
 * A line starting with an operator is left to Jumbo.Operators.OperatorPlacement, and the lines inside brackets to the
 * sniffs for those.
 */
class MatchArmWrapIndentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INDENT = 'Indent';
    public const string CODE_CONDITION_INDENT = 'ConditionIndent';

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_MATCH];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return;
        }

        foreach (MatchHelper::findArms($phpcsFile, $opener, $closer) as $arm) {
            $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $arm['arrow'] + 1, $closer, true);
            if ($value !== false) {
                $this->checkLines($phpcsFile, $arm, $value);
            }
        }
    }

    /**
     * Check a wrapped arm's lines: the `=>` and the value indented once, and, if the conditions are split over lines,
     * each condition level with the first.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, arrow: int, end: ?int} $arm The arm, as MatchHelper::findArms() returns it.
     * @param int $value The position of the first token of the arm's value.
     */
    private function checkLines(File $phpcsFile, array $arm, int $value): void
    {
        if (MatchHelper::hasSplitConditions($phpcsFile, $arm)) {
            foreach (MatchHelper::findConditions($phpcsFile, $arm) as $condition) {
                self::checkLine($phpcsFile, $condition, $arm['start'], 0);
            }
        }

        self::checkLine($phpcsFile, $arm['arrow'], $arm['start'], $this->indent);
        self::checkLine($phpcsFile, $value, $arm['start'], $this->indent);
    }

    /**
     * Check the indent of a token that starts a line, against the line its arm starts on.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param int $armStart The position of the arm's first token.
     * @param int $extra The spaces it's indented past the arm's first line: one indent, or none for a condition.
     */
    private static function checkLine(File $phpcsFile, int $stackPtr, int $armStart, int $extra): void
    {
        $tokens = $phpcsFile->getTokens();
        $firstOnLine = $phpcsFile->findFirstOnLine(T_WHITESPACE, $stackPtr, true);
        if ($firstOnLine !== $stackPtr || $tokens[$stackPtr]['line'] === $tokens[$armStart]['line']) {
            return;
        }

        $firstOfArm = $phpcsFile->findFirstOnLine(T_WHITESPACE, $armStart, true);
        assert(is_int($firstOfArm));
        $expected = $tokens[$firstOfArm]['column'] - 1 + $extra;
        $found = $tokens[$stackPtr]['column'] - 1;
        if ($found === $expected) {
            return;
        }

        $error = $extra === 0
            ? 'A condition of a match arm must be level with the arm\'s first; expected %s spaces, found %s'
            : 'A wrapped match arm must be indented once past its first line; expected %s spaces, found %s';
        $fix = $phpcsFile->addFixableError(
            $error,
            $stackPtr,
            $extra === 0 ? self::CODE_CONDITION_INDENT : self::CODE_INDENT,
            [$expected, $found],
        );
        if (!$fix) {
            return;
        }

        if ($found === 0) {
            $phpcsFile->fixer->addContentBefore($stackPtr, str_repeat(' ', $expected));
        } else {
            $phpcsFile->fixer->replaceToken($stackPtr - 1, str_repeat(' ', $expected));
        }
    }
}
