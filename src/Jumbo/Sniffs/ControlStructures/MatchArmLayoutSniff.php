<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\MatchHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Lays out a `match` expression's arms: each arm starts a new line, each condition of an arm split over lines starts a
 * line, and a wrapped arm's lines are indented.
 *
 * PER Coding Style 3.1, section 5.2, says a `match` expression looks like its example, which has one arm per line. So
 * `1 => 2, default => 3,` on one line is reported as NotOnOwnLine, and the fix moves the second arm to the next line.
 * Several conditions in one arm, as in `1, 2, 3 => 'a',`, are one arm, so they're fine.
 *
 * An arm's conditions are a list, and every list the spec splits over lines has one item per line: arguments (4.7),
 * parameters (4.5), an array's values (11) and interfaces (4.1). So if a list of several doesn't start and end on the
 * same line, each condition starts a line, as ConditionNotOnOwnLine. That includes one with a condition that spans
 * lines, such as an array. Jumbo.Formatting.TrailingComma requires the comma after the last.
 *
 * PER doesn't say how a wrapped arm is indented, so this is an extra rule, to keep each arm distinct:
 * - WrapIndent: a line starting with the `=>`, or with the value after the `=>`, is indented one level past the arm's
 *   first line.
 * - ConditionIndent: if the conditions are split over lines, each is level with the first:
 *
 *       $first,
 *       $second,
 *           => 'value',
 *
 * Jumbo.Formatting.ExpressionFormat sets where an arm's lines break. The indent of an arm's first line is left to
 * Jumbo.WhiteSpace.ScopeIndent, a line starting with an operator to Jumbo.Operators.OperatorPlacement, and the lines
 * inside brackets to the sniffs for those.
 */
class MatchArmLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_ON_OWN_LINE = 'NotOnOwnLine';
    public const string CODE_CONDITION_NOT_ON_OWN_LINE = 'ConditionNotOnOwnLine';
    public const string CODE_WRAP_INDENT = 'WrapIndent';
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
            if ($arm['end'] !== null) {
                self::checkNextArm($phpcsFile, $arm['end'], $closer);
            }

            self::checkConditions($phpcsFile, $arm);
            $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $arm['arrow'] + 1, $closer, true);
            if ($value !== false) {
                $this->checkLines($phpcsFile, $arm, $value);
            }
        }
    }

    /**
     * Check that the arm after a comma, if there's one, starts on a new line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $comma The position of the comma that ends the previous arm.
     * @param int $closer The position of the match's closing brace.
     */
    private static function checkNextArm(File $phpcsFile, int $comma, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $comma + 1, $closer, true);
        if ($next === false || $tokens[$next]['line'] !== $tokens[$comma]['line']) {
            return;
        }

        $error = 'Each match arm must start on a new line';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $comma + 1, $next) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $next, self::CODE_NOT_ON_OWN_LINE)) {
            return;
        }

        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $comma));
        FixerHelper::replaceBetween($phpcsFile, $comma, $next, "{$phpcsFile->eolChar}{$indent}");
    }

    /**
     * Check that each condition of an arm starts a line, if the arm's conditions are split over lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, arrow: int, end: ?int} $arm The arm, as MatchHelper::findArms() returns it.
     */
    private static function checkConditions(File $phpcsFile, array $arm): void
    {
        if (!MatchHelper::hasSplitConditions($phpcsFile, $arm)) {
            return;
        }

        $fix = false;
        $conditions = array_slice(MatchHelper::findConditions($phpcsFile, $arm), 1);
        foreach ($conditions as $condition) {
            if (!LayoutHelper::startsLine($phpcsFile, $condition)) {
                $error = 'Each condition of a match arm split over lines must start a line';
                $fix = $phpcsFile->addFixableError($error, $condition, self::CODE_CONDITION_NOT_ON_OWN_LINE) || $fix;
            }
        }

        if ($fix) {
            self::splitConditions($phpcsFile, $arm, $conditions);
        }
    }

    /**
     * Put each condition of an arm on a line of its own.
     *
     * The fix sets the white space before every condition, even where it's already right. A list that fits on one line
     * is also joined by Jumbo.Formatting.ExpressionFormat. If each fix set only some of the gaps, one pass would move
     * the line break to another gap, so phpcbf would never finish. PHP_CodeSniffer drops the second of two fixes that
     * set the same token, so only one of them is made in each pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, arrow: int, end: ?int} $arm The arm, as MatchHelper::findArms() returns it.
     * @param list<int> $conditions The position of each condition's first token, after the first condition.
     */
    private static function splitConditions(File $phpcsFile, array $arm, array $conditions): void
    {
        $tokens = $phpcsFile->getTokens();
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $arm['start']));
        $phpcsFile->fixer->beginChangeset();
        foreach ($conditions as $condition) {
            $before = (int) $phpcsFile->findPrevious(T_WHITESPACE, $condition - 1, $arm['start'], true);
            if (!LayoutHelper::startsLine($phpcsFile, $condition)) {
                FixerHelper::setBetween($phpcsFile, $before, $condition, "{$phpcsFile->eolChar}{$indent}");
                continue;
            }

            for ($i = $before + 1; $i < $condition; $i++) {
                $phpcsFile->fixer->replaceToken($i, $tokens[$i]['content']);
            }
        }

        $phpcsFile->fixer->endChangeset();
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
            $extra === 0 ? self::CODE_CONDITION_INDENT : self::CODE_WRAP_INDENT,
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
