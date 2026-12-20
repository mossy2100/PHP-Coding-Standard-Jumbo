<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows a `continue` that applies to a `switch`.
 *
 * PHP counts a `switch` as a loop, so `continue` in one does the same as `break`, and PHP warns about it. It's almost
 * always a mistake for `continue 2`, which carries on with the loop around the `switch`. The fix changes it to `break`,
 * which is what it does.
 *
 * The `continue` may be at any depth, such as in an `if` or a `catch`, and its level is counted, as `continue 2` in a
 * `switch` inside another one applies to the outer one.
 *
 * This replaces SlevomatCodingStandard.ControlStructures.DisallowContinueWithoutIntegerOperandInSwitch, which only
 * reports a `continue` directly in a `case`.
 */
class SwitchContinueSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_FOUND = 'Found';

    /**
     * The structures that `break` and `continue` count.
     *
     * @var list<int|string>
     */
    private const array LEVEL_TOKENS = [T_FOR, T_FOREACH, T_WHILE, T_DO, T_SWITCH];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CONTINUE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `continue`.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $operand = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        $hasLevel = $operand !== false && $tokens[$operand]['code'] === T_LNUMBER;
        $level = $hasLevel ? intval($tokens[$operand]['content'], 0) : 1;

        $structures = [];
        foreach (array_reverse($tokens[$stackPtr]['conditions'], true) as $condition => $code) {
            if ($code === T_FUNCTION || $code === T_CLOSURE || isset(Tokens::OO_SCOPE_TOKENS[$code])) {
                break;
            }

            if (in_array($code, self::LEVEL_TOKENS, true)) {
                $structures[] = (int) $condition;
            }
        }

        $target = $structures[$level - 1] ?? null;
        if (
            $target === null || $tokens[$target]['code'] !== T_SWITCH
            || self::hasUnbracedLoop($phpcsFile, $target, $stackPtr)
        ) {
            return;
        }

        $error = '"%1$s" applies to the switch, so it does the same as "%2$s"; write "continue %3$d" to carry on with '
            . 'the loop around the switch, or "%2$s"';
        $suffix = $hasLevel ? " {$level}" : '';
        $data = ["continue{$suffix}", "break{$suffix}", $level + 1];
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_FOUND, $data)) {
            $phpcsFile->fixer->replaceToken($stackPtr, 'break');
        }
    }

    /**
     * Check whether there's a loop with no braces between a `switch` and a `continue`, which the `continue` may apply
     * to. PHP_CodeSniffer doesn't list it as one of the `continue`'s conditions.
     *
     * Jumbo.ControlStructures.InlineControlStructure adds the braces, and then the `continue` is checked.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $switch The position of the `switch`.
     * @param int $continue The position of the `continue`.
     * @return bool True if there is.
     */
    private static function hasUnbracedLoop(File $phpcsFile, int $switch, int $continue): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $switch + 1; $i < $continue; $i++) {
            if (!in_array($tokens[$i]['code'], self::LEVEL_TOKENS, true) || isset($tokens[$i]['scope_opener'])) {
                continue;
            }

            // A loop with no body, or the `while` of a `do`, is followed by a `;`.
            $closer = $tokens[$i]['parenthesis_closer'] ?? $i;
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            if ($next !== false && $tokens[$next]['code'] !== T_SEMICOLON) {
                return true;
            }
        }

        return false;
    }
}
