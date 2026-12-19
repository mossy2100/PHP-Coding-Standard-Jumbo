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
 * Requires each `match` arm to start on a new line, and each condition of an arm to start a line when the arm's
 * conditions are split over lines.
 *
 * PER Coding Style 3.1, section 5.2, says a `match` expression looks like its example, which has one arm per line. So
 * `1 => 2, default => 3,` on one line is reported, and the fix moves the second arm to the next line. Several
 * conditions in one arm, as in `1, 2, 3 => 'a',`, are one arm, so they're fine.
 *
 * An arm's conditions are a list, and every list the spec splits over lines has one item per line: arguments (4.7),
 * parameters (4.5), an array's values (11) and interfaces (4.1). So if a list of several doesn't start and end on the
 * same line, each condition starts a line. That includes one with a condition that spans lines, such as an array.
 * Jumbo.Formatting.TrailingComma requires the comma after the last. The indent is left to Jumbo.WhiteSpace.ScopeIndent.
 */
class MatchArmPlacementSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_ON_OWN_LINE = 'NotOnOwnLine';
    public const string CODE_CONDITION_NOT_ON_OWN_LINE = 'ConditionNotOnOwnLine';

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
}
